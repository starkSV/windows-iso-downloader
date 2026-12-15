<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
[$cfg, $store, $auth] = msdl_boot();

// Chỉ nhận POST kèm CSRF để trang bên ngoài không thể ép người dùng đăng xuất.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $auth->csrfOk($_POST['csrf'] ?? null)) {
    $auth->logout();
}
header('Location: login.php');
exit;
