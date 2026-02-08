<?php
session_start();

// ตรวจสอบสิทธิ์ (ต้องเป็น admin เท่านั้น)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Access Denied: สำหรับผู้ดูแลระบบเท่านั้น");
}

/**
 * การเชื่อมต่อฐานข้อมูล
 */
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "file_submission_db";

$message = "";

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // ประมวลผลการส่งฟอร์ม
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $title = $_POST['title'];
        $description = $_POST['description'];
        $due_date = $_POST['due_date']; // รับค่าจาก datetime-local

        if (!empty($title) && !empty($due_date)) {
            $sql = "INSERT INTO assignments (title, description, due_date) VALUES (:title, :desc, :due)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':title' => $title,
                ':desc' => $description,
                ':due' => $due_date
            ]);
            
            header("Location: admin_dashboard.php?success=created");
            exit();
        } else {
            $message = "กรุณากรอกข้อมูลหัวข้อและกำหนดเวลาให้ครบถ้วน";
        }
    }
} catch(PDOException $e) {
    $message = "Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สร้างหัวข้องานใหม่ - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Sarabun', sans-serif; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">

    <nav class="bg-indigo-700 shadow-lg text-white">
        <div class="max-w-7xl mx-auto px-4 py-4 flex justify-between items-center">
            <h1 class="text-xl font-bold">สร้างหัวข้องานใหม่</h1>
            <a href="admin_dashboard.php" class="text-sm bg-indigo-600 hover:bg-indigo-500 px-4 py-2 rounded transition">กลับหน้าหลัก</a>
        </div>
    </nav>

    <main class="max-w-2xl mx-auto py-12 px-4">
        <div class="bg-white shadow-xl rounded-lg overflow-hidden">
            <div class="p-8">
                <?php if ($message): ?>
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6" role="alert">
                        <p><?php echo $message; ?></p>
                    </div>
                <?php endif; ?>

                <form action="create_assignment.php" method="POST" class="space-y-6">
                    <div>
                        <label for="title" class="block text-sm font-semibold text-gray-700">ชื่อหัวข้องาน / โปรเจกต์</label>
                        <input type="text" name="title" id="title" required placeholder="เช่น ส่งงานนำเสนอ Project A"
                            class="mt-1 block w-full px-4 py-3 border border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-semibold text-gray-700">รายละเอียดเพิ่มเติม (เลือกใส่หรือไม่ก็ได้)</label>
                        <textarea name="description" id="description" rows="4" placeholder="ระบุรายละเอียดงานหรือข้อกำหนดการส่ง..."
                            class="mt-1 block w-full px-4 py-3 border border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"></textarea>
                    </div>

                    <div>
                        <label for="due_date" class="block text-sm font-semibold text-gray-700">กำหนดเวลาสิ้นสุด (Deadline)</label>
                        <input type="datetime-local" name="due_date" id="due_date" required
                            class="mt-1 block w-full px-4 py-3 border border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                        <p class="mt-2 text-xs text-gray-500">* ระบบจะใช้เวลานี้ในการตัดสินว่าผู้ใช้ส่งงาน "ตรงเวลา" หรือ "ช้า"</p>
                    </div>

                    <div class="pt-4 border-t border-gray-100 flex items-center justify-end space-x-3">
                        <a href="admin_dashboard.php" class="text-gray-600 hover:text-gray-800 font-medium px-4 py-2">ยกเลิก</a>
                        <button type="submit" 
                            class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-8 rounded-md shadow-md transform transition active:scale-95">
                            บันทึกหัวข้องาน
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="mt-8 text-center text-gray-400 text-xs">
            &copy; 2024 ระบบจัดการการรับส่งไฟล์ - แผงควบคุมผู้ดูแล
        </div>
    </main>

</body>
</html>