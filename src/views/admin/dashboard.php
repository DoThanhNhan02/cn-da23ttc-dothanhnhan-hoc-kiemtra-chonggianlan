<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Admin') {
    header('Location: ../auth/login.php');
    exit();
}

$stats = [
    'total_users' => 0,
    'total_students' => 0,
    'total_lecturers' => 0,
    'total_courses' => 0,
    'total_exams' => 0,
    'total_certificates' => 0,
];

$loadError = '';

try {
    $stats['total_users'] = (int)$conn->query("SELECT COUNT(*) FROM dbo.NguoiDung")->fetchColumn();
    $stats['total_students'] = (int)$conn->query("SELECT COUNT(*) FROM dbo.NguoiDung WHERE VaiTro = N'HocVien'")->fetchColumn();
    $stats['total_lecturers'] = (int)$conn->query("SELECT COUNT(*) FROM dbo.NguoiDung WHERE VaiTro = N'GiangVien'")->fetchColumn();
    $stats['total_courses'] = (int)$conn->query("SELECT COUNT(*) FROM dbo.KhoaHoc")->fetchColumn();
    $stats['total_exams'] = (int)$conn->query("SELECT COUNT(*) FROM dbo.KetQuaThi")->fetchColumn();
    $stats['total_certificates'] = (int)$conn->query("SELECT COUNT(*) FROM dbo.ChungChi")->fetchColumn();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $loadError = '<div class="alert alert-warning">Một số số liệu thống kê chưa tải được từ CSDL, nhưng chức năng điều hướng vẫn hoạt động bình thường.</div>';
}

$adminName = htmlspecialchars((string)($_SESSION['user_name'] ?? 'Quản Trị Hệ Thống'), ENT_QUOTES, 'UTF-8');
$adminEmail = htmlspecialchars((string)($_SESSION['user_email'] ?? 'admin@tvu.edu.vn'), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin - Hệ thống học & kiểm tra</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light py-4">
<div class="container">
    <div class="card shadow-sm border-0 p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h3 class="fw-bold text-primary mb-1">DASHBOARD QUẢN TRỊ VIÊN</h3>
                <div class="text-muted small">Xin chào <strong><?= $adminName ?></strong> (<?= $adminEmail ?>)</div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="manage-users.php" class="btn btn-primary fw-semibold">
                    Kiểm tra tài khoản & mật khẩu
                </a>
                <a href="../auth/logout.php" class="btn btn-outline-danger">Đăng xuất</a>
            </div>
        </div>
    </div>

    <?= $loadError ?>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 p-3 h-100">
                <div class="text-muted small">Tổng tài khoản hệ thống</div>
                <div class="fs-2 fw-bold text-dark"><?= $stats['total_users'] ?></div>
                <div class="small text-muted">Học viên: <?= $stats['total_students'] ?> | Giảng viên: <?= $stats['total_lecturers'] ?></div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0 p-3 h-100">
                <div class="text-muted small">Tổng số khóa học</div>
                <div class="fs-2 fw-bold text-success"><?= $stats['total_courses'] ?></div>
                <div class="small text-muted">Dữ liệu từ bảng KhoaHoc</div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0 p-3 h-100">
                <div class="text-muted small">Lượt thi & Chứng chỉ</div>
                <div class="fs-2 fw-bold text-primary"><?= $stats['total_exams'] ?> <span class="fs-6 fw-normal text-muted">lượt thi</span></div>
                <div class="small text-muted">Đã cấp: <?= $stats['total_certificates'] ?> chứng chỉ</div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 p-4">
        <h5 class="fw-bold mb-3">Tác vụ nhanh</h5>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <a href="check-courses.php" class="btn btn-success">
                Mở trang Kiểm tra Khóa học
            </a>
            <span class="text-muted small">Xem danh sách khóa học.</span>
        </div>
    </div>
</div>
</body>
</html>