<?php
session_start();
require_once '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $courseId = (int)($_GET['course_id'] ?? ($_SESSION['exam_course_id'] ?? 1));
    header('Location: take-exam.php?course_id=' . $courseId);
    exit();
}

$maHocVien   = (int)($_SESSION['user_id'] ?? 0);
$khoaHocID   = (int)($_POST['khoa_hoc_id'] ?? ($_SESSION['exam_course_id'] ?? 1));
$examIdIn    = (int)($_POST['exam_id'] ?? ($_SESSION['exam_id'] ?? 0));
$userAnswers = $_POST['dapan'] ?? [];
$violations  = max(0, (int)($_POST['violations_count'] ?? 0));

// Nếu session chưa lưu user_id, tự lấy ID tài khoản học viên đầu tiên để tránh lỗi khóa ngoại
if ($maHocVien <= 0) {
    $stmtUser = $conn->query("SELECT TOP 1 MaNguoiDung FROM dbo.NguoiDung WHERE VaiTro = N'HocVien' ORDER BY MaNguoiDung ASC");
    $userRow = $stmtUser->fetch(PDO::FETCH_ASSOC);
    $maHocVien = (int)($userRow['MaNguoiDung'] ?? 1);
}

// Lọc đáp án hợp lệ
$cleanAnswers = [];
if (is_array($userAnswers)) {
    foreach ($userAnswers as $qId => $ans) {
        $intId = (int)$qId;
        $cleanAns = strtoupper(trim((string)$ans));
        if ($intId > 0 && in_array($cleanAns, ['A', 'B', 'C', 'D'], true)) {
            $cleanAnswers[$intId] = $cleanAns;
        }
    }
}

// 1. Lấy đúng danh sách câu hỏi của lượt thi (POST question_ids -> Session -> fallback theo cấu hình BaiThi)
$rawIds = $_POST['question_ids'] ?? '';
$questionIds = array_values(array_unique(array_filter(array_map(
    'intval',
    is_array($rawIds) ? $rawIds : explode(',', (string)$rawIds)
))));

if (empty($questionIds) && !empty($_SESSION['exam_question_ids'])) {
    $questionIds = array_values(array_unique(array_filter(array_map(
        'intval',
        (array)$_SESSION['exam_question_ids']
    ))));
}

// Đọc cấu hình đề thi hiện hành để dùng cho fallback & chốt MaBaiThi
$examCfg = null;
if ($examIdIn > 0) {
    $stmtCfg = $conn->prepare("SELECT TOP 1 MaBaiThi, ThoiGianLamBai, SoLuongCauHoi FROM dbo.BaiThi WHERE MaBaiThi = :id");
    $stmtCfg->execute(['id' => $examIdIn]);
    $examCfg = $stmtCfg->fetch(PDO::FETCH_ASSOC);
}
if (!$examCfg) {
    $stmtCfg = $conn->prepare("SELECT TOP 1 MaBaiThi, ThoiGianLamBai, SoLuongCauHoi FROM dbo.BaiThi WHERE MaKhoaHoc = :course ORDER BY MaBaiThi DESC");
    $stmtCfg->execute(['course' => $khoaHocID]);
    $examCfg = $stmtCfg->fetch(PDO::FETCH_ASSOC);
}

$fallbackQty  = max(1, min(100, (int)($examCfg['SoLuongCauHoi'] ?? 10)));
$fallbackTime = max(1, min(240, (int)($examCfg['ThoiGianLamBai'] ?? ($_SESSION['exam_duration_minutes'] ?? 15))));

$questions = [];
if (!empty($questionIds)) {
    $placeholders = implode(',', array_fill(0, count($questionIds), '?'));
    $params = $questionIds;
    $params[] = $khoaHocID;

    $stmtQuestions = $conn->prepare("
        SELECT *
        FROM dbo.NganHangCauHoi
        WHERE MaCauHoi IN ($placeholders)
          AND MaKhoaHoc = ?
    ");
    $stmtQuestions->execute($params);
    $fetched = $stmtQuestions->fetchAll(PDO::FETCH_ASSOC);

    // Giữ đúng thứ tự câu hỏi đã hiển thị ở trang làm bài
    $byId = [];
    foreach ($fetched as $row) {
        $byId[(int)$row['MaCauHoi']] = $row;
    }
    foreach ($questionIds as $qid) {
        if (isset($byId[$qid])) {
            $questions[] = $byId[$qid];
        }
    }
} else {
    $sqlFallback = "SELECT TOP {$fallbackQty} * FROM dbo.NganHangCauHoi WHERE MaKhoaHoc = :course ORDER BY MaCauHoi ASC";
    $stmtQuestions = $conn->prepare($sqlFallback);
    $stmtQuestions->execute(['course' => $khoaHocID]);
    $questions = $stmtQuestions->fetchAll(PDO::FETCH_ASSOC);
}

// 2. Chấm điểm trên toàn bộ câu hỏi của đề (câu chưa chọn tính sai, vẫn hiện đủ chi tiết)
$totalQuestions = count($questions);
$correctCount   = 0;
$details        = [];

foreach ($questions as $q) {
    $qID        = (int)$q['MaCauHoi'];
    $userAns    = $cleanAnswers[$qID] ?? '';
    $correctAns = strtoupper(trim((string)$q['DapAnDung']));

    if ($userAns !== '' && $userAns === $correctAns) {
        $correctCount++;
    }

    $details[] = [
        'question_text'  => $q['NoiDung'],
        'option_a'       => $q['DapAnA'],
        'option_b'       => $q['DapAnB'],
        'option_c'       => $q['DapAnC'],
        'option_d'       => $q['DapAnD'],
        'user_answer'    => $userAns,
        'correct_answer' => $correctAns
    ];
}

$score = $totalQuestions > 0 ? round(($correctCount / $totalQuestions) * 10, 1) : 0;

// 3. Tìm hoặc tạo bài thi tương ứng với khóa học
if ($examCfg) {
    $maBaiThi = (int)$examCfg['MaBaiThi'];
} else {
    $stmtCreateExam = $conn->prepare("
        INSERT INTO dbo.BaiThi (MaKhoaHoc, TieuDe, ThoiGianLamBai, SoLuongCauHoi)
        OUTPUT INSERTED.MaBaiThi
        VALUES (:course, N'Bài kiểm tra trắc nghiệm', :minutes, :total)
    ");
    $stmtCreateExam->execute([
        'course'  => $khoaHocID,
        'minutes' => $fallbackTime,
        'total'   => max(1, $totalQuestions)
    ]);
    $maBaiThi = (int)($stmtCreateExam->fetchColumn() ?: 0);
}

// 4. Lưu kết quả làm bài & số lần vi phạm vào dbo.KetQuaThi
$stmtInsert = $conn->prepare("
    INSERT INTO dbo.KetQuaThi (MaBaiThi, MaHocVien, DiemSo, SoLanViPham, TrangThai, ThoiGianNop)
    VALUES (:bai_thi, :hoc_vien, :diem_so, :vi_pham, N'DaNop', SYSDATETIME())
");
$stmtInsert->execute([
    'bai_thi'  => $maBaiThi,
    'hoc_vien' => $maHocVien,
    'diem_so'  => $score,
    'vi_pham'  => $violations
]);

// 5. Lưu Session cho exam-result.php
$_SESSION['last_exam_result'] = [
    'score'           => $score,
    'correct_count'   => $correctCount,
    'total_questions' => $totalQuestions,
    'violations'      => $violations,
    'details'         => $details
];

unset(
    $_SESSION['exam_question_ids'],
    $_SESSION['exam_course_id'],
    $_SESSION['exam_id'],
    $_SESSION['exam_duration_minutes']
);

header('Location: exam-result.php');
exit();
?>