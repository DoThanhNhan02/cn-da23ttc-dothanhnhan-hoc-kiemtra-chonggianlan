<?php
session_start();

require_once __DIR__ . '/../../config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Vui lòng nhập đầy đủ email và mật khẩu!';
    } else {
        try {
            $stmt = $conn->prepare(
                "SELECT MaNguoiDung, HoTen, Email, MatKhau, VaiTro
                 FROM NguoiDung
                 WHERE Email = ?"
            );

            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                $error = 'Tài khoản không tồn tại!';
            } elseif (!password_verify($password, trim($user['MatKhau']))) {
                $error = 'Mật khẩu không đúng!';
            } else {
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['MaNguoiDung'];
                $_SESSION['user_name'] = $user['HoTen'];
                $_SESSION['role'] = trim($user['VaiTro']);

                if ($_SESSION['role'] === 'Admin') {
                    header('Location: ../admin/dashboard.php');
                    exit();
                }

                if ($_SESSION['role'] === 'GiangVien') {
                    header('Location: ../teacher/dashboard.php');
                    exit();
                }

                if ($_SESSION['role'] === 'HocVien') {
                    header('Location: ../student/dashboard.php');
                    exit();
                }

                $error = 'Vai trò tài khoản không hợp lệ!';
            }

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'Không thể xử lý đăng nhập. Vui lòng thử lại!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng nhập - E-Learning System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center vh-100">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-4">
            <div class="card shadow-lg border-0">
                <div class="card-body p-4">
                    <h3 class="text-center text-primary mb-4 fw-bold">E-LEARNING</h3>
                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Email tài khoản</label>
                            <input type="email" name="email" class="form-control" placeholder="name@tvu.edu.vn" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Mật khẩu</label>
                            <input type="password" name="password" class="form-control" placeholder="******" required>
                        </div>
                        <a href="forgot-password.php" class="small text-decoration-none">Quên mật khẩu?</a>
                        <button type="submit" class="btn btn-primary w-100 fw-bold py-2">ĐĂNG NHẬP</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>