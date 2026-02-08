<?php
/**
 * ไฟล์สำหรับออกจากระบบ (Logout)
 * ทำหน้าที่ทำลาย Session ทั้งหมดและเปลี่ยนเส้นทางผู้ใช้กลับหน้าแรก
 */

// เริ่มต้น Session เพื่อให้เข้าถึงข้อมูลที่ต้องการลบ
session_start();

// ล้างค่าตัวแปร Session ทั้งหมด
$_SESSION = array();

// ถ้ามีการใช้ Cookie สำหรับ Session ให้ลบออกด้วยเพื่อความปลอดภัยสูงสุด
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// ทำลาย Session ในฝั่ง Server
session_destroy();

// ส่งผู้ใช้งานกลับไปยังหน้าล็อกอิน (index.php)
header("Location: index.php");
exit();
?>