<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Admin') {
    header('Location: ../auth/login.php');
    exit();
}

$errorMsg = '';
$successMsg = '';
$courses = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_course_id'])) {
    $deleteCourseId = (int) $_POST['delete_course_id'];

    if ($deleteCourseId <= 0) {
        $errorMsg = '<div class="alert alert-danger">ID khóa học không hợp lệ!</div>';
    } else {
        try {
            $conn->beginTransaction();

            // 1. Xóa KetQuaThi và CauHoi gắn với các BaiThi của khóa học (nếu có bảng BaiThi)
            $checkBaiThi = $conn->prepare("SELECT OBJECT_ID('dbo.BaiThi', 'U')");
            $checkBaiThi->execute();
            if ($checkBaiThi->fetchColumn() !== null) {
                $checkKetQua = $conn->prepare("SELECT OBJECT_ID('dbo.KetQuaThi', 'U')");
                $checkKetQua->execute();
                if ($checkKetQua->fetchColumn() !== null) {
                    $delKetQua = $conn->prepare("
                        DELETE FROM dbo.KetQuaThi
                        WHERE MaBaiThi IN (SELECT MaBaiThi FROM dbo.BaiThi WHERE MaKhoaHoc = :id)
                    ");
                    $delKetQua->execute([':id' => $deleteCourseId]);
                }

                $checkCauHoi = $conn->prepare("SELECT OBJECT_ID('dbo.CauHoi', 'U')");
                $checkCauHoi->execute();
                if ($checkCauHoi->fetchColumn() !== null) {
                    $delCauHoi = $conn->prepare("
                        DELETE FROM dbo.CauHoi
                        WHERE MaBaiThi IN (SELECT MaBaiThi FROM dbo.BaiThi WHERE MaKhoaHoc = :id)
                    ");
                    $delCauHoi->execute([':id' => $deleteCourseId]);
                }

                $delBaiThi = $conn->prepare("DELETE FROM dbo.BaiThi WHERE MaKhoaHoc = :id");
                $delBaiThi->execute([':id' => $deleteCourseId]);
            }

            // 2. Xóa các dữ liệu phụ thuộc trực tiếp theo MaKhoaHoc
            $childTables = [
                'dbo.ThaoLuan',
                'dbo.DangKyKhoaHoc',
                'dbo.VideoBaiGiang',
                'dbo.BaiGiang',
            ];

            foreach ($childTables as $table) {
                if (preg_match('/^dbo\.[A-Za-z0-9_]+$/', $table)) {
                    $checkObj = $conn->prepare("SELECT OBJECT_ID(?, 'U')");
                    $checkObj->execute([$table]);
                    if ($checkObj->fetchColumn() !== null) {
                        $delChild = $conn->prepare("DELETE FROM $table WHERE MaKhoaHoc = :id");
                        $delChild->execute([':id' => $deleteCourseId]);
                    }
                }
            }

            // 3. Xóa khóa học chính
            $delCourse = $conn->prepare("DELETE FROM dbo.KhoaHoc WHERE MaKhoaHoc = :id");
            $delCourse->execute([':id' => $deleteCourseId]);

            if ($delCourse->rowCount() > 0) {
                $conn->commit();
                header('Location: ' . $_SERVER['PHP_SELF'] . '?deleted=1');
                exit();
            } else {
                $conn->rollBack();
                $errorMsg = '<div class="alert alert-warning">Khóa học không tồn tại hoặc đã bị xóa trước đó.</div>';
            }
        } catch (PDOException $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            error_log($e->getMessage());
            $errorMsg = '<div class="alert alert-danger">Không thể xóa khóa học do còn dữ liệu liên kết: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</div>';
        }
    }
}

if (isset($_GET['deleted']) && $_GET['deleted'] === '1') {
    $successMsg = '<div class="alert alert-success">Đã xóa khóa học thành công khỏi hệ thống .</div>';
}

try {
    $sql = "
        SELECT
            kh.*,
            nd.HoTen AS TenGiangVien,
            nd.Email AS EmailGiangVien,
            (
                SELECT COUNT(*)
                FROM dbo.DangKyKhoaHoc dk
                WHERE dk.MaKhoaHoc = kh.MaKhoaHoc
            ) AS SoHocVien
        FROM dbo.KhoaHoc kh
        LEFT JOIN dbo.NguoiDung nd ON nd.MaNguoiDung = kh.MaGiangVien
        ORDER BY kh.MaKhoaHoc DESC
    ";
    $stmt = $conn->query($sql);
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $errorMsg = '<div class="alert alert-danger">Không tải được danh sách khóa học từ CSDL!</div>';
}

$adminName = htmlspecialchars((string)($_SESSION['user_name'] ?? 'Quản Trị Hệ Thống'), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Kiểm tra khóa học - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light py-4">
<div class="container">
    <div class="card shadow-sm border-0 p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h3 class="fw-bold text-success mb-1">KIỂM TRA KHÓA HỌC (ADMIN)</h3>
                <div class="text-muted small">Tổng cộng: <strong><?= count($courses) ?></strong> khóa học | Quản trị viên: <strong><?= $adminName ?></strong></div>
            </div>
            <div class="d-flex gap-2">
                <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">Về Dashboard</a>
                <a href="manage-users.php" class="btn btn-outline-primary btn-sm">Kiểm tra TK & MK</a>
                <a href="../auth/logout.php" class="btn btn-outline-danger btn-sm">Đăng xuất</a>
            </div>
        </div>

        <?= $successMsg ?>
        <?= $errorMsg ?>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 80px;">ID</th>
                        <th>Tên khóa học</th>
                        <th>Giảng viên</th>
                        <th style="width: 150px;" class="text-center">Học viên đăng ký</th>
                        <th style="width: 110px;" class="text-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($courses)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Chưa có khóa học nào trong hệ thống.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($courses as $c): ?>
                            <?php
                                $courseId = (int)($c['MaKhoaHoc'] ?? 0);
                                $courseName = (string)($c['TenKhoaHoc'] ?? $c['TieuDe'] ?? ('Khóa học #' . $courseId));
                                $teacherName = (string)($c['TenGiangVien'] ?? 'Chưa gán giảng viên');
                                $teacherEmail = (string)($c['EmailGiangVien'] ?? '');
                                $studentCount = (int)($c['SoHocVien'] ?? 0);
                            ?>
                            <tr>
                                <td>#<?= $courseId ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($courseName, ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <div><?= htmlspecialchars($teacherName, ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php if ($teacherEmail !== ''): ?>
                                        <div class="small text-muted"><?= htmlspecialchars($teacherEmail, ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-info text-dark"><?= $studentCount ?> học viên</span>
                                </td>
                                <td class="text-center">
                                    <form method="POST" action="" onsubmit="return confirm('Xóa khóa học #<?= $courseId ?>? Toàn bộ bài thi, kết quả thi, video, đăng ký và thảo luận của khóa này sẽ bị xóa.');" class="d-inline">
                                        <input type="hidden" name="delete_course_id" value="<?= $courseId ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>