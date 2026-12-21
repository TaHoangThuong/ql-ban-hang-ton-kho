<?php
session_start();
require_once __DIR__ . '/../config/db.local.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.';
    } else {
        try {
            $pdo = getDbConnection('auth');

            $sql = "
                SELECT nd.MaND, nd.TenDangNhap, nd.MatKhauHash, nd.HoTen,
                       nd.TrangThai, vt.MaCode, vt.TenVaiTro
                FROM NguoiDung nd
                JOIN VaiTro vt ON nd.MaVaiTro = vt.MaVaiTro
                WHERE nd.TenDangNhap = :username
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['username' => $username]);
            $user = $stmt->fetch();

            if (!$user) {
                $error = 'Tài khoản không tồn tại.';
            } elseif ((int)$user['TrangThai'] === 0) {
                $error = 'Tài khoản đã bị khóa.';
            } elseif (!password_verify($password, $user['MatKhauHash']) && $password !== $user['MatKhauHash']) {
                $error = 'Mật khẩu không chính xác.';
            } else {
                $role = strtolower($user['MaCode']);
                $_SESSION['user_id']   = $user['MaND'];
                $_SESSION['username']  = $user['TenDangNhap'];
                $_SESSION['full_name'] = $user['HoTen'];
                $_SESSION['role']      = $role;
                $_SESSION['role_name'] = $user['TenVaiTro'];

                switch ($role) {
                    case 'admin':
                        header('Location: ../admin/dashboard.php');
                        exit;
                    case 'sales':
                        header('Location: ../sales/pos.php');
                        exit;
                    case 'warehouse':
                        header('Location: ../warehouse/import.php');
                        exit;
                    default:
                        $error = 'Vai trò người dùng chưa được hỗ trợ.';
                }
            }
        } catch (Throwable $e) {
            $error = 'Lỗi kết nối CSDL: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - Quản lý Bán hàng & Tồn kho</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-8 col-md-6 col-lg-4">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h4 class="card-title text-center fw-bold mb-1">Hệ thống Bán hàng</h4>
                        <p class="text-center text-muted small mb-4">Đăng nhập theo vai trò (SQL Server RBAC)</p>

                        <?php if ($error !== ''): ?>
                            <div class="alert alert-danger py-2 small" role="alert">
                                <?= htmlspecialchars($error) ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" autocomplete="off">
                            <div class="mb-3">
                                <label for="username" class="form-label fw-medium">Tên đăng nhập</label>
                                <input type="text" class="form-control" id="username" name="username"
                                       placeholder="vd: admin01, sales01, wh01" required autofocus>
                            </div>
                            <div class="mb-4">
                                <label for="password" class="form-label fw-medium">Mật khẩu</label>
                                <input type="password" class="form-control" id="password" name="password"
                                       placeholder="Nhập mật khẩu" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 fw-medium">Đăng nhập</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>