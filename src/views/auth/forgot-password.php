<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config/database.php';

$message = '';
$verifiedEmail = '';
$verifiedUserId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'find_user';

    if ($action === 'find_user') {
        $email = trim($_POST['email'] ?? '');

        if (empty($email)) {
            $message = '<div class="alert alert-danger">Vui lòng nhập email tài khoản!</div>';
        } else {
            try {
                $stmt = $conn->prepare("SELECT MaNguoiDung, HoTen, Email FROM dbo.NguoiDung WHERE Email = :email");
                $stmt->execute(['email' => $email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$user) {
                    $message = '<div class="alert alert-warning">Không tìm thấy tài khoản nào với email này.</div>';
                } else {
                    $verifiedUserId = (int)$user['MaNguoiDung'];
                    $verifiedEmail = (string)$user['Email'];
                    $message = '<div class="alert alert-info">Đã tìm thấy tài khoản <strong>' . htmlspecialchars($verifiedEmail) . '</strong>. Nhập mật khẩu mới để cập nhật ngay.</div>';
                }
            } catch (PDOException $e) {
                $message = '<div class="alert alert-danger">Lỗi truy vấn CSDL: ' . htmlspecialchars($e->getMessage()) . '</div>';
            }
        }
    } elseif ($action === 'reset_password') {
        $verifiedUserId = (int)($_POST['user_id'] ?? 0);
        $verifiedEmail = trim($_POST['email'] ?? '');
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if ($verifiedUserId <= 0) {
            $message = '<div class="alert alert-danger">Thiếu thông tin tài khoản, vui lòng nhập lại email.</div>';
        } elseif (strlen($newPass) < 6) {
            $message = '<div class="alert alert-danger">Mật khẩu mới phải có ít nhất 6 ký tự!</div>';
        } elseif ($newPass !== $confirmPass) {
            $message = '<div class="alert alert-danger">Mật khẩu xác nhận không khớp!</div>';
        } else {
            try {
                $hashedPassword = password_hash($newPass, PASSWORD_DEFAULT);
                $update = $conn->prepare("UPDATE dbo.NguoiDung SET MatKhau = :pass WHERE MaNguoiDung = :id");
                $update->execute([
                    'pass' => $hashedPassword,
                    'id'   => $verifiedUserId,
                ]);

                $message = '
                    <div class="alert alert-success">
                        <div>Đã đổi mật khẩu thành công cho <strong>' . htmlspecialchars($verifiedEmail) . '</strong>!</div>
                        <div class="mt-1">Mật khẩu mới: <strong>' . htmlspecialchars($newPass) . '</strong></div>
                    </div>
                ';
                $verifiedUserId = 0;
                $verifiedEmail = '';
            } catch (PDOException $e) {
                $message = '<div class="alert alert-danger">Lỗi cập nhật mật khẩu: ' . htmlspecialchars($e->getMessage()) . '</div>';
            }
        }
    }
}
?>

<?php include '../../includes/header.php'; ?>

<div class="container my-5" style="max-width: 520px;">
    <div class="card p-4 shadow-sm bg-white">
        <h3 class="fw-bold text-primary mb-3">QUÊN & ĐỔI MẬT KHẨU</h3>
        <?php echo $message; ?>

        <?php if ($verifiedUserId > 0): ?>
            <form method="POST" action="">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" value="<?php echo $verifiedUserId; ?>">
                <input type="hidden" name="email" value="<?php echo htmlspecialchars($verifiedEmail); ?>">

                <div class="mb-3">
                    <label class="form-label fw-bold">Tài khoản:</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($verifiedEmail); ?>" readonly>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Mật khẩu mới:</label>
                    <input type="text" name="new_password" class="form-control" required minlength="6" placeholder="Nhập mật khẩu mới (tối thiểu 6 ký tự)">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Nhập lại mật khẩu mới:</label>
                    <input type="text" name="confirm_password" class="form-control" required minlength="6" placeholder="Xác nhận lại mật khẩu mới">
                </div>

                <div class="d-flex justify-content-between align-items-center mt-4">
                    <a href="forgot-password.php" class="btn btn-outline-secondary">Nhập email khác</a>
                    <button type="submit" class="btn btn-success px-4">Lưu mật khẩu mới</button>
                </div>
            </form>
        <?php else: ?>
            <form method="POST" action="">
                <input type="hidden" name="action" value="find_user">

                <div class="mb-3">
                    <label class="form-label fw-bold">Email tài khoản:</label>
                    <input type="email" name="email" class="form-control" required placeholder="nhapemail@example.com">
                </div>

                <div class="d-flex justify-content-between align-items-center mt-4">
                    <a href="login.php" class="btn btn-outline-secondary">Quay lại đăng nhập</a>
                    <button type="submit" class="btn btn-primary px-4">Tiếp tục</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>