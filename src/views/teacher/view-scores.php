<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireTeacher(); // Chỉ Giảng viên mới được vào

$error = '';
$selectedCourseId = (int)($_GET['course_id'] ?? 0);

// 1. Lấy danh sách khóa học để lọc bảng điểm
try {
    $stmtCourses = $conn->query("SELECT MaKhoaHoc, TenKhoaHoc FROM dbo.KhoaHoc ORDER BY MaKhoaHoc DESC");
    $danhSachKhoaHoc = $stmtCourses->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = '<div class="alert alert-danger">Lỗi tải danh sách khóa học: ' . htmlspecialchars($e->getMessage()) . '</div>';
    $danhSachKhoaHoc = [];
}

// 2. Truy vấn bảng điểm học sinh (nối KetQuaThi -> BaiThi -> KhoaHoc & NguoiDung)
$sqlScores = "
    SELECT
        kq.MaKetQua,
        kq.DiemSo,
        kq.SoLanViPham,
        kq.TrangThai,
        kq.ThoiGianNop,
        bt.TieuDe AS TenBaiThi,
        kh.MaKhoaHoc,
        kh.TenKhoaHoc,
        nd.MaNguoiDung,
        nd.HoTen,
        nd.Email
    FROM dbo.KetQuaThi kq
    LEFT JOIN dbo.BaiThi bt ON kq.MaBaiThi = bt.MaBaiThi
    LEFT JOIN dbo.KhoaHoc kh ON bt.MaKhoaHoc = kh.MaKhoaHoc
    LEFT JOIN dbo.NguoiDung nd ON kq.MaHocVien = nd.MaNguoiDung
";
$params = [];

if ($selectedCourseId > 0) {
    $sqlScores .= " WHERE kh.MaKhoaHoc = :cid";
    $params['cid'] = $selectedCourseId;
}

$sqlScores .= " ORDER BY kq.ThoiGianNop DESC, kq.MaKetQua DESC";

try {
    $stmtScores = $conn->prepare($sqlScores);
    $stmtScores->execute($params);
    $bangDiem = $stmtScores->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error .= '<div class="alert alert-danger">Lỗi truy vấn bảng điểm: ' . htmlspecialchars($e->getMessage()) . '</div>';
    $bangDiem = [];
}
?>

<?php include '../../includes/header.php'; ?>

<div class="container my-5" style="max-width: 1050px;">
    <div class="card p-4 shadow-sm bg-white">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h3 class="fw-bold text-primary mb-0">KIỂM TRA ĐIỂM HỌC SINH</h3>
            <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">Quay lại Dashboard</a>
        </div>

        <?php echo $error; ?>

        <!-- Bộ lọc theo khóa học -->
        <form method="GET" action="" class="row g-2 align-items-center mb-4">
            <div class="col-md-6">
                <select name="course_id" class="form-select" onchange="this.form.submit()">
                    <option value="0">-- Tất cả khóa học --</option>
                    <?php foreach ($danhSachKhoaHoc as $kh): ?>
                        <?php $cid = (int)$kh['MaKhoaHoc']; ?>
                        <option value="<?php echo $cid; ?>" <?php echo ($selectedCourseId === $cid) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars((string)$kh['TenKhoaHoc']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6 text-md-end text-muted small">
                Tổng số lượt nộp bài: <strong><?php echo count($bangDiem); ?></strong>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 65px;">#</th>
                        <th>Học viên</th>
                        <th>Khóa học</th>
                        <th>Bài thi</th>
                        <th style="width: 110px;" class="text-center">Điểm số</th>
                        <th style="width: 120px;" class="text-center">Vi phạm</th>
                        <th style="width: 165px;" class="text-center">Thời gian nộp</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($bangDiem)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Chưa có dữ liệu điểm thi nào.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($bangDiem as $index => $row): ?>
                            <?php
                                $diem = (float)($row['DiemSo'] ?? 0);
                                $viPham = (int)($row['SoLanViPham'] ?? 0);
                                $tenHocVien = $row['HoTen'] ?? ('Học viên #' . ($row['MaNguoiDung'] ?? ''));
                                $thoiGian = !empty($row['ThoiGianNop']) ? date('d/m/Y H:i', strtotime((string)$row['ThoiGianNop'])) : '—';
                            ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <div class="fw-semibold"><?php echo htmlspecialchars((string)$tenHocVien); ?></div>
                                    <?php if (!empty($row['Email'])): ?>
                                        <div class="small text-muted"><?php echo htmlspecialchars((string)$row['Email']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars((string)($row['TenKhoaHoc'] ?? 'Chưa rõ')); ?></td>
                                <td><?php echo htmlspecialchars((string)($row['TenBaiThi'] ?? 'Bài kiểm tra trắc nghiệm')); ?></td>
                                <td class="text-center">
                                    <span class="badge bg-<?php echo ($diem >= 5) ? 'success' : 'danger'; ?> fs-6">
                                        <?php echo htmlspecialchars((string)$diem); ?> / 10
                                    </span>
                                </td>
                                <td class="text-center">
                                    <?php if ($viPham > 0): ?>
                                        <span class="badge bg-warning text-dark"><?php echo $viPham; ?> lần</span>
                                    <?php else: ?>
                                        <span class="text-muted small">0 lần</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center small"><?php echo htmlspecialchars($thoiGian); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>