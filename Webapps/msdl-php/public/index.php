<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
[$cfg, $store, $auth] = msdl_boot();

if ($auth->user() === null) {
    header('Location: login.php');
    exit;
}
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; img-src 'self' data:; connect-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
// Mã giao diện nằm ngoài docroot: chỉ trả về khi đã đăng nhập. {{asset:...}} → URL có ?v=timestamp.
$html = (string)file_get_contents(dirname(__DIR__) . '/app/views/app.html');
echo preg_replace_callback('/\{\{asset:([a-z0-9_\/.\-]+)\}\}/i', static fn(array $m): string => htmlspecialchars(msdl_asset($m[1]), ENT_QUOTES), $html);
