<?php
declare(strict_types=1);

/** Lớp nghiệp vụ: cache nhiều tầng + stale-on-failure + lockdown Sentinel + khóa chống gọi trùng. */
final class Service
{
    public function __construct(
        private Microsoft $ms,
        private EvalCenter $eval,
        private Store $store,
        private array $cfg,
        private array $products,
    ) {}

    public function hasProduct(string $id): bool
    {
        return isset($this->products[$id]);
    }

    /** @return array{languages:list<array>,cache:string} */
    public function skus(string $productId, bool $allowNetwork = true): array
    {
        $e = $this->store->get('sku', $productId);
        if ($this->store->fresh($e)) {
            return ['languages' => $e['v'], 'cache' => 'hit'];
        }
        $neg = $this->store->get('neg', "sku:$productId");
        if ($this->store->fresh($neg)) {
            throw new MsdlException($neg['v']['message'], 429, MsdlException::RATE_LIMIT);
        }
        $lock = $this->store->lock("sku:$productId");
        try {
            $e = $this->store->get('sku', $productId); // request khác có thể vừa nạp xong
            if ($this->store->fresh($e)) {
                return ['languages' => $e['v'], 'cache' => 'hit'];
            }
            try {
                $langs = $this->ms->fetchSkus($productId);
            } catch (MsdlException $ex) {
                if ($ex->kind === MsdlException::RATE_LIMIT || $ex->kind === MsdlException::SENTINEL) {
                    $this->store->set('neg', "sku:$productId", ['message' => $ex->getMessage()], time() + (int)$this->cfg['neg_cache_ttl']);
                }
                if ($e !== null) { // stale-on-failure
                    return ['languages' => $e['v'], 'cache' => 'stale'];
                }
                throw $ex;
            }
            $ttl = (int)$this->cfg['sku_cache_ttl'];
            $this->store->set('sku', $productId, $langs, time() + $ttl + random_int(-300, 300));
            return ['languages' => $langs, 'cache' => 'miss'];
        } finally {
            $this->store->unlock($lock);
        }
    }

    /** @return array{links:list<array>,expires:?string,cache:string,lockdown?:bool} */
    public function links(string $productId, string $skuId, bool $force, ?callable $allowFetch = null): array
    {
        $key = "$productId:$skuId";
        $e = $this->store->get('link', $key);
        $lockdown = $this->store->get('neg', "lock:$key");
        $inLockdown = $this->store->fresh($lockdown);

        if ($inLockdown) { // Sentinel đang chặn: không gọi Microsoft, chỉ phục vụ cache/stale
            if ($e !== null) {
                return $this->pack($e['v'], $this->store->fresh($e) ? 'cached' : 'stale') + ['lockdown' => true];
            }
            throw new MsdlException($lockdown['v']['message'], 429, MsdlException::SENTINEL);
        }
        if (!$force && $this->store->fresh($e)) {
            return $this->pack($e['v'], 'cached');
        }
        if (!$force) {
            $neg = $this->store->get('neg', "link:$key");
            if ($this->store->fresh($neg) && $e === null) {
                throw new MsdlException($neg['v']['message'], 429, MsdlException::RATE_LIMIT);
            }
        }
        // Từ đây phải gọi Microsoft → áp rate limit theo IP.
        if ($allowFetch !== null && !$allowFetch()) {
            if ($e !== null) {
                return $this->pack($e['v'], 'stale');
            }
            throw new MsdlException('Bạn thao tác quá nhanh. Vui lòng đợi một chút rồi thử lại.', 429, MsdlException::RATE_LIMIT);
        }

        $lock = $this->store->lock("link:$key");
        try {
            $e2 = $this->store->get('link', $key);
            if ($e2 !== null && $e2['at'] > ($e['at'] ?? 0) && $this->store->fresh($e2)) {
                return $this->pack($e2['v'], 'cached'); // người khác vừa làm mới
            }
            try {
                $res = $this->ms->fetchLinks($productId, $skuId);
            } catch (MsdlException $ex) {
                $sentinel = $ex->kind === MsdlException::SENTINEL;
                if ($sentinel) {
                    $this->store->set('neg', "lock:$key", ['message' => $ex->getMessage()], time() + (int)$this->cfg['lockdown_ttl']);
                } elseif ($ex->kind === MsdlException::RATE_LIMIT) {
                    $this->store->set('neg', "link:$key", ['message' => $ex->getMessage()], time() + (int)$this->cfg['neg_cache_ttl']);
                }
                if ($e !== null) {
                    return $this->pack($e['v'], 'stale') + ($sentinel ? ['lockdown' => true] : []);
                }
                throw $ex;
            }
            $this->store->set('link', $key, $res, $this->linkExpiry($res['expires']));
            return $this->pack($res, 'fetched');
        } finally {
            $this->store->unlock($lock);
        }
    }

    /** TTL cache = (hạn - bây giờ) - 30 phút, tối thiểu 1h; không đọc được hạn → 22h (như bản Go). */
    private function linkExpiry(?string $expires): int
    {
        $jitter = random_int(-300, 300);
        $t = $expires ? strtotime($expires) : false;
        if ($t === false) {
            return time() + (int)$this->cfg['link_fallback_ttl'] + $jitter;
        }
        return time() + max(3600, $t - time() - 1800) + $jitter;
    }

    private function pack(array $v, string $status): array
    {
        return ['links' => $v['links'], 'expires' => $v['expires'], 'cache' => $status];
    }

    /** @return array{links:list<array>,cache:string} */
    public function evalLinks(string $slug): array
    {
        $e = $this->store->get('eval', $slug);
        if ($this->store->fresh($e)) {
            return ['links' => $e['v'], 'cache' => 'hit'];
        }
        $lock = $this->store->lock("eval:$slug", 40);
        try {
            $e = $this->store->get('eval', $slug);
            if ($this->store->fresh($e)) {
                return ['links' => $e['v'], 'cache' => 'hit'];
            }
            try {
                $links = $this->eval->fetch($slug);
            } catch (MsdlException $ex) {
                if ($e !== null) {
                    return ['links' => $e['v'], 'cache' => 'stale'];
                }
                throw $ex;
            }
            if (!$links) {
                if ($e !== null) {
                    return ['links' => $e['v'], 'cache' => 'stale'];
                }
                throw new MsdlException('Không tìm thấy link tải cho sản phẩm này.', 404, MsdlException::NOT_FOUND);
            }
            $this->store->set('eval', $slug, $links, time() + (int)$this->cfg['eval_cache_ttl']);
            return ['links' => $links, 'cache' => 'miss'];
        } finally {
            $this->store->unlock($lock);
        }
    }
}
