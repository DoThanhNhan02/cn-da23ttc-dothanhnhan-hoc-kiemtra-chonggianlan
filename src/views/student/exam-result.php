<?php
session_start();
require_once '../../config/database.php';
include '../../includes/header.php';

// Lấy kết quả từ Session vừa lưu ở submit-exam.php
$result = $_SESSION['last_exam_result'] ?? null;

if (!$result) {
    header('Location: dashboard.php');
    exit();
}
?>

<div class="container my-5" style="max-width: 800px;">
    <!-- KHUNG ĐIỂM SỐ -->
    <div class="card text-center p-4 mb-4 shadow-sm bg-white border-primary">
        <h3 class="text-primary fw-bold">KẾT QUẢ BÀI THI TRẮC NGHIỆM</h3>
        <div class="display-3 fw-bold text-success my-2">
            <?php echo $result['score']; ?> <span class="fs-4 text-muted">/ 10 điểm</span>
        </div>
        <p class="mb-1">Số câu đúng: <strong><?php echo $result['correct_count']; ?>/<?php echo $result['total_questions']; ?></strong></p>
        <p class="text-danger mb-0"><small>Số lần vi phạm chuyển tab: <?php echo $result['violations']; ?> lần</small></p>
    </div>

    <!-- DANH SÁCH CÂU HOỎI VÀ ĐÁP ÁN ĐÚNG / SAI -->
    <h4 class="mb-3 fw-bold">Chi tiết đáp án:</h4>
    
    <?php foreach ($result['details'] as $index => $item): ?>
        <?php $isCorrect = ($item['user_answer'] === $item['correct_answer']); ?>
        <div class="card mb-3 p-3 shadow-sm bg-white border-2 <?php echo $isCorrect ? 'border-success' : 'border-danger'; ?>">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-bold mb-0">Câu <?php echo $index + 1; ?>: <?php echo $item['question_text']; ?></h6>
                <?php if ($isCorrect): ?>
                    <span class="badge bg-success">✓ Đúng</span>
                <?php else: ?>
                    <span class="badge bg-danger">✗ Sai</span>
                <?php endif; ?>
            </div>

            <div class="small">
                <p class="mb-1">A. <?php echo $item['option_a']; ?></p>
                <p class="mb-1">B. <?php echo $item['option_b']; ?></p>
                <p class="mb-1">C. <?php echo $item['option_c']; ?></p>
                <p class="mb-1">D. <?php echo $item['option_d']; ?></p>
            </div>

            <hr class="my-2">
            <div class="d-flex gap-3 small">
                <span>Bạn chọn: <strong class="<?php echo $isCorrect ? 'text-success' : 'text-danger'; ?>"><?php echo $item['user_answer'] ?: 'Chưa chọn'; ?></strong></span>
                <?php if (!$isCorrect): ?>
                    <span>Đáp án đúng: <strong class="text-success"><?php echo $item['correct_answer']; ?></strong></span>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <div class="text-center mt-4">
        <a href="dashboard.php" class="btn btn-primary px-4">Quay về trang chủ</a>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>