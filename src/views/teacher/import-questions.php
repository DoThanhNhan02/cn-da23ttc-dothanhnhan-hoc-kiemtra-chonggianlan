<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireTeacher(); // Chỉ Giảng viên mới được vào

$message = '';
$error = '';
$danhSachKhoaHoc = [];
$selectedCourseId = (int)($_GET['course_id'] ?? ($_POST['khoa_hoc_id'] ?? 0));

// Giá trị mặc định cho cấu hình bài thi (sẽ ghi đè theo khóa học nếu có)
$examTitleDefault = 'Bài kiểm tra trắc nghiệm';
$examQuestionsDefault = 10;
$examDurationDefault = 15;

// 1. Truy vấn lấy danh sách khóa học với cơ chế bắt lỗi để kiểm tra
try {
    $stmt = $conn->prepare("SELECT * FROM KhoaHoc");
    $stmt->execute();
    $danhSachKhoaHoc = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "<div class='alert alert-danger'>Lỗi truy vấn khóa học: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . "</div>";
}

// 2. Xử lý khi người dùng bấm nút nạp file CSV
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'import_csv' && isset($_FILES['excel_file'])) {
    $file = $_FILES['excel_file']['tmp_name'];
    $course_id = (int)($_POST['khoa_hoc_id'] ?? 0);
    $selectedCourseId = $course_id;

    // Lấy & giới hạn số câu hỏi + thời gian làm bài do giảng viên cài
    $soCauHoi = (int)($_POST['so_luong_cau_hoi'] ?? 10);
    $thoiGianPhut = (int)($_POST['thoi_gian_lam_bai'] ?? 15);
    if ($soCauHoi < 1 || $soCauHoi > 100) {
        $soCauHoi = 10;
    }
    if ($thoiGianPhut < 1 || $thoiGianPhut > 240) {
        $thoiGianPhut = 15;
    }

    if ($course_id <= 0) {
        $error = "<div class='alert alert-danger'>Vui lòng chọn khóa học hợp lệ!</div>";
    } elseif ($file && is_uploaded_file($file)) {
        if (($handle = fopen($file, "r")) !== FALSE) {
            $row = 0;
            $success_count = 0;

            try {
                $conn->beginTransaction();

                $stmt_insert = $conn->prepare("
                    INSERT INTO dbo.NganHangCauHoi
                        (MaKhoaHoc, NoiDung, LoaiCauHoi, DapAnA, DapAnB, DapAnC, DapAnD, DapAnDung, Diem)
                    VALUES (?, ?, 'TracNghiem', ?, ?, ?, ?, ?, 1)
                ");

                while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                    $row++;
                    if ($row == 1) continue; // Bỏ qua dòng tiêu đề

                    if (count($data) >= 6) {
                        $question_text = trim($data[0]);
                        $opt_a = trim($data[1]);
                        $opt_b = trim($data[2]);
                        $opt_c = trim($data[3]);
                        $opt_d = trim($data[4]);
                        $correct_ans = strtoupper(trim($data[5]));

                        if ($question_text === '') continue;

                        $stmt_insert->execute([
                            $course_id,
                            $question_text,
                            $opt_a,
                            $opt_b,
                            $opt_c,
                            $opt_d,
                            $correct_ans
                        ]);

                        $success_count++;
                    }
                }
                fclose($handle);

                // Cập nhật hoặc tạo bản ghi BaiThi cho khóa học theo số câu & thời gian giảng viên chọn
                $stmtExam = $conn->prepare("
                    SELECT TOP 1 MaBaiThi
                    FROM dbo.BaiThi
                    WHERE MaKhoaHoc = :course
                    ORDER BY MaBaiThi DESC
                ");
                $stmtExam->execute(['course' => $course_id]);
                $maBaiThi = (int)($stmtExam->fetchColumn() ?: 0);

                if ($maBaiThi > 0) {
                    $stmtUpdExam = $conn->prepare("
                        UPDATE dbo.BaiThi
                        SET ThoiGianLamBai = :time,
                            SoLuongCauHoi  = :qty
                        WHERE MaBaiThi = :id
                    ");
                    $stmtUpdExam->execute([
                        'time' => $thoiGianPhut,
                        'qty'  => $soCauHoi,
                        'id'   => $maBaiThi
                    ]);
                } else {
                    $stmtCourseName = $conn->prepare("SELECT TOP 1 TenKhoaHoc FROM dbo.KhoaHoc WHERE MaKhoaHoc = :id");
                    $stmtCourseName->execute(['id' => $course_id]);
                    $tenKhoaHoc = (string)($stmtCourseName->fetchColumn() ?: 'Bài kiểm tra trắc nghiệm');

                    $stmtInsExam = $conn->prepare("
                        INSERT INTO dbo.BaiThi (MaKhoaHoc, TieuDe, ThoiGianLamBai, SoLuongCauHoi)
                        VALUES (:course, :title, :time, :qty)
                    ");
                    $stmtInsExam->execute([
                        'course' => $course_id,
                        'title'  => $tenKhoaHoc,
                        'time'   => $thoiGianPhut,
                        'qty'    => $soCauHoi
                    ]);
                }

                $conn->commit();

                $stmtCountQ = $conn->prepare("SELECT COUNT(*) FROM dbo.NganHangCauHoi WHERE MaKhoaHoc = :course");
                $stmtCountQ->execute(['course' => $course_id]);
                $totalInBank = (int)($stmtCountQ->fetchColumn() ?: 0);

                $warningNote = '';
                if ($totalInBank > 0 && $soCauHoi > $totalInBank) {
                    $warningNote = " <span class='text-warning-emphasis fw-semibold'>(Lưu ý: khóa học hiện chỉ có <strong>{$totalInBank}</strong> câu, khi thi chỉ lấy tối đa {$totalInBank} câu.)</span>";
                }

                $message = "<div class='alert alert-success'>Đã nhập thành công <strong>$success_count</strong> câu hỏi và cập nhật đề thi: <strong>$soCauHoi câu / $thoiGianPhut phút</strong>$warningNote</div>";
            } catch (Exception $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                fclose($handle);
                $error = "<div class='alert alert-danger'>Lỗi lưu câu hỏi/đề thi vào CSDL: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . "</div>";
            }
        } else {
            $error = "<div class='alert alert-danger'>Không thể mở file được tải lên.</div>";
        }
    } else {
        $error = "<div class='alert alert-danger'>Vui lòng chọn một file hợp lệ!</div>";
    }
}

// 3. Xử lý khi người dùng thêm video bài giảng (link hoặc file .mp4)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'add_video') {
    $course_id = (int)($_POST['khoa_hoc_id'] ?? 0);
    $video_title = trim((string)($_POST['video_title'] ?? ''));
    $video_url = trim((string)($_POST['video_url'] ?? ''));
    $selectedCourseId = $course_id;
    $finalVideoPath = '';

    if ($course_id <= 0) {
        $error = "<div class='alert alert-danger'>Vui lòng chọn khóa học cần thêm video!</div>";
    } elseif ($video_title === '') {
        $error = "<div class='alert alert-danger'>Vui lòng nhập tiêu đề bài giảng video!</div>";
    } else {
        if (!empty($_FILES['video_file']['name']) && is_uploaded_file($_FILES['video_file']['tmp_name'])) {
            $ext = strtolower(pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION));
            if ($ext !== 'mp4') {
                $error = "<div class='alert alert-danger'>Chỉ hỗ trợ file video định dạng .mp4!</div>";
            } else {
                $uploadDir = __DIR__ . '/../../uploads/videos/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $newFileName = 'video_' . $course_id . '_' . time() . '_' . rand(100, 999) . '.mp4';
                $targetPath = $uploadDir . $newFileName;

                if (move_uploaded_file($_FILES['video_file']['tmp_name'], $targetPath)) {
                    $finalVideoPath = '/uploads/videos/' . $newFileName;
                } else {
                    $error = "<div class='alert alert-danger'>Không thể lưu file video lên thư mục uploads/videos/.</div>";
                }
            }
        } elseif ($video_url !== '') {
            $finalVideoPath = $video_url;
        } else {
            $error = "<div class='alert alert-danger'>Vui lòng nhập link video hoặc chọn file .mp4!</div>";
        }

        if ($error === '' && $finalVideoPath !== '') {
            try {
                $stmt_video = $conn->prepare("
                    INSERT INTO dbo.VideoBaiGiang (MaKhoaHoc, TieuDe, DuongDanVideo)
                    VALUES (?, ?, ?)
                ");
                $stmt_video->execute([$course_id, $video_title, $finalVideoPath]);
                $message = "<div class='alert alert-success'>Đã thêm video bài giảng: <strong>" . htmlspecialchars($video_title, ENT_QUOTES, 'UTF-8') . "</strong>!</div>";
            } catch (Exception $e) {
                $error = "<div class='alert alert-danger'>Lỗi lưu video vào CSDL (kiểm tra lại tên bảng/cột video): " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . "</div>";
            }
        }
    }
}

// Đọc cấu hình BaiThi hiện tại của khóa học đang chọn để hiển thị sẵn trên form
if ($selectedCourseId > 0) {
    try {
        $stmtCfg = $conn->prepare("
            SELECT TOP 1 TieuDe, SoLuongCauHoi, ThoiGianLamBai
            FROM dbo.BaiThi
            WHERE MaKhoaHoc = :course
            ORDER BY MaBaiThi DESC
        ");
        $stmtCfg->execute(['course' => $selectedCourseId]);
        $cfg = $stmtCfg->fetch(PDO::FETCH_ASSOC);
        if ($cfg) {
            $examTitleDefault = (string)($cfg['TieuDe'] ?? $examTitleDefault);
            $examQuestionsDefault = max(1, min(100, (int)($cfg['SoLuongCauHoi'] ?? 10)));
            $examDurationDefault = max(1, min(240, (int)($cfg['ThoiGianLamBai'] ?? 15)));
        }
    } catch (Exception $e) {
        // Bỏ qua lỗi đọc cấu hình mặc định nếu bảng chưa có dữ liệu
    }
}
?>

<?php include '../../includes/header.php'; ?>

<div class="container my-5" style="max-width: 750px;">
    <?php echo $message; ?>
    <?php echo $error; ?>

    <div class="card p-4 shadow-sm bg-white mb-4">
        <h3 class="fw-bold text-success mb-3">NẠP ĐỀ THI TỪ FILE CSV</h3>

        <form action="import-questions.php<?= $selectedCourseId > 0 ? '?course_id=' . $selectedCourseId : '' ?>" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="form_type" value="import_csv">

            <div class="mb-3">
                <label class="form-label fw-bold">Chọn Khóa Học Cần Nạp Câu Hỏi:</label>
                <select name="khoa_hoc_id" class="form-select" required>
                    <option value="">-- Chọn khóa học --</option>
                    <?php if (!empty($danhSachKhoaHoc)): ?>
                        <?php foreach ($danhSachKhoaHoc as $kh): ?>
                            <?php
                                $id = (int)($kh['KhoaHocID'] ?? $kh['id'] ?? $kh['MaKhoaHoc'] ?? 0);
                                $name = $kh['TenKhoaHoc'] ?? $kh['ten_khoa_hoc'] ?? $kh['Name'] ?? '';
                                $selected = ($id === $selectedCourseId) ? 'selected' : '';
                            ?>
                            <option value="<?php echo $id; ?>" <?php echo $selected; ?>><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="so_luong_cau_hoi" class="form-label fw-bold">Số Lượng Câu Hỏi Thi:</label>
                    <input type="number"
                           id="so_luong_cau_hoi"
                           name="so_luong_cau_hoi"
                           class="form-control"
                           min="1"
                           max="100"
                           value="<?php echo (int)($_POST['so_luong_cau_hoi'] ?? $examQuestionsDefault); ?>"
                           required>
                    <div class="form-text">Số câu bốc ngẫu nhiên khi học viên vào làm bài.</div>
                </div>
                <div class="col-md-6">
                    <label for="thoi_gian_lam_bai" class="form-label fw-bold">Thời Gian Làm Bài (phút):</label>
                    <input type="number"
                           id="thoi_gian_lam_bai"
                           name="thoi_gian_lam_bai"
                           class="form-control"
                           min="1"
                           max="240"
                           value="<?php echo (int)($_POST['thoi_gian_lam_bai'] ?? $examDurationDefault); ?>"
                           required>
                    <div class="form-text">Đồng hồ đếm ngược tự nộp khi hết giờ.</div>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Chọn File Ngân Hàng Câu Hỏi (.csv):</label>
                <input type="file" name="excel_file" class="form-control" accept=".csv" required>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-4">
                <a href="dashboard.php" class="btn btn-outline-secondary">Quay lại Dashboard</a>
                <button type="submit" class="btn btn-success px-4">Nạp dữ liệu vào CSDL</button>
            </div>
        </form>
    </div>

    <div class="card p-4 shadow-sm bg-white">
        <h3 class="fw-bold text-primary mb-3">THÊM VIDEO BÀI GIẢNG</h3>

        <form action="import-questions.php<?= $selectedCourseId > 0 ? '?course_id=' . $selectedCourseId : '' ?>" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="form_type" value="add_video">

            <div class="mb-3">
                <label class="form-label fw-bold">Chọn Khóa Học Cần Thêm Video:</label>
                <select name="khoa_hoc_id" class="form-select" required>
                    <option value="">-- Chọn khóa học --</option>
                    <?php if (!empty($danhSachKhoaHoc)): ?>
                        <?php foreach ($danhSachKhoaHoc as $kh): ?>
                            <?php
                                $id = (int)($kh['KhoaHocID'] ?? $kh['id'] ?? $kh['MaKhoaHoc'] ?? 0);
                                $name = $kh['TenKhoaHoc'] ?? $kh['ten_khoa_hoc'] ?? $kh['Name'] ?? '';
                                $selected = ($id === $selectedCourseId) ? 'selected' : '';
                            ?>
                            <option value="<?php echo $id; ?>" <?php echo $selected; ?>><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Tiêu Đề Video Bài Giảng:</label>
                <input type="text" name="video_title" class="form-control" placeholder="Ví dụ: Bài 1 - Tổng quan môn học" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Link Video (YouTube / URL):</label>
                <input type="url" name="video_url" class="form-control" placeholder="https://www.youtube.com/watch?v=...">
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Hoặc Tải File Video (.mp4):</label>
                <input type="file" name="video_file" class="form-control" accept="video/mp4">
                <div class="form-text">Nếu chọn cả link và file thì hệ thống ưu tiên file .mp4 tải lên.</div>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-4">
                <a href="dashboard.php" class="btn btn-outline-secondary">Quay lại Dashboard</a>
                <button type="submit" class="btn btn-primary px-4">Lưu Video Bài Giảng</button>
            </div>
        </form>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>