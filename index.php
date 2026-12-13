<?php

// redirect แบบ relative: ใช้ได้ทั้งตอนเว็บอยู่ที่ root ของโดเมน (/pages/home.php)
// และตอนเปิดผ่านโฟลเดอร์ย่อย เช่น http://localhost/wanawan_project/ (/wanawan_project/pages/home.php)
header('Location: pages/home.php');
exit();
