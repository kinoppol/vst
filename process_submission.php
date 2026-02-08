<?php
session_start();

// ตรวจสอบสิทธิ์การเข้าถึง
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

/**
 * การเชื่อมต่อฐานข้อมูล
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

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    $assignment_id = $_POST['assignment_id'];
    $item_type = $_POST['item_type']; // 'file' หรือ 'link'

    try {
        $conn->beginTransaction();

        // 1. ตรวจสอบว่างานนี้ยังเปิดรับอยู่หรือไม่ (Deadline Check)
        $stmt = $conn->prepare("SELECT due_date FROM assignments WHERE assignment_id = :aid AND is_active = 1");
        $stmt->execute([':aid' => $assignment_id]);
        $task = $stmt->fetch();

        if (!$task) {
            throw new Exception("ไม่พบข้อมูลงานที่ระบุ");
        }

        $is_late = (strtotime(date('Y-m-d H:i:s')) > strtotime($task['due_date'])) ? 'late' : 'on_time';

        // 2. บันทึกลงตาราง submissions
        $stmt = $conn->prepare("INSERT INTO submissions (assignment_id, user_id, status) VALUES (:aid, :uid, :status)");
        $stmt->execute([
            ':aid' => $assignment_id,
            ':uid' => $user_id,
            ':status' => $is_late
        ]);
        $submission_id = $conn->lastInsertId();

        // 3. จัดการข้อมูล item (ไฟล์ หรือ ลิงก์)
        if ($item_type === 'file') {
            if (!isset($_FILES['file_upload']) || $_FILES['file_upload']['error'] !== UPLOAD_ERR_OK) {
                throw new Exception("เกิดข้อผิดพลาดในการอัปโหลดไฟล์");
            }

            $file = $_FILES['file_upload'];
            $upload_dir = 'uploads/'; // อย่าลืมสร้าง Folder นี้และตั้ง Permission
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $new_filename = uniqid('sub_') . '.' . $file_ext;
            $destination = $upload_dir . $new_filename;

            if (move_uploaded_file($file['tmp_name'], $destination)) {
                $stmt = $conn->prepare("INSERT INTO submission_items (submission_id, item_type, file_path, original_name) VALUES (:sid, 'file', :path, :name)");
                $stmt->execute([
                    ':sid' => $submission_id,
                    ':path' => $destination,
                    ':name' => $file['name']
                ]);
            } else {
                throw new Exception("ไม่สามารถย้ายไฟล์ไปยังที่จัดเก็บได้");
            }

        } elseif ($item_type === 'link') {
            $link_url = $_POST['link_url'];
            if (empty($link_url)) {
                throw new Exception("กรุณากรอก URL ลิงก์นำเสนอ");
            }

            $stmt = $conn->prepare("INSERT INTO submission_items (submission_id, item_type, link_url) VALUES (:sid, 'link', :url)");
            $stmt->execute([
                ':sid' => $submission_id,
                ':url' => $link_url
            ]);
        }

        $conn->commit();
        
        // ส่งกลับไปยังหน้า Dashboard พร้อมสถานะสำเร็จ
        header("Location: dashboard.php?success=1");
        exit();

    } catch (Exception $e) {
        $conn->rollBack();
        die("เกิดข้อผิดพลาด: " . $e->getMessage());
    }
} else {
    header("Location: dashboard.php");
    exit();
}