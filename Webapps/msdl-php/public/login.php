<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
[$cfg, $store, $auth] = msdl_boot();

header('Content-Type: text/html; charset=utf-8');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

if ($auth->user() !== null) {
    header('Location: index.php');
    exit;
}

$error = null;
$userIn = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $ip = msdl_client_ip($cfg);
    $userIn = trim((string)($_POST['username'] ?? ''));
    $passIn = (string)($_POST['password'] ?? '');
    $wait = $auth->lockedFor($ip);
    if (!$auth->csrfOk($_POST['csrf'] ?? null)) {
        $error = 'Phiên biểu mẫu đã hết hạn. Vui lòng thử lại.';
    } elseif ($wait > 0) {
        $error = 'Đăng nhập sai quá nhiều lần. Vui lòng thử lại sau ' . (int)ceil($wait / 60) . ' phút.';
    } elseif (strlen($userIn) > 64 || strlen($passIn) > 256) {
        $error = 'Tên đăng nhập hoặc mật khẩu không chính xác.';
    } elseif ($auth->attempt($userIn, $passIn, $ip)) {
        header('Location: index.php'); // luôn về trang chính — không nhận tham số redirect (tránh open redirect)
        exit;
    } else {
        $error = 'Tên đăng nhập hoặc mật khẩu không chính xác.';
    }
}
$csrf = $auth->csrf();
$h = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Đăng nhập · MSDL — Tải ISO Windows</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='7' fill='%234f46e5'/%3E%3Cpath d='M16 7v12m0 0-5-5m5 5 5-5M8 24h16' stroke='white' stroke-width='3' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="<?= $h(msdl_asset('assets/login.css')) ?>">
</head>
<body>
    <main class="shell">
        <aside class="brand">
            <div class="logo">
                <div class="logo-mark">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 11 5 5 5-5"/><path d="M5 21h14"/></svg>
                </div>
                <span>MSDL</span>
            </div>
            <div>
                <h1>Tải ISO Windows<br>trực tiếp từ Microsoft</h1>
                <p class="lead">Lấy link tải chính thức cho Windows 11, Windows 10 và Windows Server — tệp được tải thẳng từ máy chủ Microsoft.</p>
                <ul class="features">
                    <li><div class="ico"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg></div>
                        <div><b>Windows 11 / 10 / 8.1</b><span class="sub">Nhiều ngôn ngữ, x64 và ARM64</span></div></li>
                    <li><div class="ico"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="7" rx="1"/><rect x="2" y="14" width="20" height="7" rx="1"/><path d="M6 6.5h.01M6 17.5h.01"/></svg></div>
                        <div><b>Server &amp; Enterprise</b><span class="sub">Bản dùng thử từ Evaluation Center</span></div></li>
                    <li><div class="ico"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="4 17 10 11 4 5"/><path d="M12 19h8"/></svg></div>
                        <div><b>Lệnh tải nhanh</b><span class="sub">wget, curl, aria2 — sao chép một chạm</span></div></li>
                </ul>
            </div>
            <div class="foot">&copy; <?= date('Y') ?> MSDL</div>
        </aside>

        <section class="panel">
            <h2>Chào mừng trở lại</h2>
            <p class="hint">Đăng nhập để tiếp tục vào hệ thống.</p>

            <?php if ($error !== null): ?>
                <div class="alert" role="alert">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
                    <div><?= $h($error) ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" id="loginForm" autocomplete="on">
                <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                <div class="field">
                    <label for="username">Tên đăng nhập</label>
                    <div class="input">
                        <input type="text" id="username" name="username" placeholder="Nhập tên đăng nhập" autocomplete="username" maxlength="64" required autofocus value="<?= $h($userIn) ?>">
                        <svg class="lead" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    </div>
                </div>
                <div class="field">
                    <label for="password">Mật khẩu</label>
                    <div class="input">
                        <input type="password" id="password" name="password" placeholder="Nhập mật khẩu" autocomplete="current-password" maxlength="256" required>
                        <svg class="lead" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <button type="button" class="toggle" id="togglePw" aria-label="Hiện/ẩn mật khẩu" title="Hiện/ẩn mật khẩu">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <button class="btn" type="submit" id="submitBtn">
                    <span class="spinner"></span><span id="btnText">Đăng nhập</span>
                </button>
            </form>
            <div class="note">Chỉ dành cho người dùng được cấp tài khoản.</div>
        </section>
    </main>
    <script src="<?= $h(msdl_asset('assets/login.js')) ?>"></script>
</body>
</html>
