<?php
session_start();
require_once __DIR__ . '/../config/db.local.php';

// if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
//     header('Location: ../auth/login.php');
//     exit;
// }

// if (isset($_GET['logout'])) {
//     session_destroy();
//     header('Location: ../auth/login.php');
//     exit;
// }

$auditLogs = [];
$revenues  = [];
$errorMsg  = '';

try {
    $pdo = getDbConnection('admin');

    $stmtLog = $pdo->query("
        SELECT TOP 50 MaLog, ThoiGian, SqlUser, DoiTuong, HanhDong, GiaTriCu, GiaTriMoi
        FROM AuditLog
        ORDER BY ThoiGian DESC, MaLog DESC
    ");
    $auditLogs = $stmtLog->fetchAll();

    try {
        $stmtRev = $pdo->query("SELECT * FROM vw_DoanhThuTheoNgay");
        $revenues = $stmtRev->fetchAll();
    } catch (Throwable $eRev) {
        // Bỏ qua nếu TV3 chưa chạy 03_views_functions.sql
    }
} catch (Throwable $e) {
    $errorMsg = 'Lỗi truy vấn dữ liệu: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Quản lý Bán hàng & Tồn kho</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
        <div class="container">
            <span class="navbar-brand fw-semibold">Admin Dashboard</span>
            <div class="d-flex align-items-center gap-3 text-white">
                <span class="small">
                    Xin chào, <strong><?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']) ?></strong>
                    <span class="badge bg-warning text-dark ms-1">ADMIN</span>
                </span>
                <a href="?logout=1" class="btn btn-outline-light btn-sm">Đăng xuất</a>
            </div>
        </div>
    </nav>

    <div class="container pb-5">
        <?php if ($errorMsg !== ''): ?>
            <div class="alert alert-danger" role="alert">
                <?= htmlspecialchars($errorMsg) ?>
            </div>
        <?php endif; ?>

        <!-- Khối 1: Nhật ký bảo mật (AuditLog) -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-semibold">1. Nhật ký bảo mật (AuditLog)</h5>
                <span class="badge bg-secondary"><?= count($auditLogs) ?> bản ghi gần nhất</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Mã Log</th>
                                <th>Thời gian</th>
                                <th>SQL User</th>
                                <th>Đối tượng</th>
                                <th>Hành động</th>
                                <th>Giá trị cũ</th>
                                <th>Giá trị mới</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($auditLogs)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-3">Chưa có bản ghi AuditLog nào.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($auditLogs as $log): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string)$log['MaLog']) ?></td>
                                    <td><?= htmlspecialchars((string)$log['ThoiGian']) ?></td>
                                    <td><code><?= htmlspecialchars((string)($log['SqlUser'] ?? '')) ?></code></td>
                                    <td><?= htmlspecialchars((string)$log['DoiTuong']) ?></td>
                                    <td><span class="badge bg-info text-dark"><?= htmlspecialchars((string)$log['HanhDong']) ?></span></td>
                                    <td><?= htmlspecialchars((string)($log['GiaTriCu'] ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string)($log['GiaTriMoi'] ?? '')) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Khối 2: Báo cáo doanh thu (vw_DoanhThuTheoNgay) -->
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-semibold">2. Báo cáo doanh thu (vw_DoanhThuTheoNgay)</h5>
            </div>
            <div class="card-body p-0">
                <?php if (empty($revenues)): ?>
                    <div class="p-3 text-muted small">
                        Chưa có dữ liệu hoặc View <code>vw_DoanhThuTheoNgay</code> chưa được tạo.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <?php foreach (array_keys($revenues[0]) as $col): ?>
                                        <th><?= htmlspecialchars($col) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($revenues as $row): ?>
                                <tr>
                                    <?php foreach ($row as $val): ?>
                                        <td><?= htmlspecialchars((string)$val) ?></td>
                                    <?php endforeach; ?>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>