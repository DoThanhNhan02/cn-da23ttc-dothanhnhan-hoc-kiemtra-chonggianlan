<?php
// src/views/dashboard.php

// LIÊN KẾT VỚI FILE BẢO MẬT VÀ KẾT NỐI CSDL
require_once '../../includes/auth.php';
require_once '../../config/database.php';

require_once '../../includes/header.php';

// Trích xuất danh sách khóa học từ SQL Server
$stmt = $conn->query("SELECT k.*, n.HoTen AS TenGiangVien FROM KhoaHoc k LEFT JOIN NguoiDung n ON k.MaGiangVien = n.MaNguoiDung ORDER BY NgayTao DESC");
$courses = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Danh sách Khóa học</h2>
    <?php if ($_SESSION['role'] === 'GiangVien'): ?>
        <!-- LIÊN KẾT ĐẾN TRANG QUẢN LÝ DÀNH CHO GIẢNG VIÊN -->
        <a href="teacher/manage-courses.php" class="btn btn-success fw-bold">+ Tạo khóa học mới</a>
    <?php endif; ?>
</div>

<div class="row">
    <?php if (count($courses) > 0): ?>
        <?php foreach ($courses as $c): ?>
            <div class="col-md-4 mb-4">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body">
                        <h5 class="card-title text-primary fw-bold"><?= htmlspecialchars($c['TenKhoaHoc']) ?></h5>
                        <p class="text-muted mb-2"><small>GV: <?= htmlspecialchars($c['TenGiangVien']) ?></small></p>
                        <p class="card-text"><?= htmlspecialchars($c['MoTa']) ?></p>
                    </div>
                    <div class="card-footer bg-white border-0 pb-3">
                        <!-- LIÊN KẾT ĐẾN TRANG CHI TIẾT BÀI GIẢNG -->
                        <a href="course-detail.php?id=<?= $c['MaKhoaHoc'] ?>" class="btn btn-outline-primary w-100 fw-bold">Vào học ngay</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12"><div class="alert alert-info">Hiện chưa có khóa học nào được mở.</div></div>
    <?php endif; ?>
</div>

<?php
// LIÊN KẾT FOOTER CHUNG
require_once '../../includes/footer.php';
?>