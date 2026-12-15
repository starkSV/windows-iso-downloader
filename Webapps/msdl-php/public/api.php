<?php
declare(strict_types=1);

/**
 * API JSON của MSDL-PHP.
 *   GET api.php?action=catalog
 *   GET api.php?action=skuinfo&product_id=3262
 *   GET api.php?action=links&product_id=3262&sku_id=...[&force=1]
 *   GET api.php?action=evallinks&product=server-2025
 *   GET api.php?action=me        (tên người dùng + CSRF)
 *   GET api.php?action=health    (công khai)
 *   Mọi action khác yêu cầu đăng nhập (401 nếu chưa).
 */

require_once dirname(__DIR__) . '/app/bootstrap.php';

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

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    out(405, ['error' => 'Method not allowed']);
}

$action = (string)($_GET['action'] ?? '');

try {
    [$cfg, $store, $auth] = msdl_boot();
    $load = static fn(string $f): array => json_decode((string)@file_get_contents($f), true) ?: [];
    $current = $load($cfg['products_file']);
    // Phiên bản cũ (ID đã kiểm tra còn dùng được với API Microsoft); ID trùng bản hiện hành thì bản hiện hành thắng.
    $products = $current + $load(dirname($cfg['products_file']) . '/legacy.json');
    $archived = $load(dirname($cfg['products_file']) . '/archived.json'); // Win 7/Vista/XP: chỉ là liên kết ngoài

    if ($action === 'health') { // công khai, không lộ phiên bản
        out(200, ['ok' => true, 'curl' => function_exists('curl_init'), 'worker' => ($cfg['worker_url'] ?? '') !== '']);
    }
    $user = $auth->user();
    if ($user === null) {
        out(401, ['error' => 'Cần đăng nhập.', 'login' => true]);
    }
    session_write_close(); // nhả khóa file phiên: các request chậm (gọi Microsoft) không chặn nhau
    $store->gc();
    $http = new Http($cfg);
    $svc = new Service(new Microsoft($http, $store, $cfg), new EvalCenter($http), $store, $cfg, $products);

    switch ($action) {
        case 'me':
            session_start(); // mở lại để đọc/tạo token CSRF
            $csrf = $auth->csrf();
            session_write_close();
            out(200, ['username' => $user, 'csrf' => $csrf]);

        case 'catalog':
            $consumer = [];
            foreach ($products as $id => $p) {
                $consumer[] = ['id' => (string)$id] + $p;
            }
            $arch = [];
            foreach ($archived as $id => $p) {
                $arch[] = ['id' => (string)$id] + $p;
            }
            $eval = [];
            foreach (EvalCenter::PRODUCTS as $slug => $p) {
                $eval[] = ['slug' => $slug, 'name' => $p['name']];
            }
            header('Cache-Control: public, max-age=300');
            out(200, ['consumer' => $consumer, 'archived' => $arch, 'eval' => $eval]);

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
            $ip = msdl_client_ip($cfg);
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
