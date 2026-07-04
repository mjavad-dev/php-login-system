موضوع و محتوای جلسه:
پروژه: سیستم لاگین

احراز هویت امن با PHP و Session

سیستم ثبت‌نام و ورود کاربران با
Hash رمز عبور، Session و CSRF Protection

مدرس

لقمان آوند

رویکرد

AI-First
=======
گام ۱
جدول کاربران
SQL
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    is_active TINYINT(1) DEFAULT 1,
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- جدول تلاش‌های لاگین (برای محدودیت نرخ)
CREATE TABLE login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
=======
امنیت رمز عبور
Hash کردن رمز عبور
هرگز رمز عبور را به صورت متن ساده ذخیره نکنید!
PHP
<?php
// Hash کردن هنگام ثبت‌نام
$password = 'MySecure123';
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
// نتیجه: $2y$10$... (60 کاراکتر)

// بررسی هنگام ورود
$inputPassword = $_POST['password'];
if (password_verify($inputPassword, $hashedPassword)) {
    echo "رمز صحیح است!";
} else {
    echo "رمز اشتباه است!";
}
password_hash()

رمز را به hash تبدیل می‌کند (با salt خودکار)

password_verify()

رمز ورودی را با hash مقایسه می‌کند
=======
گام ۲
فرم ثبت‌نام
REGISTER.PHP
<?php
session_start();
require_once 'config/database.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];
    
    // اعتبارسنجی
    if (empty($name)) $errors[] = 'نام الزامی است';
    if (!$email) $errors[] = 'ایمیل معتبر نیست';
    if (strlen($password) < 8) $errors[] = 'رمز عبور باید حداقل 8 کاراکتر باشد';
    if ($password !== $confirmPassword) $errors[] = 'رمز عبور مطابقت ندارد';
    
    // بررسی تکراری نبودن ایمیل
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $errors[] = 'این ایمیل قبلاً ثبت شده است';
    }
    
    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$name, $email, $hashedPassword]);
        
        header('Location: login.php?registered=1');
        exit;
    }
}
=======
گام ۳
فرم ورود
LOGIN.PHP
<?php
session_start();
require_once 'config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    // دریافت کاربر
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        // ورود موفق
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        
        // به‌روزرسانی آخرین ورود
        $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
        
        // Regenerate session ID (امنیتی)
        session_regenerate_id(true);
        
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'ایمیل یا رمز عبور اشتباه است';
    }
}
=======
Session
مدیریت Session
PHP
<?php
// شروع session در ابتدای هر صفحه
session_start();

// ذخیره اطلاعات در session
$_SESSION['user_id'] = 1;
$_SESSION['user_name'] = 'علی';

// خواندن از session
$userId = $_SESSION['user_id'] ?? null;

// حذف یک کلید
unset($_SESSION['temp_data']);

// نابود کردن کل session (خروج)
session_destroy();
نکات امنیتی Session:

session_regenerate_id(true) پس از لاگین

استفاده از HTTPS در تولید

تنظیم timeout برای session
=======
گام ۴
Middleware احراز هویت
INCLUDES/AUTH.PHP
<?php
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: /login.php');
        exit;
    }
}

function requireAdmin(): void {
    requireLogin();
    if ($_SESSION['user_role'] !== 'admin') {
        http_response_code(403);
        die('دسترسی غیرمجاز');
    }
}

function getCurrentUser(): ?array {
    global $pdo;
    if (!isLoggedIn()) return null;
    
    $stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}
استفاده در صفحات محافظت‌شده:
<?php
session_start();
require_once 'includes/auth.php';
requireLogin(); // redirect اگر لاگین نباشد

// ادامه صفحه...
=======
گام ۵
محافظت CSRF

CSRF: مهاجم کاربر را فریب می‌دهد تا درخواست ناخواسته ارسال کند

INCLUDES/CSRF.PHP
<?php
function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfInput(): string {
    return '<input type="hidden" name="csrf_token" value="' . generateCsrfToken() . '">';
}

function verifyCsrfToken(): bool {
    $token = $_POST['csrf_token'] ?? '';
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

// استفاده در فرم:
// <form method="POST">
//     <?= csrfInput() ?>
//     ...
// </form>

// بررسی در پردازش:
// if (!verifyCsrfToken()) die('توکن نامعتبر');
=======
گام ۶
محدودیت نرخ (Rate Limiting)
PHP
<?php
function checkLoginAttempts($pdo, $email, $ip): bool {
    // حذف تلاش‌های قدیمی (بیش از 15 دقیقه)
    $pdo->prepare("DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE)")->execute();
    
    // شمارش تلاش‌های اخیر
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM login_attempts 
        WHERE (email = ? OR ip_address = ?)
        AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
    ");
    $stmt->execute([$email, $ip]);
    
    return $stmt->fetchColumn() < 5; // حداکثر 5 تلاش
}

function recordLoginAttempt($pdo, $email, $ip): void {
    $stmt = $pdo->prepare("INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)");
    $stmt->execute([$email, $ip]);
}

// استفاده در login.php
$ip = $_SERVER['REMOTE_ADDR'];
if (!checkLoginAttempts($pdo, $email, $ip)) {
    die('تلاش‌های زیادی انجام شده. ۱۵ دقیقه صبر کنید.');
}
=======
گام ۷
خروج از سیستم
LOGOUT.PHP
<?php
session_start();

// حذف همه متغیرهای session
$_SESSION = [];

// حذف کوکی session
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// نابودی session
session_destroy();

// redirect به صفحه ورود
header('Location: login.php?logged_out=1');
exit;
=======
گام ۸
داشبورد کاربر
DASHBOARD.PHP
<?php
session_start();
require_once 'config/database.php';
require_once 'includes/auth.php';

requireLogin(); // محافظت از صفحه

$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <title>داشبورد</title>
</head>
<body>
    <header>
        <p>خوش آمدید، <?= htmlspecialchars($user['name']) ?></p>
        <a href="logout.php">خروج</a>
    </header>
    
    <main>
        <h1>داشبورد</h1>
        <p>این یک صفحه محافظت‌شده است.</p>
        
        <?php if ($user['role'] === 'admin'): ?>
            <p>شما ادمین هستید!</p>
            <a href="admin/">پنل مدیریت</a>
        <?php endif; ?>
    </main>
</body>
</html>
=======
چک‌لیست
چک‌لیست امنیتی
password_hash()

Hash امن رمز عبور

Prepared Statements

جلوگیری از SQL Injection

CSRF Token

محافظت فرم‌ها

session_regenerate_id()

جلوگیری از Session Fixation

Rate Limiting

جلوگیری از Brute Force

htmlspecialchars()

جلوگیری از XSS
=======
پیش‌نمایش
جلسه بعد: بازیابی رمز عبور

در جلسه آینده، سیستم بازیابی رمز عبور با توکن امن می‌سازیم

ارسال ایمیل بازیابی
توکن امن یکبار مصرف
انقضای توکن
تنظیم رمز جدید
=======
سیستم لاگین امن و حرفه‌ای

Hash رمز عبور، Session، CSRF و Rate Limiting

«امنیت یک ویژگی نیست، یک الزام است.»

تمرین: قابلیت "مرا به خاطر بسپار" اضافه کنید
=======
