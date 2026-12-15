<?php
declare(strict_types=1);

/**
 * Cấu hình mặc định. Ghi đè bằng:
 *   1) file app/config.local.php (trả về mảng) — khuyên dùng với nginx + php-fpm
 *   2) biến môi trường MSDL_* (nếu bạn truyền được qua fastcgi_param / pool env)
 */
$config = [
    // --- Kết nối tới Microsoft ---
    // Tùy chọn: định tuyến request qua Cloudflare Worker (xem /cloudflare-worker/worker.js
    // ở thư mục gốc repo). Hữu ích khi IP server bị Microsoft chặn (Sentinel).
    'worker_url'    => '',
    'worker_secret' => '',
    'connect_timeout' => 8,
    'timeout'         => 20,

    // --- Cache (giây) ---
    'sku_cache_ttl'     => 7 * 86400,   // danh sách ngôn ngữ ổn định
    'link_fallback_ttl' => 22 * 3600,   // khi không đọc được hạn của link
    'eval_cache_ttl'    => 86400,
    'session_ttl'       => 900,         // phiên Microsoft dùng lại tối đa 15 phút
    'neg_cache_ttl'     => 60,          // sau lỗi rate-limit thông thường
    'lockdown_ttl'      => 3600,        // sau khi Sentinel chặn (bản Go dùng 5h)

    // --- Giới hạn tần suất theo IP (chỉ áp dụng cho request phải gọi Microsoft) ---
    'rate_limit_per_min' => 12,
    'rate_limit_burst'   => 6,
    // Đặt true CHỈ khi server nằm sau reverse proxy/Cloudflare đáng tin cậy;
    // khi đó IP lấy từ CF-Connecting-IP / X-Forwarded-For.
    'trust_proxy_headers' => false,

    // Đường dẫn
    'storage_dir' => dirname(__DIR__) . '/storage',
    'products_file' => __DIR__ . '/data/products.json',

    // --- Đăng nhập ---
    // Mật khẩu chỉ lưu dạng băm bcrypt. Tạo băm mới:
    //   php -r 'echo password_hash("mat-khau-moi", PASSWORD_BCRYPT), "\n";'
    'auth_users' => [
        'hoang' => '$2y$12$3Dvqwl6GLpuyRiZYujf2jugFKOERB6GU/dXVhzc6z30OI3V5sjwGy',
    ],
    'session_lifetime'  => 8 * 3600,  // 8 giờ
    'login_max_fails'   => 5,         // sai quá số lần này (theo IP) trong cửa sổ bên dưới → khóa tạm
    'login_fail_window' => 900,       // 15 phút
    'login_lock_secs'   => 900,
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $override = require $local;
    if (is_array($override)) {
        $config = array_merge($config, $override);
    }
}

$envMap = [
    'MSDL_WORKER_URL' => 'worker_url',
    'MSDL_WORKER_SECRET' => 'worker_secret',
    'MSDL_LOCKDOWN_TTL' => 'lockdown_ttl',
    'MSDL_RATE_LIMIT_PER_MIN' => 'rate_limit_per_min',
];
foreach ($envMap as $env => $key) {
    $v = getenv($env);
    if ($v !== false && $v !== '') {
        $config[$key] = is_int($config[$key]) ? (int)$v : $v;
    }
}

return $config;
