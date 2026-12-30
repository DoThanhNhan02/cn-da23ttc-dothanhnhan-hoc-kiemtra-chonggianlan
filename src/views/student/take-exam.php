<?php
session_start();
require_once '../../config/database.php';

$authFile = __DIR__ . '/../../includes/auth.php';
if (file_exists($authFile)) {
    require_once $authFile;
    if (function_exists('requireLogin')) {
        requireLogin();
    }
}

$khoaHocID = (int)($_GET['course_id'] ?? 1);
$baiThiID  = (int)($_GET['exam_id'] ?? 0);

// 1. Đọc cấu hình động từ dbo.BaiThi
$cfg = null;
try {
    if ($baiThiID > 0) {
        $stmtCfg = $conn->prepare("
            SELECT TOP 1 MaBaiThi, TieuDe, ThoiGianLamBai, SoLuongCauHoi
            FROM dbo.BaiThi
            WHERE MaBaiThi = :exam_id
        ");
        $stmtCfg->execute(['exam_id' => $baiThiID]);
    } else {
        $stmtCfg = $conn->prepare("
            SELECT TOP 1 MaBaiThi, TieuDe, ThoiGianLamBai, SoLuongCauHoi
            FROM dbo.BaiThi
            WHERE MaKhoaHoc = :course_id
            ORDER BY MaBaiThi DESC
        ");
        $stmtCfg->execute(['course_id' => $khoaHocID]);
    }
    $cfg = $stmtCfg->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $cfg = null;
}

$baiThiID     = (int)($cfg['MaBaiThi'] ?? 0);
$tieuDeBaiThi = (string)($cfg['TieuDe'] ?? 'BÀI THI TRẮC NGHIỆM ONLINE');
$thoiGianPhut = max(1, min(240, (int)($cfg['ThoiGianLamBai'] ?? 15)));
$soLuongCau   = max(1, min(100, (int)($cfg['SoLuongCauHoi'] ?? 10)));

// 2. Lấy đúng số câu hỏi theo cấu hình của giảng viên
$danhSachCauHoi = [];
try {
    $sqlQ = "SELECT TOP {$soLuongCau} * FROM dbo.NganHangCauHoi WHERE MaKhoaHoc = :id ORDER BY NEWID()";
    $stmt = $conn->prepare($sqlQ);
    $stmt->execute(['id' => $khoaHocID]);
    $danhSachCauHoi = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $danhSachCauHoi = [];
}

$actualCount = count($danhSachCauHoi);

// 3. Lưu danh sách ID câu hỏi & cấu hình phiên để submit-exam.php chấm đúng bộ đề
$renderedQuestionIds = array_values(array_filter(array_map(
    static fn($row) => (int)($row['MaCauHoi'] ?? 0),
    $danhSachCauHoi
)));
$_SESSION['exam_question_ids']     = $renderedQuestionIds;
$_SESSION['exam_course_id']        = $khoaHocID;
$_SESSION['exam_id']               = $baiThiID;
$_SESSION['exam_duration_minutes'] = $thoiGianPhut;

$clockPreview = sprintf('%02d:00', $thoiGianPhut);

include '../../includes/header.php';
?>

<div class="container my-4" style="max-width: 800px;">
    <div class="card p-3 mb-4 shadow-sm bg-white border-primary d-flex flex-row justify-content-between align-items-center gap-2 flex-wrap">
        <div>
            <h4 class="mb-0 text-primary fw-bold"><?php echo htmlspecialchars($tieuDeBaiThi, ENT_QUOTES, 'UTF-8'); ?></h4>
            <small class="text-muted">
                Số câu: <?php echo $actualCount; ?> / <?php echo $soLuongCau; ?> câu cấu hình
                <?php if ($actualCount > 0 && $actualCount < $soLuongCau): ?>
                    <span class="text-warning fw-semibold">(chỉ có <?php echo $actualCount; ?> câu trong ngân hàng)</span>
                <?php endif; ?>
                &bull; Thời gian: <?php echo $thoiGianPhut; ?> phút
            </small>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span id="examCountdown" class="badge bg-dark fs-6 px-3 py-2">&#9201; <?php echo $clockPreview; ?></span>
            <span class="badge bg-warning text-dark fs-6">Đang giám sát chuyển tab</span>
        </div>
    </div>

    <!-- FORM LIÊN KẾT TỚI SUBMIT-EXAM.PHP -->
    <form id="examForm" action="submit-exam.php" method="POST">
        <input type="hidden" name="khoa_hoc_id" value="<?php echo $khoaHocID; ?>">
        <input type="hidden" name="exam_id" value="<?php echo $baiThiID; ?>">
        <input type="hidden" name="question_ids" value="<?php echo htmlspecialchars(implode(',', $renderedQuestionIds), ENT_QUOTES, 'UTF-8'); ?>">
        <!-- Input ẩn dùng lưu số lần vi phạm từ JS -->
        <input type="hidden" name="violations_count" id="violationsInput" value="0">

        <?php foreach ($danhSachCauHoi as $index => $c): ?>
            <?php
                $qId = (int)($c['MaCauHoi'] ?? 0);
                $rawNoiDung = (string)($c['NoiDung'] ?? '');
                $cleanNoiDung = preg_replace('/^Câu\s*\d+\s*:\s*/iu', '', trim($rawNoiDung));
            ?>
            <div class="card mb-3 p-3 shadow-sm bg-white">
                <p class="fw-bold mb-2">Câu <?php echo $index + 1; ?>: <?php echo htmlspecialchars($cleanNoiDung, ENT_QUOTES, 'UTF-8'); ?></p>
                <div class="form-check my-1">
                    <input class="form-check-input" type="radio" name="dapan[<?php echo $qId; ?>]" value="A" id="q<?php echo $qId; ?>_A">
                    <label class="form-check-label" for="q<?php echo $qId; ?>_A">A. <?php echo htmlspecialchars((string)$c['DapAnA'], ENT_QUOTES, 'UTF-8'); ?></label>
                </div>
                <div class="form-check my-1">
                    <input class="form-check-input" type="radio" name="dapan[<?php echo $qId; ?>]" value="B" id="q<?php echo $qId; ?>_B">
                    <label class="form-check-label" for="q<?php echo $qId; ?>_B">B. <?php echo htmlspecialchars((string)$c['DapAnB'], ENT_QUOTES, 'UTF-8'); ?></label>
                </div>
                <div class="form-check my-1">
                    <input class="form-check-input" type="radio" name="dapan[<?php echo $qId; ?>]" value="C" id="q<?php echo $qId; ?>_C">
                    <label class="form-check-label" for="q<?php echo $qId; ?>_C">C. <?php echo htmlspecialchars((string)$c['DapAnC'], ENT_QUOTES, 'UTF-8'); ?></label>
                </div>
                <div class="form-check my-1">
                    <input class="form-check-input" type="radio" name="dapan[<?php echo $qId; ?>]" value="D" id="q<?php echo $qId; ?>_D">
                    <label class="form-check-label" for="q<?php echo $qId; ?>_D">D. <?php echo htmlspecialchars((string)$c['DapAnD'], ENT_QUOTES, 'UTF-8'); ?></label>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="text-center mt-4">
            <button type="submit" class="btn btn-primary btn-lg px-5">Nộp bài thi</button>
        </div>
    </form>
</div>

<!-- SCRIPT CHỐNG GIAN LẬN & CẬP NHẬT SỐ LẦN VI PHẠM -->
<script src="../../assets/js/anti-cheat.js"></script>

<!-- ĐẾM NGƯỢC THỜI GIAN LÀM BÀI & TỰ NỘP KHI HẾT GIỜ -->
<script>
(function () {
    const durationMinutes = <?php echo (int)$thoiGianPhut; ?>;
    let remainingSeconds = durationMinutes * 60;

    const timerEl = document.getElementById('examCountdown');
    const examForm = document.getElementById('examForm');

    if (typeof window.examSubmitted === 'undefined') {
        window.examSubmitted = false;
    }

    if (examForm) {
        examForm.addEventListener('submit', function () {
            window.examSubmitted = true;
            const submitBtn = examForm.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;
        });
    }

    function formatClock(totalSec) {
        const safeSec = Math.max(0, totalSec);
        const mins = Math.floor(safeSec / 60);
        const secs = safeSec % 60;
        return String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
    }

    function tick() {
        if (timerEl) {
            timerEl.textContent = '\u23F1 ' + formatClock(remainingSeconds);
            if (remainingSeconds <= 60 && remainingSeconds > 0) {
                timerEl.classList.remove('bg-dark');
                timerEl.classList.add('bg-danger');
            }
        }

        if (remainingSeconds <= 0) {
            clearInterval(timerId);
            if (!window.examSubmitted && examForm) {
                window.examSubmitted = true;
                if (typeof examForm.requestSubmit === 'function') {
                    examForm.requestSubmit();
                } else {
                    examForm.submit();
                }
            }
            return;
        }

        remainingSeconds--;
    }

    tick();
    const timerId = setInterval(tick, 1000);
})();
</script>

<?php include '../../includes/footer.php'; ?>