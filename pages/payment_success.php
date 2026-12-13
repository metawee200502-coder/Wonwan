<?php
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location:/pages/login.php');
    exit();
}
require_once __DIR__ . '/../config/config.php';
$number = trim($_GET['number'] ?? '');
$stmt = $pdo->prepare('SELECT order_number,total_amount,payment_status FROM orders WHERE order_number=? AND user_id=?');
$stmt->execute([$number, (int) $_SESSION['user_id']]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$order) {
    http_response_code(404);
    exit('ไม่พบคำสั่งซื้อ');
}
?>

<!DOCTYPE html>
<html lang="th">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>ส่งหลักฐานสำเร็จ - วนวรรณ</title>
        <?php require __DIR__ . '/../components/head_styles.php'; ?>
        <style>
            * {
                box-sizing: border-box;
            }
            .success-wrap {
                max-width: 680px;
                margin: 70px auto 100px;
                padding: 0 20px;
            }
            .success-card {
                text-align: center;
                background: #fff;
                border: 1px solid #e2d8d1;
                border-radius: 24px;
                padding: 52px 45px;
                box-shadow: 0 12px 38px rgba(64, 50, 42, 0.1);
            }
            .success-icon {
                width: 92px;
                height: 92px;
                margin: 0 auto 24px;
                border-radius: 50%;
                display: grid;
                place-items: center;
                background: #e7f1e4;
                color: #4d8145;
                font-size: 48px;
            }
            .success-card h1 {
                color: var(--secondary-color);
                font-size: 32px;
                margin: 0 0 12px;
            }
            .lead {
                font-size: 19px;
                color: #4d8145;
                font-weight: 600;
                margin: 0 0 12px;
            }
            .message {
                color: var(--text-muted);
                line-height: 1.75;
                max-width: 480px;
                margin: 0 auto;
            }
            .order-box {
                margin: 28px auto;
                padding: 18px;
                border-radius: 12px;
                background: #faf1ed;
                color: var(--text-muted);
            }
            .order-box strong {
                display: block;
                color: var(--secondary-color);
                font-size: 19px;
                margin-bottom: 5px;
            }
            .actions {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 12px;
                margin-top: 28px;
            }
            .btn {
                min-height: 50px;
                border-radius: 9px;
                display: grid;
                place-items: center;
                text-decoration: none;
                font-weight: 600;
            }
            .continue {
                border: 1px solid #d3948b;
                color: #d3948b;
                background: #fff;
            }
            .detail {
                border: 1px solid var(--secondary-color);
                color: #fff;
                background: var(--secondary-color);
            }
            .notice-hint {
                margin-top: 22px;
                color: #7b746e;
                font-size: 13px;
            }
            @media (max-width: 520px) {
                .success-wrap {
                    margin-top: 35px;
                }
                .success-card {
                    padding: 38px 22px;
                }
                .actions {
                    grid-template-columns: 1fr;
                }
            }
        </style>
    </head>
    <body>
        <?php require __DIR__.'/../components/header.php';?>
        <main class="success-wrap">
            <section class="success-card">
                <div class="success-icon">✓</div>
                <h1>ส่งหลักฐานการชำระเงินสำเร็จ</h1>
                <p class="lead">โปรดรอทางร้านตรวจสอบคำสั่งซื้อ</p>
                <p class="message">ขอบคุณที่เลือกซื้อหนังสือกับวนวรรณ เมื่อร้านค้าตรวจสอบสลิปและยอดชำระเรียบร้อยแล้ว ระบบจะแจ้งสถานะให้คุณทราบผ่านกระดิ่งแจ้งเตือน</p>
                <div class="order-box"><strong>คำสั่งซื้อ #<?=htmlspecialchars($order['order_number'])?></strong><span>ยอดชำระ ฿<?=number_format($order['total_amount'],2)?></span>
                </div>
                <div class="actions"><a class="btn continue" href="/pages/home.php">เลือกซื้อต่อ</a><a class="btn detail" href="/pages/order_receipt.php?number=<?=urlencode($order['order_number'])?>">ดูรายละเอียดคำสั่งซื้อ</a>
                </div>
                <p class="notice-hint">🔔 สถานะปัจจุบัน: รอตรวจสอบคำสั่งซื้อ</p>
            </section>
        </main>
        <?php require __DIR__.'/../components/footer.php';?>
    </body>
</html>
