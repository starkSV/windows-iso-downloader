<?php
declare(strict_types=1);

/** Token bucket theo IP, lưu trong file (chống lạm dụng request tốn kém gọi Microsoft). */
final class RateLimiter
{
    public function __construct(private Store $store, private float $perMin, private float $burst) {}

    public function allow(string $ip): bool
    {
        $lock = $this->store->lock('rl:' . $ip, 2);
        try {
            $now = microtime(true);
            $e = $this->store->get('rl', $ip);
            $tokens = $this->burst;
            if ($e !== null) {
                $tokens = min($this->burst, $e['v']['tokens'] + ($now - $e['v']['ts']) * $this->perMin / 60.0);
            }
            if ($tokens < 1.0) {
                $this->store->set('rl', $ip, ['tokens' => $tokens, 'ts' => $now], time() + 3600);
                return false;
            }
            $this->store->set('rl', $ip, ['tokens' => $tokens - 1.0, 'ts' => $now], time() + 3600);
            return true;
        } finally {
            $this->store->unlock($lock);
        }
    }
}
