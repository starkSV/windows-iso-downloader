<?php
declare(strict_types=1);

/**
 * API JSON của MSDL-PHP.
 *   GET api.php?action=catalog
 *   GET api.php?action=skuinfo&product_id=3262
 *   GET api.php?action=links&product_id=3262&sku_id=...[&force=1]
 *   GET api.php?action=evallinks&product=server-2025
 *   GET api.php?action=health
 */

$app = dirname(__DIR__) . '/app';
foreach (['MsdlException', 'Store', 'RateLimiter', 'Http', 'Microsoft', 'EvalCenter', 'Service'] as $c) {
    require_once "$app/$c.php";
}
$cfg = require "$app/config.php";

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

function out(int $code, array $body): never
{
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function clientIp(array $cfg): string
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

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    out(405, ['error' => 'Method not allowed']);
}

$products = json_decode((string)@file_get_contents($cfg['products_file']), true) ?: [];
$action = (string)($_GET['action'] ?? '');

try {
    if (!is_dir($cfg['storage_dir']) || !is_writable($cfg['storage_dir'])) {
        out(500, ['error' => 'Thư mục storage/ không ghi được. Hãy cấp quyền ghi cho user của PHP-FPM.']);
    }
    $store = new Store($cfg['storage_dir']);
    $store->gc();
    $http = new Http($cfg);
    $svc = new Service(new Microsoft($http, $store, $cfg), new EvalCenter($http), $store, $cfg, $products);

    switch ($action) {
        case 'health':
            out(200, ['ok' => true, 'php' => PHP_VERSION, 'curl' => function_exists('curl_init'), 'worker' => ($cfg['worker_url'] ?? '') !== '']);

        case 'catalog':
            $consumer = [];
            foreach ($products as $id => $p) {
                $consumer[] = ['id' => (string)$id] + $p;
            }
            $eval = [];
            foreach (EvalCenter::PRODUCTS as $slug => $p) {
                $eval[] = ['slug' => $slug, 'name' => $p['name']];
            }
            header('Cache-Control: public, max-age=300');
            out(200, ['consumer' => $consumer, 'eval' => $eval]);

        case 'skuinfo':
            $pid = (string)($_GET['product_id'] ?? '');
            if (!ctype_digit($pid) || !$svc->hasProduct($pid)) {
                out(404, ['error' => 'Sản phẩm không tồn tại.']);
            }
            $r = $svc->skus($pid);
            header('X-MSDL-Cache: ' . $r['cache']);
            out(200, ['product_id' => $pid, 'languages' => $r['languages']]);

        case 'links':
            $pid = (string)($_GET['product_id'] ?? '');
            $sku = (string)($_GET['sku_id'] ?? '');
            if (!ctype_digit($pid) || !$svc->hasProduct($pid)) {
                out(404, ['error' => 'Sản phẩm không tồn tại.']);
            }
            if (!preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $sku)) {
                out(400, ['error' => 'sku_id không hợp lệ.']);
            }
            $force = ($_GET['force'] ?? '') === '1' || ($_GET['force'] ?? '') === 'true';
            $rl = new RateLimiter($store, (float)$cfg['rate_limit_per_min'], (float)$cfg['rate_limit_burst']);
            $ip = clientIp($cfg);
            $r = $svc->links($pid, $sku, $force, static fn(): bool => $rl->allow($ip));
            header('X-MSDL-Link-Status: ' . $r['cache']);
            out(200, ['product_id' => $pid, 'sku_id' => $sku] + $r);

        case 'evallinks':
            $slug = (string)($_GET['product'] ?? '');
            if (!isset(EvalCenter::PRODUCTS[$slug])) {
                out(404, ['error' => 'Sản phẩm dùng thử không tồn tại.']);
            }
            $r = $svc->evalLinks($slug);
            header('X-MSDL-Cache: ' . $r['cache']);
            out(200, ['product' => $slug, 'name' => EvalCenter::PRODUCTS[$slug]['name']] + $r);

        default:
            out(400, ['error' => 'action không hợp lệ.']);
    }
} catch (MsdlException $e) {
    $body = ['error' => $e->getMessage()];
    if ($e->kind === MsdlException::SENTINEL) {
        $body['lockdown'] = true;
    }
    out($e->httpCode, $body);
} catch (Throwable $e) {
    error_log('[msdl] ' . $e);
    out(500, ['error' => 'Lỗi máy chủ nội bộ.']);
}
