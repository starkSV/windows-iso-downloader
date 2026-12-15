<?php
declare(strict_types=1);

foreach (['MsdlException', 'Store', 'RateLimiter', 'Http', 'Microsoft', 'EvalCenter', 'Service', 'Auth'] as $c) {
    require_once __DIR__ . "/$c.php";
}

function msdl_client_ip(array $cfg): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    if (!empty($cfg['trust_proxy_headers'])) {
        foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR'] as $h) {
            if (!empty($_SERVER[$h])) {
                $cand = trim(explode(',', (string)$_SERVER[$h])[0]);
                if (filter_var($cand, FILTER_VALIDATE_IP)) {
                    return $cand;
                }
            }
        }
    }
    return $ip;
}

/** @return array{0:array,1:Store,2:Auth} */
function msdl_boot(): array
{
    $cfg = require __DIR__ . '/config.php';
    if (!is_dir($cfg['storage_dir']) || !is_writable($cfg['storage_dir'])) {
        http_response_code(500);
        exit('Thư mục storage/ không ghi được. Hãy cấp quyền ghi cho user của PHP-FPM.');
    }
    $store = new Store($cfg['storage_dir']);
    $auth = new Auth($cfg, $store);
    $auth->start();
    return [$cfg, $store, $auth];
}

/** URL tài nguyên tĩnh kèm ?v=<thời điểm sửa file> → file đổi thì URL đổi, trình duyệt không dùng bản cache cũ. */
function msdl_asset(string $path): string
{
    $file = dirname(__DIR__) . '/public/' . $path;
    $v = is_file($file) ? (string)filemtime($file) : '0';
    return $path . '?v=' . $v;
}
