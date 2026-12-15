<?php
declare(strict_types=1);

/** Đăng nhập bằng phiên PHP (file session riêng trong storage/), CSRF, chống dò mật khẩu theo IP. */
final class Auth
{
    // Băm giả để so sánh khi tên đăng nhập không tồn tại → thời gian phản hồi không lộ user nào tồn tại.
    private const DUMMY_HASH = '$2y$12$UajJfQKvUSl50Mz82y5QZuDHywcvAjjVKvINIQ5.cpMVJ5aRF6OM2';

    public function __construct(private array $cfg, private Store $store) {}

    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $life = (int)$this->cfg['session_lifetime'];
        $dir = $this->cfg['storage_dir'] . '/php-sessions';
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        if (is_dir($dir) && is_writable($dir)) {
            session_save_path($dir); // tách khỏi thư mục hệ thống (bị timer dọn sau ~24 phút trên Debian/Ubuntu)
        }
        ini_set('session.gc_maxlifetime', (string)$life);
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
        ini_set('session.lazy_write', '0');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('MSDLSESSID');
        session_set_cookie_params([
            'lifetime' => 0, 'path' => '/', 'secure' => $this->isHttps(),
            'httponly' => true, 'samesite' => 'Lax',
        ]);
        session_start();
        if (!empty($_SESSION['loggedin']) && time() - (int)($_SESSION['last'] ?? 0) > $life) {
            $_SESSION = []; // hết hạn do không hoạt động
        }
        if (!empty($_SESSION['loggedin'])) {
            $_SESSION['last'] = time();
        }
    }

    public function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return true;
        }
        return !empty($this->cfg['trust_proxy_headers'])
            && strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    }

    public function user(): ?string
    {
        return !empty($_SESSION['loggedin']) && is_string($_SESSION['username'] ?? null) ? $_SESSION['username'] : null;
    }

    public function csrf(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public function csrfOk(?string $token): bool
    {
        return is_string($token) && $token !== '' && hash_equals($this->csrf(), $token);
    }

    /** @return int số giây còn bị khóa (0 = không khóa) */
    public function lockedFor(string $ip): int
    {
        $e = $this->store->get('auth', "lock:$ip");
        return $this->store->fresh($e) ? max(1, $e['exp'] - time()) : 0;
    }

    /** Trả true nếu đăng nhập thành công (và tạo phiên mới). */
    public function attempt(string $user, string $pass, string $ip): bool
    {
        $users = (array)$this->cfg['auth_users'];
        $hash = isset($users[$user]) && is_string($users[$user]) ? $users[$user] : self::DUMMY_HASH;
        $ok = password_verify($pass, $hash) && isset($users[$user]);
        if (!$ok) {
            $this->recordFail($ip);
            return false;
        }
        $this->store->delete('auth', "fail:$ip");
        session_regenerate_id(true);
        $_SESSION = ['loggedin' => true, 'username' => $user, 'login_time' => time(), 'last' => time()];
        $this->csrf();
        return true;
    }

    private function recordFail(string $ip): void
    {
        $win = (int)$this->cfg['login_fail_window'];
        $e = $this->store->get('auth', "fail:$ip");
        $n = $this->store->fresh($e) ? (int)$e['v'] + 1 : 1;
        $this->store->set('auth', "fail:$ip", $n, $this->store->fresh($e) ? $e['exp'] : time() + $win);
        if ($n >= (int)$this->cfg['login_max_fails']) {
            $this->store->set('auth', "lock:$ip", 1, time() + (int)$this->cfg['login_lock_secs']);
            $this->store->delete('auth', "fail:$ip");
        }
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
        }
        session_destroy();
    }
}
