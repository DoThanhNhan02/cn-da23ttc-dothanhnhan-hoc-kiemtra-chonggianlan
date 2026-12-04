<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireTeacher(); // Chỉ Giảng viên mới được vào

$message = '';
$error = '';
$danhSachKhoaHoc = [];
$selectedCourseId = (int)($_GET['course_id'] ?? ($_POST['khoa_hoc_id'] ?? 0));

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

    if ($course_id <= 0) {
        $error = "<div class='alert alert-danger'>Vui lòng chọn khóa học hợp lệ!</div>";
    } elseif ($file && is_uploaded_file($file)) {
        if (($handle = fopen($file, "r")) !== FALSE) {
            $row = 0;
            $success_count = 0;

            try {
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
                $message = "<div class='alert alert-success'>Đã nhập thành công $success_count câu hỏi vào hệ thống!</div>";
            } catch (Exception $e) {
                fclose($handle);
                $error = "<div class='alert alert-danger'>Lỗi lưu câu hỏi vào CSDL: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . "</div>";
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
        // Ưu tiên file video nếu có tải lên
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
                // Đổi tên bảng/cột dưới đây nếu CSDL của Đỗ Thành Nhân dùng tên khác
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