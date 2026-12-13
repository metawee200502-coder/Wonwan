<?php
require_once __DIR__ . '/../config/config.php'; // ตั้งค่า session cookie และ CSRF token ก่อนมี output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<!DOCTYPE html>
<html lang="th">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>สมัครสมาชิก - วนวรรณ</title>
        <?php require __DIR__ . '/../components/head_styles.php'; ?>

        <style>
            /* =========================================
                       สไตล์สำหรับหน้า สมัครสมาชิก (นักอ่านทั่วไป)
                       ========================================= */
            .signup-section {
                min-height: 100vh;
                padding-top: 70px;
                display: flex;
                align-items: center;
                justify-content: center;
                box-sizing: border-box;
                background-color: var(--bg-color);

                background-image: url("../assets/image/Background.png");
                background-size: cover;
                background-position: center;
            }

            .signup-card {
                background-color: var(--card-bg);
                padding: 40px;
                border-radius: var(--radius-lg);
                width: 100%;
                max-width: 380px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
                text-align: center;
            }

            .signup-logo {
                width: 56px;
                height: 56px;
                margin: 0 auto 10px;
                display: block;
            }

            .signup-title {
                font-size: var(--text-xl);
                color: var(--secondary-color);
                font-weight: 700;
                margin-bottom: 20px;
            }

            .input-group {
                margin-bottom: 15px;
                text-align: left;
            }

            .input-group label {
                display: block;
                font-size: var(--text-sm);
                margin-bottom: 5px;
                font-weight: 500;
                color: var(--text-dark);
            }

            .input-wrapper {
                position: relative;
            }

            .input-wrapper .input-icon {
                position: absolute;
                left: 12px;
                top: 50%;
                transform: translateY(-50%);
                color: var(--text-muted);
                display: flex;
                align-items: center;
            }

            .input-wrapper input {
                width: 100%;
                padding: 12px 40px 12px 40px;
                border: 1px solid var(--border-color);
                border-radius: var(--radius-md);
                font-family: var(--font-family);
                font-size: var(--text-sm);
                box-sizing: border-box;
            }

            .input-wrapper input:focus {
                outline: none;
                border-color: var(--secondary-color);
            }

            .toggle-password {
                position: absolute;
                right: 12px;
                top: 50%;
                transform: translateY(-50%);
                color: var(--text-muted);
                cursor: pointer;
                background: none;
                border: none;
                display: flex;
                align-items: center;
                padding: 0;
            }

            .toggle-password:hover {
                color: var(--primary-color);
            }

            .btn-primary {
                background-color: var(--primary-color);
                color: var(--text-light);
                border: none;
                padding: 12px;
                border-radius: 10px;
                cursor: pointer;
                font-size: var(--text-md);
                font-weight: 600;
                transition: background-color 0.3s;
                font-family: var(--font-family);
                margin-top: 10px;
            }

            .btn-block {
                width: 100%;
            }

            .btn-primary:hover {
                background-color: var(--primary-hover);
            }

            .signup-text {
                margin-top: 20px;
                font-size: var(--text-xs);
                color: var(--text-muted);
            }

            .signup-text a {
                color: var(--primary-color);
                font-weight: 600;
                text-decoration: none;
            }

            .form-error {
                color: var(--accent-red);
                text-align: center;
                margin-bottom: 15px;
                font-size: var(--text-xs);
            }
        </style>
        <link rel="stylesheet" href="/assets/css/layouts/auth.css?v=<?= filemtime(__DIR__ . '/../assets/css/layouts/auth.css') ?>">
    </head>
    <body>
        <?php include '../components/header.php'; ?>

        <main class="signup-section">
            <div class="signup-card">
                <img src="../assets/image/minilogo.png" alt="โลโก้ วนวรรณ" class="signup-logo">
                <h2 class="signup-title">สมัครสมาชิก</h2>
                <?php if (isset($_GET['error'])): ?>

                    <p class="form-error">
                        <?php
                        $errors = [
                            'empty' => 'กรุณากรอกข้อมูลให้ครบทุกช่อง',
                            'email' => 'รูปแบบอีเมลไม่ถูกต้อง',
                            'mismatch' => 'รหัสผ่านและยืนยันรหัสผ่านไม่ตรงกัน',
                            'short' => 'รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร',
                            'exists' => 'อีเมลนี้มีผู้ใช้งานแล้ว',
                            'server' => 'เกิดข้อผิดพลาด กรุณาลองใหม่อีกครั้ง'
                        ];
                        $code = $_GET['error'];
                        echo htmlspecialchars($errors[$code] ?? $errors['server']);
                        ?>

                    </p>
                <?php endif; ?>

                <form action="../process/process_register_reader.php" method="POST">
                    <div class="input-group">
                        <label for="fullname">ชื่อ-สกุล</label>
                        <div class="input-wrapper">
                        <span class="input-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                        </span>
                        <input type="text" id="fullname" name="fullname" placeholder="กรอกชื่อ-สกุลของคุณ" required>
                        </div>
                    </div>
                    <div class="input-group">
                        <label for="email">อีเมล</label>
                        <div class="input-wrapper">
                        <span class="input-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 6c0-1.1-.9-2-2-2H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6z"></path>
                                <path d="m22 6-10 7L2 6"></path>
                            </svg>
                        </span>
                        <input type="email" id="email" name="email" placeholder="กรอกอีเมลของคุณ" required>
                        </div>
                    </div>
                    <div class="input-group">
                        <label for="password">รหัสผ่าน</label>
                        <div class="input-wrapper">
                        <span class="input-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        </span>
                        <input type="password" id="password" name="password" placeholder="กรอกรหัสของคุณ" required minlength="8">
                        <button type="button" class="toggle-password" onclick="togglePassword('password', 'eyeIcon1')">
                            <svg id="eyeIcon1" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                        </div>
                    </div>
                    <div class="input-group">
                        <label for="confirm_password">ยืนยันรหัสผ่าน</label>
                        <div class="input-wrapper">
                        <span class="input-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        </span>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="กรอกรหัสของคุณ" required minlength="8">
                        <button type="button" class="toggle-password" onclick="togglePassword('confirm_password', 'eyeIcon2')">
                            <svg id="eyeIcon2" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                        </div>
                    </div>
                    <button type="submit" class="btn-primary btn-block">สมัครสมาชิก</button>
                </form>
                <p class="signup-text">มีบัญชีอยู่แล้วใช่ไหม? <a href="login.php">เข้าสู่ระบบ</a>
                </p>
            </div>
        </main>
        <script>
            function togglePassword(inputId, iconId) {
                const input = document.getElementById(inputId);
                input.type = input.type === 'password' ? 'text' : 'password';
            }
        </script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <style>
            /* สไตล์ป๊อปอัปแบบมินิมอลคุมโทนให้เข้ากับฟอร์มสมัครสมาชิกสีชมพู */
            .wanawan-minimal-popup {
                border-radius: 16px !important; /* ความโค้งมนเท่าการ์ดหลัก */
                padding: 2.5rem 2rem !important;
                box-shadow: 0 15px 35px rgba(201, 123, 139, 0.12) !important; /* เงาสีชมพูบาง ๆ */
                font-family: "Prompt", sans-serif !important;
            }
            .wanawan-minimal-title {
                font-size: 20px !important;
                font-weight: 500 !important;
                color: #175564 !important; /* สี secondary-color ดึงความเด่นข้อความ */
                margin-top: 15px !important;
            }
            .wanawan-minimal-text {
                font-size: 14px !important;
                color: #666666 !important;
                font-weight: 300 !important;
                margin-top: 8px !important;
            }
            .wanawan-minimal-btn {
                background-color: #c97b8b !important; /* สีชมพูหลัก (--primary-color) จาก styles.css */
                color: #ffffff !important;
                border-radius: 8px !important;
                padding: 10px 30px !important;
                font-size: 14px !important;
                font-weight: 400 !important;
                box-shadow: none !important;
                transition: background-color 0.2s ease;
            }
            .wanawan-minimal-btn:hover {
                background-color: #b5677a !important; /* สีชมพูตอน hover (--primary-hover) */
            }
        </style>
        <?php if (isset($_GET['success']) && $_GET['success'] == '1'): ?>

            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    Swal.fire({
                        icon: 'success' /* ใช้ไอคอนติ๊กถูกแบบทางการ คลีน ๆ ของระบบ */,
                        title: 'สมัครสมาชิกสำเร็จ',
                        text: 'ยินดีต้อนรับเข้าวนวรรณ',
                        confirmButtonText: 'เข้าสู่ระบบ',
                        iconColor: '#C97B8B' /* เปลี่ยนสีไอคอนติ๊กถูกเป็นสีชมพูให้เข้าธีม */,
                        background: '#FFFFFF',
                        allowOutsideClick: false,

                        // สั่งปิดพื้นหลังหลังมืดออกไป ให้โปร่งแสงมองเห็นฟอร์มเดิมชัดเจนที่สุด
                        backdrop: 'rgba(0, 0, 0, 0.15)',

                        // เรียกใช้คลาสดีไซน์มินิมอลที่เราตั้งค่าไว้ด้านบน
                        customClass: {
                            popup: 'wanawan-minimal-popup',
                            title: 'wanawan-minimal-title',
                            htmlContainer: 'wanawan-minimal-text',
                            confirmButton: 'wanawan-minimal-btn'
                        }
                    }).then(result => {
                        if (result.isConfirmed) {
                            window.location.href = 'login.php';
                        }
                    });
                });
            </script>
        <?php endif; ?>

    </body>
</html>
