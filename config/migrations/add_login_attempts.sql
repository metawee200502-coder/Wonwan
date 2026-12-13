-- ตารางเก็บประวัติการล็อกอินผิด สำหรับจำกัดจำนวนครั้ง (config/login_throttle.php)
-- ระบบสร้างตารางนี้ให้อัตโนมัติเมื่อมีการล็อกอินครั้งแรก
-- ถ้าโฮสต์ไม่ให้สิทธิ์ CREATE TABLE กับผู้ใช้ฐานข้อมูลของเว็บ ให้รันไฟล์นี้เองหนึ่งครั้ง
CREATE TABLE IF NOT EXISTS login_attempts (
    attempt_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    identifier_hash CHAR(64) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at DATETIME NOT NULL,
    KEY idx_login_attempts_account (identifier_hash, ip_address, attempted_at),
    KEY idx_login_attempts_ip (ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
