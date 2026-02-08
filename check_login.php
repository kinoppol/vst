<?php
session_start();
//exit();
/**
 * ส่วนการเชื่อมต่อฐานข้อมูล
 * ปรับแก้ค่าตามเซิร์ฟเวอร์ของคุณ
 */
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "file_submission_db";

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// ตรวจสอบว่ามีการส่งค่ามาจากฟอร์มหรือไม่
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password']; // ในระบบจริงควรใช้ password_hash และ password_verify

    /**
     * ค้นหาผู้ใช้จากฐานข้อมูล
     * หมายเหตุ: ในตารางตัวอย่างที่เราออกแบบก่อนหน้า เรายังไม่มีคอลัมน์ password
     * ควรเพิ่ม SQL: ALTER TABLE users ADD COLUMN password VARCHAR(255) AFTER username;
     */
    $sql = "SELECT user_id, username,password, full_name, role FROM users WHERE username = :username LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':username', $username);
    $stmt->execute();
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // ตรวจสอบรหัสผ่าน (ตัวอย่างนี้ใช้แบบธรรมดา แต่แนะนำให้เปลี่ยนเป็น password_verify)
         if (password_verify($password, $user['password'])) {
        
        // สำหรับการทดสอบเบื้องต้น (สมมติว่ารหัสผ่านคือ '1234')
        //if ($password === '1234') {
            // สร้าง Session
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];

            // ล็อกอินสำเร็จ ส่งไปหน้า Dashboard
            header("Location: dashboard.php");
            exit();
        } else {
            // รหัสผ่านผิด
            print  $password;
            //header("Location: index.php?error=1");
            exit();
        }
    } else {
        // ไม่พบชื่อผู้ใช้งาน
        header("Location: index.php?error=1");
        exit();
    }
} else {
    // ถ้าไม่ได้เข้าด้วย POST ให้ดีดกลับไปหน้าล็อกอิน
    header("Location: index.php");
    exit();
}