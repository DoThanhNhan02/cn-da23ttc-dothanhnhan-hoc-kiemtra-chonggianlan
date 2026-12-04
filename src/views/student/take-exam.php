<?php
session_start();
require_once '../../config/database.php';
include '../../includes/header.php';

$khoaHocID = (int)($_GET['course_id'] ?? 1);
$thoiGianPhut = 15; // Đổi số phút làm bài tại đây nếu cần

// Lấy câu hỏi từ bảng NganHangCauHoi theo MaKhoaHoc
$stmt = $conn->prepare("SELECT TOP 10 * FROM NganHangCauHoi WHERE MaKhoaHoc = :id ORDER BY NEWID()");
$stmt->execute(['id' => $khoaHocID]);
$danhSachCauHoi = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container my-4" style="max-width: 800px;">
    <div class="card p-3 mb-4 shadow-sm bg-white border-primary d-flex flex-row justify-content-between align-items-center gap-2">
        <h4 class="mb-0 text-primary fw-bold">BÀI THI TRẮC NGHIỆM ONLINE</h4>
        <div class="d-flex align-items-center gap-2">
            <span id="examCountdown" class="badge bg-dark fs-6 px-3 py-2">⏱ 15:00</span>
            <span class="badge bg-warning text-dark fs-6">Đang giám sát chuyển tab</span>
        </div>
    </div>  

    <!-- FORM LIÊN KẾT TỚI SUBMIT-EXAM.PHP -->
    <form id="examForm" action="submit-exam.php" method="POST">
        <input type="hidden" name="khoa_hoc_id" value="<?php echo htmlspecialchars((string)$khoaHocID); ?>">
        <!-- Input ẩn dùng lưu số lần vi phạm từ JS -->
        <input type="hidden" name="violations_count" id="violationsInput" value="0">

        <?php foreach ($danhSachCauHoi as $index => $c): ?>
            <?php
                $qId = htmlspecialchars((string)($c['MaCauHoi'] ?? ''));
                $rawNoiDung = (string)($c['NoiDung'] ?? '');
                $cleanNoiDung = preg_replace('/^Câu\s*\d+\s*:\s*/iu', '', trim($rawNoiDung));
            ?>
            <div class="card mb-3 p-3 shadow-sm bg-white">
                <p class="fw-bold mb-2">Câu <?php echo $index + 1; ?>: <?php echo htmlspecialchars($cleanNoiDung, ENT_QUOTES, 'UTF-8'); ?></p>
                <div class="form-check my-1">
                    <input class="form-check-input" type="radio" name="dapan[<?php echo $qId; ?>]" value="A" id="q<?php echo $qId; ?>_A">
                    <label class="form-check-label" for="q<?php echo $qId; ?>_A">A. <?php echo htmlspecialchars((string)$c['DapAnA']); ?></label>
                </div>
                <div class="form-check my-1">
                    <input class="form-check-input" type="radio" name="dapan[<?php echo $qId; ?>]" value="B" id="q<?php echo $qId; ?>_B">
                    <label class="form-check-label" for="q<?php echo $qId; ?>_B">B. <?php echo htmlspecialchars((string)$c['DapAnB']); ?></label>
                </div>
                <div class="form-check my-1">
                    <input class="form-check-input" type="radio" name="dapan[<?php echo $qId; ?>]" value="C" id="q<?php echo $qId; ?>_C">
                    <label class="form-check-label" for="q<?php echo $qId; ?>_C">C. <?php echo htmlspecialchars((string)$c['DapAnC']); ?></label>
                </div>
                <div class="form-check my-1">
                    <input class="form-check-input" type="radio" name="dapan[<?php echo $qId; ?>]" value="D" id="q<?php echo $qId; ?>_D">
                    <label class="form-check-label" for="q<?php echo $qId; ?>_D">D. <?php echo htmlspecialchars((string)$c['DapAnD']); ?></label>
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
            timerEl.textContent = '⏱ ' + formatClock(remainingSeconds);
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