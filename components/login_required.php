<?php
/**
 * หน้าแจ้งว่าต้องเข้าสู่ระบบก่อนใช้ฟีเจอร์ (แทนการพาไปหน้าเข้าสู่ระบบทันที) รายการแก้ไข SUS ข้อ 18
 * ใช้: $loginRequiredTitle, $loginRequiredText แล้ว require ไฟล์นี้ (จบการทำงานในไฟล์นี้)
 * หลังเข้าสู่ระบบ ระบบจะพากลับมาหน้าเดิมผ่าน $_SESSION['login_redirect']
 */
$_SESSION['login_redirect'] = $_SERVER['REQUEST_URI'] ?? '/pages/home.php';
$loginRequiredTitle = $loginRequiredTitle ?? 'กรุณาเข้าสู่ระบบ';
$loginRequiredText = $loginRequiredText ?? 'ฟีเจอร์นี้ใช้ได้เฉพาะสมาชิก';
?>
<!DOCTYPE html>
<html lang="th">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($loginRequiredTitle) ?> - วนวรรณ</title>
        <?php require __DIR__ . '/head_styles.php'; ?>
        <style>
            .login-required {
                max-width: 560px;
                margin: 70px auto 100px;
                padding: 44px 36px;
                text-align: center;
                background: #fff;
                border: 1px solid var(--border-color);
                border-radius: 20px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            }
            .login-required__icon {
                font-size: 44px;
                margin-bottom: 12px;
            }
            .login-required h1 {
                color: var(--secondary-color);
                font-size: 26px;
                margin: 0 0 12px;
            }
            .login-required p {
                color: var(--text-muted);
                line-height: 1.7;
                margin: 0 0 26px;
            }
            .login-required__actions {
                display: flex;
                gap: 12px;
                justify-content: center;
                flex-wrap: wrap;
            }
            .login-required__actions a {
                min-width: 150px;
                padding: 12px 20px;
                border-radius: 10px;
                font-weight: 600;
                text-decoration: none;
                border: 1px solid #b0566a;
            }
            .login-required__login {
                background: #b0566a;
                color: #fff;
            }
            .login-required__register {
                background: #fff;
                color: #b0566a;
            }
            .login-required__back {
                display: inline-block;
                margin-top: 20px;
                color: var(--text-muted);
            }
            @media (max-width: 520px) {
                .login-required {
                    margin: 30px 16px 60px;
                    padding: 32px 20px;
                }
            }
        </style>
    </head>
    <body>
        <?php require __DIR__ . '/header.php'; ?>
        <main class="login-required" role="main">
            <div class="login-required__icon" aria-hidden="true">🔒</div>
            <h1><?= htmlspecialchars($loginRequiredTitle) ?></h1>
            <p><?= htmlspecialchars($loginRequiredText) ?></p>
            <div class="login-required__actions">
                <a class="login-required__login" href="/pages/login.php">เข้าสู่ระบบ</a>
                <a class="login-required__register" href="/pages/register.php">สมัครสมาชิกฟรี</a>
            </div>
            <a class="login-required__back" href="javascript:history.back()">ย้อนกลับ</a>
        </main>
        <?php require __DIR__ . '/footer.php'; ?>
    </body>
</html>
<?php
exit();
