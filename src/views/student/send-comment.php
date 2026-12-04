<?php
// src/views/student/send-comment.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id = (int)($_POST['course_id'] ?? 0);
    $noi_dung  = trim((string)($_POST['noi_dung'] ?? ''));
    $user_id   = (int)($_SESSION['user_id'] ?? 0);

    if ($noi_dung !== '' && $course_id > 0 && $user_id > 0) {
        try {
            $stmt = $conn->prepare("
                INSERT INTO dbo.ThaoLuan (MaKhoaHoc, MaNguoiDung, NoiDung)
                VALUES (:cid, :uid, :content)
            ");
            $stmt->execute([
                ':cid'     => $course_id,
                ':uid'     => $user_id,
                ':content' => $noi_dung,
            ]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
        }
    }

    header('Location: course-detail.php?id=' . $course_id);
    exit();
}

header('Location: dashboard.php');
exit();