<?php
// คัดลอกไฟล์นี้เป็น eval_config.php แล้วแก้ค่าให้ตรงกับเครื่องของคุณ
return [
    // URL ที่เปิดเว็บบนเครื่อง (ไม่ต้องมี / ปิดท้าย)
    // ถ้าเปิดเว็บด้วย http://localhost/pages/home.php ให้ใส่ 'http://localhost'
    'base_url' => 'http://localhost',

    // ฐานข้อมูล (ค่าเดียวกับใน config/config.php) ใช้อ่านข้อมูลหนังสืออย่างเดียว ไม่แก้ไขข้อมูล
    'db_dsn'  => 'mysql:host=localhost;dbname=wanawan_db;charset=utf8mb4',
    'db_user' => 'root',
    'db_pass' => '',

    // บัญชีผู้ใช้สำหรับทดสอบ Digital Twin (ต้องล็อกอินก่อนคุย)
    // แนะนำให้สมัครบัญชีผู้อ่านใหม่ไว้ทดสอบโดยเฉพาะ
    'test_email'    => 'tester@test.com',
    'test_password' => 'test12345',

    // จำนวนหนังสือที่ใช้ทดสอบ Digital Twin และ Book Genome (วิเคราะห์รายเล่ม)
    'num_books' => 10,

    // จำนวนครั้งที่รันซ้ำต่อโปรไฟล์ Book Genome (ใช้วัดความสม่ำเสมอ)
    'genome_repeats'  => 2,
    // จำนวนครั้งที่วิเคราะห์ซ้ำต่อเล่ม (Book Genome วิเคราะห์รายเล่ม)
    'analyze_repeats' => 3,

    // หน่วงเวลาระหว่างการเรียกแต่ละครั้ง (วินาที) กันโควตา Gemini เต็ม
    'delay_seconds' => 2.0,

    // เวลารอคำตอบสูงสุดต่อครั้ง (วินาที)
    'timeout_seconds' => 60,
];
