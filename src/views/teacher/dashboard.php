<?php
// src/views/dashboard.php
require_once '../../includes/auth.php';
require_once '../../config/database.php';
require_once '../../includes/header.php';

// Lấy danh sách khóa học từ SSMS
$stmt = $conn->query("SELECT * FROM KhoaHoc ORDER BY NgayTao DESC");
$courses = $stmt->fetchAll();
?>

<div class="row">
    <div class="col-md-12 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="mb-0">Danh sách khóa học</h2>
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'GiangVien'): ?>
            <div class="d-flex flex-wrap gap-2">
                <a href="view-scores.php" class="btn btn-outline-primary">Kiểm tra điểm sinh viên </a>
                <a href="manage-courses.php" class="btn btn-success">+ Quản lý & Tạo khóa học</a>
                 <a href="export-certificate.php" id="btnExportCert" class="btn btn-success">TẢI CHỨNG CHỈ PDF</a>
            </div>
        <?php endif; ?>
    </div>

    <?php foreach ($courses as $course): ?>
        <div class="col-md-4 mb-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title text-primary"><?= htmlspecialchars($course['TenKhoaHoc']) ?></h5>
                    <p class="card-text text-muted"><?= htmlspecialchars($course['MoTa']) ?></p>
                </div>
                <div class="card-footer bg-white border-top-0">
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'GiangVien'): ?>
                        <!-- Nếu là Giảng viên: Bấm vào để sang trang nạp câu hỏi / quản lý khóa học này -->
                         <a href="course-questions.php?course_id=<?= $course['MaKhoaHoc'] ?>" class="btn btn-outline-primary fw-bold">
                                Xem câu hỏi đã đăng
                            </a>
                            <br>  </br>
                        <a href="/views/teacher/import-questions.php?course_id=<?= $course['MaKhoaHoc'] ?>" class="btn btn-outline-success w-100 fw-bold">Quản lý / Nạp câu hỏi</a>
                    <?php else: ?>
                        <!-- Nếu là Học viên: Bấm vào để vào học -->
                        <a href="student/course-detail.php?id=<?= $course['MaKhoaHoc'] ?>" class="btn btn-outline-primary w-100">Vào học ngay</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>