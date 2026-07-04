<?php
session_start();
require_once 'config/database.php';
require_once 'includes/csrf.php';

// Already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    if (!verifyCsrfToken()) {
        die('توکن امنیتی نامعتبر است.');
    }

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $ip       = $_SERVER['REMOTE_ADDR'];

    // Rate limiting
    if (!checkLoginAttempts($pdo, $email, $ip)) {
        $error = 'تلاش‌های زیادی انجام شده. ۱۵ دقیقه صبر کنید.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Successful login — do NOT record an attempt
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];

            // Update last login timestamp
            $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")
                ->execute([$user['id']]);

            // Regenerate session ID to prevent session fixation
            session_regenerate_id(true);

            header('Location: dashboard.php');
            exit;
        } else {
            // Record failed attempt
            recordLoginAttempt($pdo, $email, $ip);
            $error = 'ایمیل یا رمز عبور اشتباه است';
        }
    }
}

// ── Rate-limiting helpers ────────────────────────────────────────────────────

function checkLoginAttempts(PDO $pdo, string $email, string $ip): bool
{
    // Purge stale attempts older than 15 minutes
    $pdo->prepare(
        "DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE)"
    )->execute();

    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM login_attempts
        WHERE (email = ? OR ip_address = ?)
          AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
    ");
    $stmt->execute([$email, $ip]);

    return (int) $stmt->fetchColumn() < 5;
}

function recordLoginAttempt(PDO $pdo, string $email, string $ip): void
{
    $pdo->prepare("INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)")
        ->execute([$email, $ip]);
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ورود</title>
    <style>
        body { font-family: Tahoma, sans-serif; background: #f0f2f5; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .card { background: #fff; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,.15); width: 100%; max-width: 380px; }
        h1 { margin: 0 0 1.5rem; font-size: 1.4rem; text-align: center; }
        label { display: block; margin-bottom: .3rem; font-size: .9rem; }
        input[type=email], input[type=password] { width: 100%; padding: .6rem .8rem; margin-bottom: 1rem; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-size: .95rem; }
        button { width: 100%; padding: .75rem; background: #4f46e5; color: #fff; border: none; border-radius: 4px; font-size: 1rem; cursor: pointer; }
        button:hover { background: #4338ca; }
        .error { background: #fee2e2; border: 1px solid #f87171; border-radius: 4px; padding: .75rem 1rem; margin-bottom: 1rem; font-size: .9rem; color: #b91c1c; }
        .success { background: #dcfce7; border: 1px solid #86efac; border-radius: 4px; padding: .75rem 1rem; margin-bottom: 1rem; font-size: .9rem; color: #166534; }
        .register-link { text-align: center; margin-top: 1rem; font-size: .9rem; }
        a { color: #4f46e5; }
    </style>
</head>
<body>
<div class="card">
    <h1>ورود به حساب</h1>

    <?php if (isset($_GET['registered'])): ?>
        <div class="success">ثبت‌نام موفق! اکنون وارد شوید.</div>
    <?php endif; ?>

    <?php if (isset($_GET['logged_out'])): ?>
        <div class="success">با موفقیت خارج شدید.</div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <?= csrfInput() ?>

        <label for="email">ایمیل</label>
        <input type="email" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required autofocus>

        <label for="password">رمز عبور</label>
        <input type="password" id="password" name="password" required>

        <button type="submit">ورود</button>
    </form>

    <p class="register-link">حساب ندارید؟ <a href="register.php">ثبت‌نام</a></p>
</div>
</body>
</html>
