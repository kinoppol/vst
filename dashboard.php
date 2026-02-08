<?php
session_start();

// ตรวจสอบว่าล็อกอินหรือยัง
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

    $user_id = $_SESSION['user_id'];

    // หมายเหตุ: ส่วนการลบไฟล์ถูกถอดออกตามความต้องการที่ระบุว่า "ไม่ให้เปลี่ยนหรือลบไฟล์ได้"

    // ดึงรายการงานทั้งหมด และตรวจสอบว่า User เคยส่งงานนั้นๆ ไปหรือยัง
    $stmt = $conn->prepare("
        SELECT 
            a.*, 
            IF(NOW() <= a.due_date, 1, 0) as is_open,
            s.submission_id,
            s.submitted_at
        FROM assignments a
        LEFT JOIN submissions s ON a.assignment_id = s.assignment_id AND s.user_id = :uid
        WHERE a.is_active = 1 
        ORDER BY a.due_date ASC
    ");
    $stmt->execute([':uid' => $user_id]);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>หน้าแรก - ระบบรับส่งไฟล์</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Sarabun', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">

    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="flex-shrink-0 flex items-center">
                    <span class="text-xl font-bold text-indigo-600">FileSubmit</span>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700 text-sm font-medium">สวัสดี, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                    <a href="logout.php" class="text-sm text-red-600 hover:text-red-800 font-medium">ออกจากระบบ</a>
                </div>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto py-10 px-4 sm:px-6 lg:px-8">
        <header class="mb-8">
            <h2 class="text-3xl font-extrabold text-gray-900">รายการงานที่ได้รับมอบหมาย</h2>
            <p class="mt-2 text-sm text-gray-600">ตรวจสอบสถานะการส่งงานของคุณ</p>
        </header>

        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($assignments as $task): ?>
                <div class="bg-white overflow-hidden shadow rounded-lg border border-gray-200 flex flex-col">
                    <div class="p-5 flex-grow">
                        <div class="flex items-center justify-between mb-4">
                            <?php if ($task['submission_id']): ?>
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">ส่งงานแล้ว</span>
                            <?php elseif ($task['is_open']): ?>
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">กำลังเปิดรับ</span>
                            <?php else: ?>
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">ปิดรับแล้ว</span>
                            <?php endif; ?>
                            <span class="text-xs text-gray-500 italic">ID: #<?php echo $task['assignment_id']; ?></span>
                        </div>
                        
                        <h3 class="text-lg font-bold text-gray-900 mb-2"><?php echo htmlspecialchars($task['title']); ?></h3>
                        <p class="text-gray-600 text-sm mb-4"><?php echo nl2br(htmlspecialchars($task['description'])); ?></p>
                        
                        <div class="text-sm text-gray-500 mb-4 border-t pt-4">
                            <strong>กำหนดส่ง:</strong> 
                            <span class="<?php echo ($task['is_open'] ? 'text-indigo-600 font-medium' : 'text-red-600'); ?>">
                                <?php echo date('d/m/Y H:i', strtotime($task['due_date'])); ?>
                            </span>
                        </div>

                        <?php if ($task['submission_id']): ?>
                            <div class="bg-gray-50 p-3 rounded-md border border-gray-100 text-sm">
                                <p class="text-green-700 font-semibold mb-1">✓ บันทึกข้อมูลการส่งเรียบร้อยแล้ว</p>
                                <p class="text-xs text-gray-500">ส่งเมื่อ: <?php echo date('d/m/Y H:i', strtotime($task['submitted_at'])); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="bg-gray-50 px-5 py-4 border-t border-gray-200">
                        <?php if (!$task['submission_id'] && $task['is_open']): ?>
                            <button onclick="openSubmitModal(<?php echo $task['assignment_id']; ?>, '<?php echo htmlspecialchars($task['title']); ?>')" 
                                    class="w-full inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 transition">
                                ส่งงาน
                            </button>
                        <?php elseif ($task['submission_id']): ?>
                            <button disabled class="w-full inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-green-500 cursor-default">
                                ส่งเรียบร้อยแล้ว
                            </button>
                        <?php else: ?>
                            <button disabled class="w-full inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-gray-400 cursor-not-allowed">
                                ปิดรับการส่งแล้ว
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <!-- Modal สำหรับส่งงาน -->
    <div id="submitModal" class="hidden fixed z-10 inset-0 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeSubmitModal()"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <form action="process_submission.php" method="POST" enctype="multipart/form-data">
                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">ส่งงาน: <span id="displayTaskTitle" class="text-indigo-600"></span></h3>
                        <input type="hidden" name="assignment_id" id="inputAssignmentId">
                        
                        <div class="mt-6 space-y-4">
                            <div class="bg-blue-50 p-3 rounded-md text-xs text-blue-800 mb-4">
                                * เมื่อกดส่งแล้ว จะไม่สามารถแก้ไขหรือลบไฟล์ได้ในภายหลัง
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">ประเภทการส่ง</label>
                                <select name="item_type" id="item_type" onchange="toggleInputFields()" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md border">
                                    <option value="file">อัปโหลดไฟล์ (PDF, PPTX, JPG)</option>
                                    <option value="link">ลิงก์นำเสนอ Online (Canva, อื่นๆ)</option>
                                </select>
                            </div>

                            <div id="fileSection">
                                <label class="block text-sm font-medium text-gray-700">เลือกไฟล์</label>
                                <input type="file" name="file_upload" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 border p-1">
                            </div>

                            <div id="linkSection" class="hidden">
                                <label class="block text-sm font-medium text-gray-700">URL ลิงก์นำเสนอ</label>
                                <input type="url" name="link_url" placeholder="https://www.canva.com/design/..." class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm p-2 border">
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm transition text-center">ยืนยันการส่งงาน</button>
                        <button type="button" onclick="closeSubmitModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">ยกเลิก</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openSubmitModal(id, title) {
            document.getElementById('inputAssignmentId').value = id;
            document.getElementById('displayTaskTitle').innerText = title;
            document.getElementById('submitModal').classList.remove('hidden');
        }

        function closeSubmitModal() {
            document.getElementById('submitModal').classList.add('hidden');
        }

        function toggleInputFields() {
            const type = document.getElementById('item_type').value;
            const fileSec = document.getElementById('fileSection');
            const linkSec = document.getElementById('linkSection');

            if (type === 'file') {
                fileSec.classList.remove('hidden');
                linkSec.classList.add('hidden');
            } else {
                fileSec.classList.add('hidden');
                linkSec.classList.remove('hidden');
            }
        }
    </script>
</body>
</html>