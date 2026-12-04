<?php
// src/views/teacher/course-questions.php
require_once '../../includes/auth.php';
require_once '../../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$courseId = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 1;
if ($courseId <= 0) {
    $courseId = 1;
}

// Lấy thông tin khóa học
$stmtCourse = $conn->prepare("SELECT * FROM KhoaHoc WHERE MaKhoaHoc = :course_id");
$stmtCourse->execute(['course_id' => $courseId]);
$course = $stmtCourse->fetch(PDO::FETCH_ASSOC);

function cleanQuestionText($text) {
    return preg_replace('/^Câu\s*\d+\s*[:.-]?\s*/iu', '', trim((string)$text));
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $postCourseId = isset($_POST['course_id']) ? (int)$_POST['course_id'] : $courseId;

    // 1. Gỡ toàn bộ câu hỏi hiện tại của khóa học
    if ($action === 'remove_questions') {
        $stmtDel = $conn->prepare("DELETE FROM dbo.NganHangCauHoi WHERE MaKhoaHoc = :course_id");
        $stmtDel->execute(['course_id' => $postCourseId]);
        $message = "Đã gỡ câu hỏi hiện tại của khóa học ID {$postCourseId}.";
    }

    // 2. Gỡ câu hỏi cũ và nạp file mới (.csv hoặc .json)
    if ($action === 'replace_questions' && isset($_FILES['question_file']) && $_FILES['question_file']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['question_file']['name'], PATHINFO_EXTENSION));
        $tmpPath = $_FILES['question_file']['tmp_name'];
        $items = [];

        if ($ext === 'json') {
            $data = json_decode(file_get_contents($tmpPath), true);
            if (is_array($data)) {
                foreach ($data as $row) {
                    $items[] = [
                        'NoiDung'   => trim((string)($row['NoiDung'] ?? '')),
                        'DapAnA'    => trim((string)($row['DapAnA'] ?? '')),
                        'DapAnB'    => trim((string)($row['DapAnB'] ?? '')),
                        'DapAnC'    => trim((string)($row['DapAnC'] ?? '')),
                        'DapAnD'    => trim((string)($row['DapAnD'] ?? '')),
                        'DapAnDung' => strtoupper(trim((string)($row['DapAnDung'] ?? ''))),
                    ];
                }
            }
        } elseif ($ext === 'csv') {
            $handle = fopen($tmpPath, 'r');
            if ($handle !== false) {
                $header = fgetcsv($handle);
                while (($line = fgetcsv($handle)) !== false) {
                    if (empty(array_filter($line))) {
                        continue;
                    }
                    $items[] = [
                        'NoiDung'   => trim((string)($line[0] ?? '')),
                        'DapAnA'    => trim((string)($line[1] ?? '')),
                        'DapAnB'    => trim((string)($line[2] ?? '')),
                        'DapAnC'    => trim((string)($line[3] ?? '')),
                        'DapAnD'    => trim((string)($line[4] ?? '')),
                        'DapAnDung' => strtoupper(trim((string)($line[5] ?? ''))),
                    ];
                }
                fclose($handle);
            }
        } else {
            $error = 'Chỉ hỗ trợ file .csv hoặc .json.';
        }

        if ($error === '' && !empty($items)) {
            $conn->beginTransaction();
            try {
                $stmtDel = $conn->prepare("DELETE FROM dbo.NganHangCauHoi WHERE MaKhoaHoc = :course_id");
                $stmtDel->execute(['course_id' => $postCourseId]);

                $stmtIns = $conn->prepare("
                    INSERT INTO dbo.NganHangCauHoi
                        (MaKhoaHoc, NoiDung, DapAnA, DapAnB, DapAnC, DapAnD, DapAnDung)
                    VALUES
                        (:MaKhoaHoc, :NoiDung, :DapAnA, :DapAnB, :DapAnC, :DapAnD, :DapAnDung)
                ");

                foreach ($items as $item) {
                    if ($item['NoiDung'] === '') {
                        continue;
                    }
                    $stmtIns->execute([
                        'MaKhoaHoc' => $postCourseId,
                        'NoiDung'   => $item['NoiDung'],
                        'DapAnA'    => $item['DapAnA'],
                        'DapAnB'    => $item['DapAnB'],
                        'DapAnC'    => $item['DapAnC'],
                        'DapAnD'    => $item['DapAnD'],
                        'DapAnDung' => $item['DapAnDung'],
                    ]);
                }

                $conn->commit();
                $message = "Đã gỡ bộ câu hỏi cũ và đẩy " . count($items) . " câu hỏi từ file mới.";
            } catch (Throwable $e) {
                $conn->rollBack();
                $error = "Lỗi khi nạp dữ liệu: " . $e->getMessage();
            }
        } elseif ($error === '') {
            $error = 'Không đọc được dữ liệu câu hỏi từ file.';
        }
    }
}

require_once '../../includes/header.php';

// Truy vấn lại danh sách câu hỏi thuộc khóa học
$sql = "SELECT * FROM dbo.NganHangCauHoi WHERE MaKhoaHoc = :course_id ORDER BY MaCauHoi ASC";
$stmt = $conn->prepare($sql);
$stmt->execute(['course_id' => $courseId]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="mb-1">
                Danh sách câu hỏi đã đăng
                <?php if (!empty($course['TenKhoaHoc'])): ?>
                    — <span class="text-primary"><?= htmlspecialchars($course['TenKhoaHoc']) ?></span>
                <?php endif; ?>
            </h4>
            <small class="text-muted">
                Khóa học ID: <?= $courseId ?> | Tổng số: <strong><?= count($questions) ?></strong> câu
            </small>
        </div>
        <a href="/views/teacher/dashboard.php" class="btn btn-secondary btn-sm">Quay lại Dashboard</a>
    </div>

    <?php if ($message !== ''): ?>
        <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Gỡ file/câu hỏi hiện tại và Đẩy file mới -->
    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-lg-8">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="course_id" value="<?= $courseId ?>">
                        <input type="hidden" name="action" value="replace_questions">
                        <label class="form-label fw-semibold">Gỡ bộ cũ &amp; Đẩy file câu hỏi mới (.csv hoặc .json)</label>
                        <div class="input-group">
                            <input type="file" name="question_file" class="form-control" accept=".csv,.json" required>
                            <button type="submit" class="btn btn-primary"> Đẩy file mới</button>
                        </div>
                    </form>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <form method="POST" class="d-inline"
                          onsubmit="return confirm('Xác nhận gỡ toàn bộ câu hỏi hiện tại của khóa học này?');">
                        <input type="hidden" name="course_id" value="<?= $courseId ?>">
                        <input type="hidden" name="action" value="remove_questions">
                        <button type="submit" class="btn btn-outline-danger">Gỡ câu hỏi hiện tại</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php if (empty($questions)): ?>
        <div class="alert alert-warning">Khóa học này hiện chưa có câu hỏi nào.</div>
    <?php else: ?>
        <?php foreach ($questions as $index => $q): ?>
            <?php
                $noiDung   = cleanQuestionText($q['NoiDung'] ?? '');
                $dapAnA    = $q['DapAnA'] ?? '';
                $dapAnB    = $q['DapAnB'] ?? '';
                $dapAnC    = $q['DapAnC'] ?? '';
                $dapAnD    = $q['DapAnD'] ?? '';
                $dapAnDung = trim((string)($q['DapAnDung'] ?? ''));
            ?>
            <div class="card mb-3 shadow-sm">
                <div class="card-body">
                    <h6 class="card-title fw-bold">Câu <?= $index + 1 ?>: <?= htmlspecialchars($noiDung) ?></h6>
                    <ul class="list-group list-group-flush mt-2">
                        <li class="list-group-item <?= strtoupper($dapAnDung) === 'A' ? 'list-group-item-success fw-semibold' : '' ?>">
                            A. <?= htmlspecialchars($dapAnA) ?>
                        </li>
                        <li class="list-group-item <?= strtoupper($dapAnDung) === 'B' ? 'list-group-item-success fw-semibold' : '' ?>">
                            B. <?= htmlspecialchars($dapAnB) ?>
                        </li>
                        <li class="list-group-item <?= strtoupper($dapAnDung) === 'C' ? 'list-group-item-success fw-semibold' : '' ?>">
                            C. <?= htmlspecialchars($dapAnC) ?>
                        </li>
                        <li class="list-group-item <?= strtoupper($dapAnDung) === 'D' ? 'list-group-item-success fw-semibold' : '' ?>">
                            D. <?= htmlspecialchars($dapAnD) ?>
                        </li>
                    </ul>
                    <div class="mt-2 small text-success">
                        Đáp án đúng: <strong><?= htmlspecialchars($dapAnDung) ?></strong>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>