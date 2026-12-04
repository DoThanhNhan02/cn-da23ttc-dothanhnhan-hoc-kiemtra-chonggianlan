<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'GiangVien') {
    http_response_code(403);
    exit('Ban khong co quyen xuat chung chi.');
}

$courseId = (int)($_GET['course_id'] ?? 0);
$courseTitle = 'Khoa hoc';

if ($courseId > 0 && isset($conn)) {
    try {
        $stmt = $conn->prepare("SELECT TenKhoaHoc FROM dbo.KhoaHoc WHERE MaKhoaHoc = :id");
        $stmt->execute([':id' => $courseId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && !empty($row['TenKhoaHoc'])) {
            $courseTitle = $row['TenKhoaHoc'];
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
    }
}

$teacherName = (string)($_SESSION['user_name'] ?? 'Giang Vien');
$safeCourseSlug = preg_replace('/[^A-Za-z0-9_-]+/', '_', $courseTitle);
$filename = 'ChungChi_' . ($safeCourseSlug ?: 'KhoaHoc') . '.txt';

// Tạm xuất file báo cáo/chứng chỉ gọn nhẹ để tải về không bị lỗi cấu trúc PDF giả
header('Content-Type: text/plain; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

echo "CHUNG CHI HOAN THANH KHOA HOC\n";
echo "===========================\n";
echo "Khoa hoc: " . $courseTitle . " (ID: " . $courseId . ")\n";
echo "Giang vien xuat: " . $teacherName . "\n";
echo "Ngay xuat: " . date('d/m/Y H:i') . "\n";
exit();