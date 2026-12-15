<?php
declare(strict_types=1);

/**
 * Port của luồng Go (backend/main.go): dựng "phiên" Microsoft rồi gọi
 *   - getskuinformationbyproductedition  → danh sách ngôn ngữ (SKU)
 *   - GetProductDownloadLinksBySku        → link tải ISO (ký SAS, hết hạn ~24h)
 */
class Microsoft
{
    private const PROFILE = '606624d44113';
    private const LOCALE = 'en-US';
    private const ORG_ID = 'y6jn8c31';
    private const CUSTOMER_ID = '560dc9f3-1aa5-4a2f-b63c-9e18f8d0e175';
    private const API = 'https://www.microsoft.com/software-download-connector/api/';

    public function __construct(private Http $http, private Store $store, private array $cfg) {}

    public static function referer(string $productId): string
    {
        $id = (int)$productId;
        if ($id >= 2935) {
            return 'https://www.microsoft.com/en-us/software-download/windows11';
        }
        if ($id >= 2618) {
            return 'https://www.microsoft.com/en-us/software-download/windows10ISO';
        }
        return 'https://www.microsoft.com/en-us/software-download/windows8ISO';
    }

    public static function archFromType(int $t): string
    {
        return match ($t) {
            0 => 'x86',
            1 => 'x64',
            2 => 'ARM64',
            default => "type_$t",
        };
    }

    /** @return array{id:string,cookies:array<string,string>,created:int} */
    private function setupSession(): array
    {
        $sid = self::uuid();
        $cookies = [];
        try {
            $this->http->get(self::url('https://vlscppe.microsoft.com/tags', ['org_id' => self::ORG_ID, 'session_id' => $sid]), [], $cookies, 10);
            $r = $this->http->get(self::url('https://ov-df.microsoft.com/mdt.js', ['instanceId' => self::CUSTOMER_ID, 'PageId' => 'si', 'session_id' => $sid]), [], $cookies, 10);
            if (preg_match('/[&?]w=([^&"\'\s]+)/', $r['body'], $w) && preg_match('/rticks[="]+\+?\s*(\d{10,})/', $r['body'], $rt)) {
                $this->http->get(self::url('https://ov-df.microsoft.com/', [
                    'session_id' => $sid, 'CustomerId' => self::CUSTOMER_ID, 'PageId' => 'si',
                    'w' => $w[1], 'mdt' => (string)(int)(microtime(true) * 1000), 'rticks' => $rt[1],
                ]), [], $cookies, 10);
            }
        } catch (MsdlException) {
            // Giống bản Go: lỗi bước dựng phiên không chặn luồng chính.
        }
        return ['id' => $sid, 'cookies' => $cookies, 'created' => time()];
    }

    private function sessionFor(string $productId, bool $forceNew = false): array
    {
        if (!$forceNew) {
            $e = $this->store->get('session', $productId);
            if ($e !== null && $e['exp'] > time()) {
                return $e['v'];
            }
        }
        $s = $this->setupSession();
        $this->store->set('session', $productId, $s, time() + (int)$this->cfg['session_ttl']);
        return $s;
    }

    /** Danh sách SKU (ngôn ngữ) của một product. */
    public function fetchSkus(string $productId): array
    {
        $session = $this->sessionFor($productId, true);
        $url = self::url(self::API . 'getskuinformationbyproductedition', [
            'profile' => self::PROFILE, 'productEditionId' => $productId, 'SKU' => 'undefined',
            'friendlyFileName' => 'undefined', 'Locale' => self::LOCALE, 'sessionID' => $session['id'],
        ]);
        $data = null;
        for ($attempt = 0; $attempt < 3; $attempt++) {
            if ($attempt > 0) {
                sleep(2);
            }
            try {
                $r = $this->http->get($url, ['Referer' => self::referer($productId), 'Accept' => 'application/json'], $session['cookies']);
            } catch (MsdlException $e) {
                if ($attempt === 2) {
                    throw $e;
                }
                continue;
            }
            if ($r['status'] === 429) {
                throw new MsdlException('Microsoft đang giới hạn tần suất truy cập. Vui lòng thử lại sau ít phút.', 429, MsdlException::RATE_LIMIT);
            }
            if ($r['status'] !== 200) {
                if ($attempt === 2) {
                    throw new MsdlException("Microsoft API trả về HTTP {$r['status']}", 502);
                }
                continue;
            }
            $d = self::decode($r['body']);
            $err = self::apiError($d);
            if ($err !== null) {
                if ($err->kind !== MsdlException::GENERIC || $attempt === 2) {
                    throw $err;
                }
                continue;
            }
            $data = $d;
            break;
        }
        $skus = $data['Skus'] ?? null;
        if (!is_array($skus) || !$skus) {
            throw new MsdlException('Không tìm thấy ngôn ngữ nào cho sản phẩm này.', 404, MsdlException::NOT_FOUND);
        }
        // Lưu lại phiên (cookie mới) để bước lấy link dùng lại trong 15 phút.
        $this->store->set('session', $productId, $session, time() + (int)$this->cfg['session_ttl']);

        $out = [];
        foreach ($skus as $s) {
            if (!is_array($s) || !isset($s['Id'])) {
                continue;
            }
            $out[] = [
                'id' => (string)$s['Id'],
                'language' => (string)($s['Language'] ?? ''),
                'name' => (string)($s['LocalizedLanguage'] ?? $s['Language'] ?? $s['Id']),
            ];
        }
        return $out;
    }

    /** Link tải ISO cho một SKU. @return array{links:list<array>,expires:?string} */
    public function fetchLinks(string $productId, string $skuId): array
    {
        $session = $this->sessionFor($productId);
        if (!isset($session['warm'])) {
            // Làm nóng phiên bằng một lần gọi SKU info để cookie đi theo (như bản Go).
            try {
                $this->http->get(self::url(self::API . 'getskuinformationbyproductedition', [
                    'profile' => self::PROFILE, 'productEditionId' => $productId, 'SKU' => 'undefined',
                    'friendlyFileName' => 'undefined', 'Locale' => self::LOCALE, 'sessionID' => $session['id'],
                ]), ['Referer' => self::referer($productId), 'Accept' => 'application/json'], $session['cookies'], 10);
            } catch (MsdlException) {
            }
            $session['warm'] = true;
        }

        $url = self::url(self::API . 'GetProductDownloadLinksBySku', [
            'profile' => self::PROFILE, 'productEditionId' => 'undefined', 'SKU' => $skuId,
            'friendlyFileName' => 'undefined', 'Locale' => self::LOCALE, 'sessionID' => $session['id'],
        ]);
        $r = $this->http->get($url, ['Referer' => self::referer($productId), 'Accept' => 'application/json'], $session['cookies']);

        $fail = function (MsdlException $e) use ($productId): never {
            if ($e->kind === MsdlException::SENTINEL) {
                $this->store->delete('session', $productId); // phiên đã "nhiễm" → bỏ
            }
            throw $e;
        };
        if ($r['status'] === 429) {
            $fail(new MsdlException('Microsoft đang giới hạn tần suất truy cập. Vui lòng thử lại sau.', 429, MsdlException::RATE_LIMIT));
        }
        if ($r['status'] !== 200) {
            if (str_contains($r['body'], 'Sentinel')) {
                $fail(new MsdlException('Sentinel marked this request as rejected.', 429, MsdlException::SENTINEL));
            }
            $fail(new MsdlException("Microsoft API trả về HTTP {$r['status']}", 502));
        }
        $d = self::decode($r['body']);
        $err = self::apiError($d);
        if ($err !== null) {
            $fail($err);
        }
        $opts = $d['ProductDownloadOptions'] ?? null;
        if (!is_array($opts) || !$opts) {
            throw new MsdlException('Không có link tải nào cho SKU này.', 404, MsdlException::NOT_FOUND);
        }
        $this->store->set('session', $productId, $session, time() + (int)$this->cfg['session_ttl']);

        $links = [];
        foreach ($opts as $o) {
            if (!is_array($o) || empty($o['Uri']) || !is_string($o['Uri'])) {
                continue;
            }
            $uri = $o['Uri'];
            if (!self::isSafeDownloadUrl($uri)) {
                continue; // chỉ cho phép https tới domain Microsoft
            }
            $arch = $o['Architecture'] ?? null;
            if (!is_string($arch) || $arch === '') {
                $arch = self::archFromType((int)($o['DownloadType'] ?? -1));
            }
            $links[] = ['arch' => $arch, 'url' => $uri, 'file' => self::fileName($uri)];
        }
        if (!$links) {
            throw new MsdlException('Microsoft trả về link không hợp lệ.', 502);
        }
        return ['links' => $links, 'expires' => self::expiryOf($links[0]['url'])];
    }

    // ---- helpers ----

    /** Chỉ chấp nhận https + host *.microsoft.com / *.azureedge.net / *.windowsupdate.com … */
    public static function isSafeDownloadUrl(string $u): bool
    {
        $p = parse_url($u);
        if (!$p || ($p['scheme'] ?? '') !== 'https' || empty($p['host'])) {
            return false;
        }
        $h = strtolower($p['host']);
        foreach (['.microsoft.com', '.azureedge.net', '.windowsupdate.com', '.dl.delivery.mp.microsoft.com'] as $suf) {
            if (str_ends_with($h, $suf)) {
                return true;
            }
        }
        return false;
    }

    public static function fileName(string $url): string
    {
        $path = (string)parse_url($url, PHP_URL_PATH);
        return rawurldecode(basename($path)) ?: 'windows.iso';
    }

    /** Đọc hạn từ `se` (RFC3339) hoặc `P1` (unix). @return string|null RFC3339 UTC */
    public static function expiryOf(string $url): ?string
    {
        parse_str((string)parse_url($url, PHP_URL_QUERY), $q);
        if (!empty($q['se']) && ($t = strtotime((string)$q['se'])) !== false) {
            return gmdate('c', $t);
        }
        if (!empty($q['P1']) && ctype_digit((string)$q['P1'])) {
            return gmdate('c', (int)$q['P1']);
        }
        return null;
    }

    /** @return array<string,mixed> */
    private static function decode(string $body): array
    {
        $body = ltrim($body, "\xEF\xBB\xBF");
        $d = json_decode($body, true);
        if (is_string($d)) { // Microsoft đôi khi trả JSON bọc trong chuỗi
            $d = json_decode($d, true);
        }
        return is_array($d) ? $d : [];
    }

    private static function apiError(array $d): ?MsdlException
    {
        $errs = $d['Errors'] ?? null;
        if (!is_array($errs) || !$errs) {
            return null;
        }
        $e = is_array($errs[0] ?? null) ? $errs[0] : [];
        $msg = is_string($e['Value'] ?? null) ? $e['Value'] : 'Microsoft API error';
        if (str_contains($msg, 'Sentinel')) {
            return new MsdlException($msg, 429, MsdlException::SENTINEL);
        }
        if ((int)($e['Type'] ?? -1) === 9) {
            return new MsdlException($msg, 429, MsdlException::RATE_LIMIT);
        }
        return new MsdlException($msg, 502);
    }

    private static function url(string $base, array $q): string
    {
        return $base . '?' . http_build_query($q, '', '&', PHP_QUERY_RFC3986);
    }

    private static function uuid(): string
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }
}
