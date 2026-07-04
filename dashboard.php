<?php
session_start();
require_once 'config/database.php';
require_once 'includes/auth.php';

requireLogin(); // Redirect to login.php if not authenticated

$user = getCurrentUser();

// Guard: account may have been deactivated mid-session
if ($user === null) {
    session_destroy();
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>داشبورد</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { font-family: Tahoma, sans-serif; background: #f0f2f5; margin: 0; }
        header { background: #4f46e5; color: #fff; padding: .9rem 1.5rem; display: flex; justify-content: space-between; align-items: center; }
        header h2 { margin: 0; font-size: 1.1rem; }
        header a { color: #c7d2fe; text-decoration: none; font-size: .9rem; }
        header a:hover { color: #fff; }
        main { max-width: 860px; margin: 2rem auto; padding: 0 1rem; }
        .card { background: #fff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.1); padding: 1.5rem 2rem; margin-bottom: 1.5rem; }
        .card h1 { margin: 0 0 .75rem; font-size: 1.3rem; }
        .card p { margin: 0; color: #555; }
        .badge { display: inline-block; background: #e0e7ff; color: #3730a3; padding: .2rem .6rem; border-radius: 99px; font-size: .8rem; font-weight: bold; }
        .admin-panel { background: #fefce8; border: 1px solid #fde047; }
        .admin-panel h2 { margin: 0 0 .5rem; font-size: 1rem; color: #854d0e; }
        .admin-panel a { color: #92400e; font-weight: bold; }
    </style>
</head>
<body>

<header>
    <h2>خوش آمدید، <?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?></h2>
    <a href="logout.php">خروج</a>
</header>

<main>
    <div class="card">
        <h1>داشبورد <span class="badge"><?= htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') ?></span></h1>
        <p>این یک صفحه محافظت‌شده است. فقط کاربران احراز هویت‌شده می‌توانند آن را ببینند.</p>
    </div>

    <div class="card">
        <h1>اطلاعات حساب</h1>
        <p><strong>نام:</strong> <?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>ایمیل:</strong> <?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></p>
    </div>

    <?php if ($user['role'] === 'admin'): ?>
    <div class="card admin-panel">
        <h2>پنل مدیریت</h2>
        <p>شما ادمین هستید! <a href="admin/">رفتن به پنل مدیریت</a></p>
    </div>
    <?php endif; ?>
</main>

</body>
</html>
