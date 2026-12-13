<?php
/**
 * จำกัดจำนวนครั้งที่ล็อกอินผิด (กันการเดารหัสผ่านแบบ brute force)
 * ─────────────────────────────────────────────────────────────
 * - ผิดเกิน WANAWAN_LOGIN_MAX_PER_ACCOUNT ครั้ง (บัญชีเดียวกัน + IP เดียวกัน) ภายในช่วงเวลาที่กำหนด → ล็อกชั่วคราว
 * - ผิดเกิน WANAWAN_LOGIN_MAX_PER_IP ครั้ง จาก IP เดียวกัน (ทุกบัญชีรวมกัน) → ล็อกชั่วคราว
 * ตาราง login_attempts ถูกสร้างอัตโนมัติ (ดู config/migrations/add_login_attempts.sql)
 * ถ้าตารางใช้ไม่ได้ ระบบจะปล่อยให้ล็อกอินได้ตามปกติ (fail-open) และบันทึก error log ไว้
 */

const WANAWAN_LOGIN_WINDOW_MINUTES = 15;
const WANAWAN_LOGIN_MAX_PER_ACCOUNT = 5;
const WANAWAN_LOGIN_MAX_PER_IP = 20;

function wanawanLoginClientIp(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function wanawanLoginIdentifierHash(string $identifier): string
{
    return hash('sha256', mb_strtolower(trim($identifier)));
}

function wanawanLoginThrottleReady(PDO $pdo): bool
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
            attempt_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            identifier_hash CHAR(64) NOT NULL,
            ip_address VARCHAR(45) NOT NULL,
            attempted_at DATETIME NOT NULL,
            KEY idx_login_attempts_account (identifier_hash, ip_address, attempted_at),
            KEY idx_login_attempts_ip (ip_address, attempted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $ready = true;
    } catch (Throwable $e) {
        error_log('[login_throttle] ' . $e->getMessage());
        $ready = false;
    }
    return $ready;
}

/** คืน true ถ้าล็อกอินผิดบ่อยเกินไปและต้องรอก่อน */
function wanawanLoginIsBlocked(PDO $pdo, string $identifier): bool
{
    if (!wanawanLoginThrottleReady($pdo)) {
        return false;
    }
    try {
        $since = date('Y-m-d H:i:s', time() - WANAWAN_LOGIN_WINDOW_MINUTES * 60);
        $ip = wanawanLoginClientIp();

        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts WHERE identifier_hash = ? AND ip_address = ? AND attempted_at >= ?'
        );
        $stmt->execute([wanawanLoginIdentifierHash($identifier), $ip, $since]);
        if ((int) $stmt->fetchColumn() >= WANAWAN_LOGIN_MAX_PER_ACCOUNT) {
            return true;
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND attempted_at >= ?');
        $stmt->execute([$ip, $since]);
        return (int) $stmt->fetchColumn() >= WANAWAN_LOGIN_MAX_PER_IP;
    } catch (Throwable $e) {
        error_log('[login_throttle] ' . $e->getMessage());
        return false;
    }
}

function wanawanLoginRecordFailure(PDO $pdo, string $identifier): void
{
    if (!wanawanLoginThrottleReady($pdo)) {
        return;
    }
    try {
        $pdo->prepare(
            'INSERT INTO login_attempts (identifier_hash, ip_address, attempted_at) VALUES (?, ?, NOW())'
        )->execute([wanawanLoginIdentifierHash($identifier), wanawanLoginClientIp()]);
        // ล้างข้อมูลเก่าเป็นครั้งคราว
        if (random_int(1, 50) === 1) {
            $pdo->exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
        }
    } catch (Throwable $e) {
        error_log('[login_throttle] ' . $e->getMessage());
    }
}

function wanawanLoginClearFailures(PDO $pdo, string $identifier): void
{
    if (!wanawanLoginThrottleReady($pdo)) {
        return;
    }
    try {
        $pdo->prepare('DELETE FROM login_attempts WHERE identifier_hash = ? AND ip_address = ?')->execute([
            wanawanLoginIdentifierHash($identifier),
            wanawanLoginClientIp()
        ]);
    } catch (Throwable $e) {
        error_log('[login_throttle] ' . $e->getMessage());
    }
}
