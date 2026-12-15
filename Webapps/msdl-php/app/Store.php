<?php
declare(strict_types=1);

/** Cache dạng file JSON + khóa file (thay cho singleflight/mutex của bản Go). */
final class Store
{
    public function __construct(private string $dir)
    {
        foreach (['cache', 'sessions', 'ratelimit'] as $sub) {
            $p = "{$this->dir}/$sub";
            if (!is_dir($p)) {
                @mkdir($p, 0750, true);
            }
        }
    }

    private function path(string $ns, string $key): string
    {
        $sub = $ns === 'session' ? 'sessions' : ($ns === 'rl' ? 'ratelimit' : 'cache');
        return "{$this->dir}/$sub/" . preg_replace('/[^a-z0-9]/', '', $ns) . '-' . sha1($key) . '.json';
    }

    /** @return array{v:mixed,exp:int,at:int}|null  — kể cả bản ghi đã hết hạn (để dùng làm "stale"). */
    public function get(string $ns, string $key): ?array
    {
        $p = $this->path($ns, $key);
        $raw = @file_get_contents($p);
        if ($raw === false) {
            return null;
        }
        $d = json_decode($raw, true);
        return is_array($d) && isset($d['exp'], $d['at']) ? $d : null;
    }

    public function fresh(?array $entry): bool
    {
        return $entry !== null && $entry['exp'] > time();
    }

    public function set(string $ns, string $key, mixed $value, int $expiresAt): void
    {
        $p = $this->path($ns, $key);
        $tmp = $p . '.' . bin2hex(random_bytes(4)) . '.tmp';
        $json = json_encode(['v' => $value, 'exp' => $expiresAt, 'at' => time()], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (@file_put_contents($tmp, $json, LOCK_EX) !== false) {
            @chmod($tmp, 0640);
            @rename($tmp, $p); // rename nguyên tử → không bao giờ đọc phải file ghi dở
        }
    }

    public function delete(string $ns, string $key): void
    {
        @unlink($this->path($ns, $key));
    }

    /**
     * Khóa độc quyền theo tên; chờ tối đa $wait giây. Trả về handle hoặc null nếu hết giờ.
     * Request đến sau chờ request đầu xong rồi đọc cache → chỉ 1 lần gọi Microsoft cho mỗi key.
     * @return resource|null
     */
    public function lock(string $name, int $wait = 25)
    {
        $f = @fopen("{$this->dir}/cache/lock-" . sha1($name) . '.lock', 'c');
        if (!$f) {
            return null;
        }
        $deadline = microtime(true) + $wait;
        while (!flock($f, LOCK_EX | LOCK_NB)) {
            if (microtime(true) > $deadline) {
                fclose($f);
                return null;
            }
            usleep(100_000);
        }
        return $f;
    }

    /** @param resource|null $h */
    public function unlock($h): void
    {
        if (is_resource($h)) {
            flock($h, LOCK_UN);
            fclose($h);
        }
    }

    /** Dọn file cũ (xác suất ~1%/request) để thư mục không phình ra. */
    public function gc(): void
    {
        if (random_int(1, 100) !== 1) {
            return;
        }
        $limit = time() - 8 * 86400;
        foreach (['cache', 'sessions', 'ratelimit'] as $sub) {
            foreach (glob("{$this->dir}/$sub/*") ?: [] as $f) {
                if (is_file($f) && filemtime($f) < $limit) {
                    @unlink($f);
                }
            }
        }
    }
}
