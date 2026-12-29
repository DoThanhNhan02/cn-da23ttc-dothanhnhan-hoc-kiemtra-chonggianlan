<?php
session_start();
require_once '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $maHocVien = (int)($_SESSION['user_id'] ?? 0);
    $khoaHocID = (int)($_POST['khoa_hoc_id'] ?? 1);
    $userAnswers = $_POST['dapan'] ?? []; // Danh sách đáp án học viên chọn
    $violations = (int)($_POST['violations_count'] ?? 0); // Số lần vi phạm chuyển tab

    // Nếu session chưa lưu user_id, tự lấy ID tài khoản học viên đầu tiên trong NguoiDung để tránh lỗi khóa ngoại
    if ($maHocVien <= 0) {
        $stmtUser = $conn->query("SELECT TOP 1 MaNguoiDung FROM dbo.NguoiDung WHERE VaiTro = N'HocVien' ORDER BY MaNguoiDung ASC");
        $userRow = $stmtUser->fetch(PDO::FETCH_ASSOC);
        $maHocVien = (int)($userRow['MaNguoiDung'] ?? 1);
    }

    // Lọc lấy danh sách MaCauHoi hợp lệ và khớp với đáp án đã chọn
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

    $correctCount = 0;
    $totalQuestions = 0;
    $details = [];
    $score = 0;

    if (!empty($cleanAnswers)) {
        // 1. Lấy danh sách câu hỏi chuẩn từ SQL Server theo MaCauHoi
        $questionIds = array_keys($cleanAnswers);
        $inClause = implode(',', array_fill(0, count($questionIds), '?'));

        $stmt = $conn->prepare("SELECT * FROM dbo.NganHangCauHoi WHERE MaCauHoi IN ($inClause)");
        $stmt->execute($questionIds);
        $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. Tự động chấm điểm & Tổng hợp chi tiết Đúng/Sai
        $totalQuestions = count($questions);

        foreach ($questions as $q) {
            $qID = (int)$q['MaCauHoi'];
            $userAns = $cleanAnswers[$qID] ?? '';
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

        // Tính điểm theo thang 10
        $score = $totalQuestions > 0 ? round(($correctCount / $totalQuestions) * 10, 1) : 0;
    } else {
        // Không chọn đáp án nào: vẫn cho nộp bài (0 điểm) và lấy tổng số câu của khóa học để đối chiếu
        $stmtTotal = $conn->prepare("SELECT COUNT(*) FROM dbo.NganHangCauHoi WHERE MaKhoaHoc = :course");
        $stmtTotal->execute(['course' => $khoaHocID]);
        $totalQuestions = (int)$stmtTotal->fetchColumn();
        $score = 0;
    }

    // 3. Tìm MaBaiThi tương ứng với khóa học (nếu chưa có bài thi thì tạo tạm 1 bài thi mẫu)
    $stmtExam = $conn->prepare("SELECT TOP 1 MaBaiThi FROM dbo.BaiThi WHERE MaKhoaHoc = :course ORDER BY MaBaiThi DESC");
    $stmtExam->execute(['course' => $khoaHocID]);
    $examRow = $stmtExam->fetch(PDO::FETCH_ASSOC);

    if ($examRow) {
        $maBaiThi = (int)$examRow['MaBaiThi'];
    } else {
        $stmtCreateExam = $conn->prepare("
            INSERT INTO dbo.BaiThi (MaKhoaHoc, TieuDe, ThoiGianLamBai, SoLuongCauHoi)
            VALUES (:course, N'Bài kiểm tra trắc nghiệm', 30, :total)
        ");
        $stmtCreateExam->execute([
            'course' => $khoaHocID,
            'total'  => max(1, $totalQuestions)
        ]);
        $maBaiThi = (int)$conn->lastInsertId();
    }

    // 4. Lưu kết quả làm bài & số lần vi phạm vào bảng dbo.KetQuaThi
    $stmtInsert = $conn->prepare("
        INSERT INTO dbo.KetQuaThi (MaBaiThi, MaHocVien, DiemSo, SoLanViPham, TrangThai, ThoiGianNop)
        VALUES (:bai_thi, :hoc_vien, :diem_so, :vi_pham, N'DaNop', SYSDATETIME())
    ");
    $stmtInsert->execute([
        'bai_thi' => $maBaiThi,
        'hoc_vien' => $maHocVien,
        'diem_so' => $score,
        'vi_pham' => $violations
    ]);

    // 5. Lưu dữ liệu kết quả vào Session để trang exam-result.php hiển thị
    $_SESSION['last_exam_result'] = [
        'score'           => $score,
        'correct_count'   => $correctCount,
        'total_questions' => $totalQuestions,
        'violations'      => $violations,
        'details'         => $details
    ];

    // 6. CHUYỂN HƯỚNG TRỰC TIẾP SANG TRANG XEM ĐIỂM & ĐÁP ÁN ĐÚNG / SAI
    header('Location: exam-result.php');
    exit();
}
?>