<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireTeacher(); // Bảo mật: Chỉ Giảng viên mới vào được trang này

$message = '';
$maGiangVien = $_SESSION['user_id'] ?? 1;

// 1. Xử lý tạo khóa học mới
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? 'create') === 'create') {
    $tenKhoaHoc = trim($_POST['ten_khoa_hoc'] ?? '');
    $moTa = trim($_POST['mo_ta'] ?? '');

    if (!empty($tenKhoaHoc)) {
        try {
            $stmt = $conn->prepare("
                INSERT INTO KhoaHoc (TenKhoaHoc, MoTa, MaGiangVien, TrangThai)
                VALUES (:ten, :mota, :gv, N'HoatDong')
            ");
            $stmt->execute([
                'ten'  => $tenKhoaHoc,
                'mota' => $moTa,
                'gv'   => $maGiangVien
            ]);
            $message = '<div class="alert alert-success">Tạo khóa học thành công!</div>';
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">Lỗi CSDL: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    } else {
        $message = '<div class="alert alert-danger">Vui lòng nhập tên khóa học!</div>';
    }
}

// 2. Xử lý gỡ khóa học
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $maKhoaHoc = (int)($_POST['course_id'] ?? 0);

    if ($maKhoaHoc > 0) {
        try {
            $conn->beginTransaction();

            // Gỡ các bảng phụ thuộc vào MaKhoaHoc để tránh lỗi khóa ngoại
            $stmt = $conn->prepare("DELETE FROM DangKyKhoaHoc WHERE MaKhoaHoc = :cid");
            $stmt->execute(['cid' => $maKhoaHoc]);

            $stmt = $conn->prepare("DELETE FROM ThaoLuan WHERE MaKhoaHoc = :cid");
            $stmt->execute(['cid' => $maKhoaHoc]);

            $stmt = $conn->prepare("DELETE FROM ChungChi WHERE MaKhoaHoc = :cid");
            $stmt->execute(['cid' => $maKhoaHoc]);

            $stmt = $conn->prepare("
                DELETE ctl FROM CauTraLoi ctl
                INNER JOIN KetQuaThi kq ON ctl.MaKetQua = kq.MaKetQua
                INNER JOIN BaiThi bt ON kq.MaBaiThi = bt.MaBaiThi
                WHERE bt.MaKhoaHoc = :cid
            ");
            $stmt->execute(['cid' => $maKhoaHoc]);

            $stmt = $conn->prepare("
                DELETE vp FROM LichSuViPham vp
                INNER JOIN KetQuaThi kq ON vp.MaKetQua = kq.MaKetQua
                INNER JOIN BaiThi bt ON kq.MaBaiThi = bt.MaBaiThi
                WHERE bt.MaKhoaHoc = :cid
            ");
            $stmt->execute(['cid' => $maKhoaHoc]);

            $stmt = $conn->prepare("
                DELETE kq FROM KetQuaThi kq
                INNER JOIN BaiThi bt ON kq.MaBaiThi = bt.MaBaiThi
                WHERE bt.MaKhoaHoc = :cid
            ");
            $stmt->execute(['cid' => $maKhoaHoc]);

            $stmt = $conn->prepare("DELETE FROM BaiThi WHERE MaKhoaHoc = :cid");
            $stmt->execute(['cid' => $maKhoaHoc]);

            $stmt = $conn->prepare("
                DELETE ctl FROM CauTraLoi ctl
                INNER JOIN NganHangCauHoi ch ON ctl.MaCauHoi = ch.MaCauHoi
                WHERE ch.MaKhoaHoc = :cid
            ");
            $stmt->execute(['cid' => $maKhoaHoc]);

            $stmt = $conn->prepare("DELETE FROM NganHangCauHoi WHERE MaKhoaHoc = :cid");
            $stmt->execute(['cid' => $maKhoaHoc]);

            $stmt = $conn->prepare("DELETE FROM KhoaHoc WHERE MaKhoaHoc = :cid");
            $stmt->execute(['cid' => $maKhoaHoc]);

            $conn->commit();
            $message = '<div class="alert alert-success">Đã gỡ khóa học #' . $maKhoaHoc . ' thành công!</div>';
        } catch (PDOException $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $message = '<div class="alert alert-danger">Không thể gỡ khóa học: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}

// 3. Lấy danh sách khóa học
$stmtList = $conn->query("
    SELECT MaKhoaHoc, TenKhoaHoc, MoTa, TrangThai, NgayTao
    FROM KhoaHoc
    ORDER BY MaKhoaHoc DESC
");
$danhSachKhoaHoc = $stmtList->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include '../../includes/header.php'; ?>

<div class="container my-5" style="max-width: 900px;">
    <div class="card p-4 shadow-sm bg-white mb-4">
        <h3 class="fw-bold text-primary mb-3">TẠO KHÓA HỌC MỚI</h3>
        <?php echo $message; ?>

        <form action="manage-courses.php" method="POST">
            <input type="hidden" name="action" value="create">
            <div class="mb-3">
                <label class="form-label fw-bold">Tên khóa học:</label>
                <input type="text" name="ten_khoa_hoc" class="form-control" required placeholder="Ví dụ: Lập trình Web PHP & MySQL">
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Mô tả khóa học:</label>
                <textarea name="mo_ta" class="form-control" rows="3" placeholder="Mô tả ngắn gọn nội dung khóa học..."></textarea>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-4">
                <a href="dashboard.php" class="btn btn-outline-secondary">Quay lại Dashboard</a>
                <button type="submit" class="btn btn-primary px-4">Lưu khóa học</button>
            </div>
        </form>
    </div>

    <div class="card p-4 shadow-sm bg-white">
        <h4 class="fw-bold text-dark mb-3">DANH SÁCH KHÓA HỌC</h4>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 70px;">ID</th>
                        <th>Tên khóa học</th>
                        <th>Mô tả</th>
                        <th style="width: 120px;" class="text-center">Trạng thái</th>
                        <th style="width: 100px;" class="text-center">Gỡ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($danhSachKhoaHoc)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Chưa có khóa học nào.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($danhSachKhoaHoc as $kh): ?>
                            <tr>
                                <td>#<?php echo (int)$kh['MaKhoaHoc']; ?></td>
                                <td class="fw-semibold"><?php echo htmlspecialchars((string)$kh['TenKhoaHoc']); ?></td>
                                <td><?php echo htmlspecialchars((string)($kh['MoTa'] ?? '')); ?></td>
                                <td class="text-center">
                                    <span class="badge bg-success"><?php echo htmlspecialchars((string)$kh['TrangThai']); ?></span>
                                </td>
                                <td class="text-center">
                                    <form action="manage-courses.php" method="POST" onsubmit="return confirm('Chắc chắn muốn gỡ khóa học #<?php echo (int)$kh['MaKhoaHoc']; ?> không?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="course_id" value="<?php echo (int)$kh['MaKhoaHoc']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Gỡ</button>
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

<?php include '../../includes/footer.php'; ?>