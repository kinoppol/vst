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

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. ดึงรายการงานทั้งหมดเพื่อแสดงในส่วนจัดการ
    $stmt_tasks = $conn->query("SELECT * FROM assignments ORDER BY created_at DESC");
    $assignments = $stmt_tasks->fetchAll(PDO::FETCH_ASSOC);

    // 2. ดึงรายการส่งงานทั้งหมด พร้อมข้อมูล User และ Item
    $query_subs = "
        SELECT 
            s.submission_id, 
            s.submitted_at, 
            s.status as sub_status,
            u.full_name, 
            a.title as task_title,
            si.item_type, 
            si.file_path, 
            si.link_url, 
            si.original_name
        FROM submissions s
        JOIN users u ON s.user_id = u.user_id
        JOIN assignments a ON s.assignment_id = a.assignment_id
        LEFT JOIN submission_items si ON s.submission_id = si.submission_id
        ORDER BY s.submitted_at DESC
    ";
    $stmt_subs = $conn->query($query_subs);
    $submissions = $stmt_subs->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - ระบบจัดการการส่งงาน</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Sarabun', sans-serif; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">

    <nav class="bg-indigo-700 shadow-lg text-white">
        <div class="max-w-7xl mx-auto px-4 py-4 flex justify-between items-center">
            <h1 class="text-xl font-bold">แผงควบคุมผู้ดูแลระบบ (Admin)</h1>
            <div class="flex items-center space-x-4">
                <span>แอดมิน: <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                <a href="logout.php" class="bg-red-500 hover:bg-red-600 px-3 py-1 rounded text-sm transition">ออกจากระบบ</a>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto py-10 px-4 space-y-12">
        
        <!-- ส่วนที่ 1: การจัดการงานและกำหนดเวลา -->
        <section class="bg-white shadow rounded-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gray-50 flex justify-between items-center">
                <h2 class="text-lg font-bold text-gray-800">จัดการหัวข้องานและเดดไลน์</h2>
                <a href="create_assignment.php" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded text-sm font-medium">+ สร้างหัวข้องานใหม่</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">หัวข้องาน</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">กำหนดส่ง (Deadline)</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">การจัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($assignments as $a): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($a['title']); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo date('d/m/Y H:i', strtotime($a['due_date'])); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if (strtotime($a['due_date']) > time()): ?>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">เปิดรับ</span>
                                <?php else: ?>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">ปิดรับแล้ว</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                <button class="text-indigo-600 hover:text-indigo-900">แก้ไขเวลา</button>
                                <button class="text-red-600 hover:text-red-900">ปิดงาน</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ส่วนที่ 2: ตรวจสอบการส่งงานของผู้ใช้ -->
        <section class="bg-white shadow rounded-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                <h2 class="text-lg font-bold text-gray-800">รายการไฟล์และลิงก์ที่ส่งเข้ามา</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ผู้ส่ง</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">หัวข้องาน</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">เวลาที่ส่ง</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะส่ง</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สิ่งที่ส่ง</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">จัดการไฟล์</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($submissions as $s): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($s['full_name']); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                <?php echo htmlspecialchars($s['task_title']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo date('d/m/Y H:i', strtotime($s['submitted_at'])); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($s['sub_status'] === 'on_time'): ?>
                                    <span class="text-green-600 text-xs font-bold uppercase">ตรงเวลา</span>
                                <?php else: ?>
                                    <span class="text-red-600 text-xs font-bold uppercase">ส่งช้า</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <?php if ($s['item_type'] === 'file'): ?>
                                    <span class="text-blue-600 flex items-center">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                                        ไฟล์: <?php echo htmlspecialchars($s['original_name']); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-pink-600 flex items-center">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.828a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg>
                                        ลิงก์ Canva/Online
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <?php if ($s['item_type'] === 'file'): ?>
                                    <a href="<?php echo $s['file_path']; ?>" target="_blank" class="bg-indigo-100 text-indigo-700 px-3 py-1 rounded hover:bg-indigo-200 transition">เปิดดูไฟล์</a>
                                <?php else: ?>
                                    <a href="<?php echo $s['link_url']; ?>" target="_blank" class="bg-pink-100 text-pink-700 px-3 py-1 rounded hover:bg-pink-200 transition">เปิดลิงก์</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($submissions)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-gray-500 italic">ยังไม่มีการส่งงานในขณะนี้</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    </main>

</body>
</html>