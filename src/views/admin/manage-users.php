<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Admin') {
    header('Location: ../auth/login.php');
    exit();
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_user') {
        $hoTen = trim($_POST['ho_ten'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $matKhau = $_POST['mat_khau'] ?? '';
        $vaiTro = trim($_POST['vai_tro'] ?? 'HocVien');

        if ($hoTen === '' || $email === '' || strlen($matKhau) < 6) {
            $message = '<div class="alert alert-danger">Vui lòng nhập đủ họ tên, email và mật khẩu tối thiểu 6 ký tự!</div>';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = '<div class="alert alert-danger">Email không hợp lệ!</div>';
        } elseif (!in_array($vaiTro, ['Admin', 'GiangVien', 'HocVien'], true)) {
            $message = '<div class="alert alert-danger">Vai trò không hợp lệ!</div>';
        } else {
            try {
                $check = $conn->prepare("SELECT COUNT(*) FROM dbo.NguoiDung WHERE Email = ?");
                $check->execute([$email]);

                if ((int)$check->fetchColumn() > 0) {
                    $message = '<div class="alert alert-warning">Email này đã tồn tại!</div>';
                } else {
                    $hashedPassword = password_hash($matKhau, PASSWORD_DEFAULT);
                    $insert = $conn->prepare(
                        "INSERT INTO dbo.NguoiDung (HoTen, Email, MatKhau, VaiTro)
                         VALUES (?, ?, ?, ?)"
                    );
                    $insert->execute([$hoTen, $email, $hashedPassword, $vaiTro]);

                    $message = '<div class="alert alert-success">Đã tạo tài khoản <strong>' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '</strong> thành công!</div>';
                }
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $message = '<div class="alert alert-danger">Lỗi tạo tài khoản trong CSDL!</div>';
            }
        }
    }

    if ($action === 'change_password') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $matKhauMoi = $_POST['mat_khau_moi'] ?? '';

        if ($userId <= 0 || strlen($matKhauMoi) < 6) {
            $message = '<div class="alert alert-danger">Mật khẩu mới phải có ít nhất 6 ký tự!</div>';
        } else {
            try {
                $hashedNewPass = password_hash($matKhauMoi, PASSWORD_DEFAULT);
                $update = $conn->prepare("UPDATE dbo.NguoiDung SET MatKhau = ? WHERE MaNguoiDung = ?");
                $update->execute([$hashedNewPass, $userId]);

                $message = '<div class="alert alert-success">Đã cập nhật mật khẩu mới cho tài khoản #' . $userId . '!</div>';
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $message = '<div class="alert alert-danger">Lỗi cập nhật mật khẩu trong CSDL!</div>';
            }
        }
    }

    if ($action === 'delete_user') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $currentUserId = (int)($_SESSION['user_id'] ?? 0);

        if ($userId <= 0) {
            $message = '<div class="alert alert-danger">Tài khoản không hợp lệ!</div>';
        } elseif ($userId === $currentUserId) {
            $message = '<div class="alert alert-warning">Không thể xóa tài khoản đang đăng nhập!</div>';
        } else {
            try {
                $conn->beginTransaction();

                $conn->prepare("DELETE FROM dbo.ChungChi WHERE MaHocVien = ?")->execute([$userId]);
                $conn->prepare("DELETE FROM dbo.KetQuaThi WHERE MaHocVien = ?")->execute([$userId]);
                $conn->prepare("DELETE FROM dbo.TienDoHocTap WHERE MaHocVien = ?")->execute([$userId]);
                $conn->prepare("DELETE FROM dbo.DangKyKhoaHoc WHERE MaHocVien = ?")->execute([$userId]);
                $conn->prepare("DELETE FROM dbo.ThaoLuan WHERE MaNguoiDung = ?")->execute([$userId]);
                $conn->prepare("DELETE FROM dbo.KhoaHoc WHERE MaGiangVien = ?")->execute([$userId]);

                $delete = $conn->prepare("DELETE FROM dbo.NguoiDung WHERE MaNguoiDung = ?");
                $delete->execute([$userId]);

                $conn->commit();

                if ($delete->rowCount() > 0) {
                    $message = '<div class="alert alert-success">Đã xóa tài khoản #' . $userId . '!</div>';
                } else {
                    $message = '<div class="alert alert-warning">Không tìm thấy tài khoản cần xóa!</div>';
                }
            } catch (PDOException $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                error_log($e->getMessage());
                $message = '<div class="alert alert-danger">Không thể xóa tài khoản: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</div>';
            }
        }
    }
}

try {
    $stmtUsers = $conn->query("SELECT MaNguoiDung, HoTen, Email, VaiTro FROM dbo.NguoiDung ORDER BY MaNguoiDung DESC");
    $users = $stmtUsers->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $message .= '<div class="alert alert-danger">Không tải được danh sách tài khoản!</div>';
    $users = [];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý tài khoản - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light py-4">
<div class="container">
    <div class="card shadow-sm border-0 p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="fw-bold text-primary mb-0">QUẢN LÝ TÀI KHOẢN (ADMIN)</h3>
            <div class="d-flex gap-2">
                <a href="../auth/logout.php" class="btn btn-outline-danger btn-sm">Đăng xuất</a>
            </div>
        </div>

        <?= $message ?>

        <div class="border rounded p-3 mb-4 bg-light">
            <h5 class="fw-bold mb-3">Tạo tài khoản mới</h5>
            <form method="POST" class="row g-3">
                <input type="hidden" name="action" value="create_user">
                <div class="col-md-3">
                    <label class="form-label">Họ tên</label>
                    <input type="text" name="ho_ten" class="form-control" required placeholder="Nguyễn Văn A">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required placeholder="user@tvu.edu.vn">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Mật khẩu</label>
                    <input type="text" name="mat_khau" class="form-control" required minlength="6" placeholder="Tối thiểu 6 ký tự">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Vai trò</label>
                    <select name="vai_tro" class="form-select">
                        <option value="HocVien">HocVien</option>
                        <option value="GiangVien">GiangVien</option>
                        <option value="Admin">Admin</option>
                    </select>
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button type="submit" class="btn btn-success w-100">Tạo</button>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 70px;">ID</th>
                        <th>Họ tên</th>
                        <th>Email</th>
                        <th style="width: 120px;" class="text-center">Vai trò</th>
                        <th style="width: 390px;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Chưa có tài khoản nào.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $u): ?>
                            <?php $rowUserId = (int)$u['MaNguoiDung']; ?>
                            <tr>
                                <td>#<?= $rowUserId ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars((string)$u['HoTen'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string)$u['Email'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-center">
                                    <span class="badge bg-secondary"><?= htmlspecialchars((string)($u['VaiTro'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                                <td>
                                    <div class="d-flex gap-2 align-items-center">
                                        <form method="POST" class="d-flex gap-1 flex-grow-1">
                                            <input type="hidden" name="action" value="change_password">
                                            <input type="hidden" name="user_id" value="<?= $rowUserId ?>">
                                            <input type="text" name="mat_khau_moi" class="form-control form-control-sm" required minlength="6" placeholder="Mật khẩu mới">
                                            <button type="submit" class="btn btn-sm btn-primary text-nowrap">Đổi MK</button>
                                        </form>

                                        <?php if ($rowUserId !== (int)($_SESSION['user_id'] ?? 0)): ?>
                                            <form method="POST" onsubmit="return confirm('Xóa tài khoản #<?= $rowUserId ?>?');">
                                                <input type="hidden" name="action" value="delete_user">
                                                <input type="hidden" name="user_id" value="<?= $rowUserId ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger text-nowrap">Xóa</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>