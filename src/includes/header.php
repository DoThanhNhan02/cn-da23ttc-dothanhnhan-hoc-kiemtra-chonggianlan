<?php
// src/includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hệ thống E-Learning & Thi Trực Tuyến Chống Gian Lận</title>
    <!-- Nhúng Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- LIÊN KẾT FILE CSS TÙY CHỈNH GIỜ ĐÓNG VAI TRÒ ĐỊNH DẠNG -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm mb-4">
  <div class="container">
    <a class="navbar-brand fw-bold" href="../views/dashboard.php">E-LEARNING</a>
    <div class="collapse navbar-collapse">
      <ul class="navbar-nav ms-auto align-items-center">
        <?php if (isset($_SESSION['user_id'])): ?>
            <li class="nav-item me-3">
                <span class="text-white">Xin chào, <b><?= htmlspecialchars($_SESSION['user_name']) ?></b> (<?= $_SESSION['role'] == 'GiangVien' ? 'Giảng viên' : 'Học viên' ?>)</span>
            </li>
            <li class="nav-item">
                <!-- LIÊN KẾT ĐẾN FILE ĐĂNG XUẤT -->
              <a class="btn btn-danger btn-sm text-white px-3" href="/views/auth/logout.php">Đăng xuất</a>
            </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<div class="container">