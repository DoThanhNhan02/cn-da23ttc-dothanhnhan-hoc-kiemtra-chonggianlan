<?php
// src/includes/auth.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// BẢO VỆ 1: Nếu chưa đăng nhập -> Chuyển về trang login.php
if (!isset($_SESSION['user_id'])) {
    header("Location: ../views/login.php");
    exit();
}

// BẢO VỆ 2: Hàm kiểm tra quyền Giảng viên
function requireTeacher() {
    if ($_SESSION['role'] !== 'GiangVien') {
        echo "<script>alert('Bạn không có quyền truy cập trang này!'); window.location.href='../views/dashboard.php';</script>";
        exit();
    }
}
?>