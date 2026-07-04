<?php
session_start();
require_once 'config/database.php';
require_once 'includes/csrf.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    if (!verifyCsrfToken()) {
        die('توکن امنیتی نامعتبر است.');
    }

    $name            = trim($_POST['name'] ?? '');
    $rawEmail        = trim($_POST['email'] ?? '');
    $email           = filter_var($rawEmail, FILTER_VALIDATE_EMAIL);
    $password        = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($name)) {
        $errors[] = 'نام الزامی است';
    }
    if (!$email) {
        $errors[] = 'ایمیل معتبر نیست';
    }
    if (strlen($password) < 8) {
        $errors[] = 'رمز عبور باید حداقل ۸ کاراکتر باشد';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'رمز عبور مطابقت ندارد';
    }

    // Check for duplicate email (only if email is valid)
    if ($email && empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'این ایمیل قبلاً ثبت شده است';
        }
    }

    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$name, $email, $hashedPassword]);

        header('Location: login.php?registered=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ثبت‌نام</title>
    <style>
        body { font-family: Tahoma, sans-serif; background: #f0f2f5; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .card { background: #fff; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,.15); width: 100%; max-width: 420px; }
        h1 { margin: 0 0 1.5rem; font-size: 1.4rem; text-align: center; }
        label { display: block; margin-bottom: .3rem; font-size: .9rem; }
        input[type=text], input[type=email], input[type=password] { width: 100%; padding: .6rem .8rem; margin-bottom: 1rem; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-size: .95rem; }
        button { width: 100%; padding: .75rem; background: #4f46e5; color: #fff; border: none; border-radius: 4px; font-size: 1rem; cursor: pointer; }
        button:hover { background: #4338ca; }
        .errors { background: #fee2e2; border: 1px solid #f87171; border-radius: 4px; padding: .75rem 1rem; margin-bottom: 1rem; }
        .errors li { margin: .25rem 0; font-size: .9rem; color: #b91c1c; }
        .login-link { text-align: center; margin-top: 1rem; font-size: .9rem; }
        a { color: #4f46e5; }
    </style>
</head>
<body>
<div class="card">
    <h1>ثبت‌نام</h1>

    <?php if (!empty($errors)): ?>
        <ul class="errors">
            <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="POST" action="register.php">
        <?= csrfInput() ?>

        <label for="name">نام</label>
        <input type="text" id="name" name="name" value="<?= htmlspecialchars($_POST['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>

        <label for="email">ایمیل</label>
        <input type="email" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>

        <label for="password">رمز عبور</label>
        <input type="password" id="password" name="password" required>

        <label for="confirm_password">تکرار رمز عبور</label>
        <input type="password" id="confirm_password" name="confirm_password" required>

        <button type="submit">ثبت‌نام</button>
    </form>

    <p class="login-link">حساب دارید؟ <a href="login.php">ورود</a></p>
</div>
</body>
</html>
