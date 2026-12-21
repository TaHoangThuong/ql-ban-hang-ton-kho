<?php
session_start();

$role = strtoupper((string) ($_SESSION['role'] ?? ''));
if (!in_array($role, ['WAREHOUSE', 'ROLE_WAREHOUSE'], true)) {
    http_response_code(isset($_SESSION['role']) ? 403 : 401);
    if (!isset($_SESSION['role'])) {
        header('Location: ../auth/login.php');
        exit;
    }

    $pageError = 'Bạn không có quyền truy cập chức năng nhập kho.';
} else {
    $employeeId = filter_var(
        $_SESSION['MaND'] ?? $_SESSION['user_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($employeeId === false) {
        http_response_code(401);
        $pageError = 'Phiên đăng nhập thiếu mã nhân viên. Vui lòng đăng nhập lại.';
    } else {
        $configPath = __DIR__ . '/../config/db.local.php';
        if (!is_file($configPath)) {
            http_response_code(500);
            $pageError = 'Chưa cấu hình kết nối cơ sở dữ liệu. Hãy tạo php/config/db.local.php.';
        } else {
            require_once $configPath;
            if (!isset($pdo) || !$pdo instanceof PDO) {
                throw new RuntimeException('db.local.php phải khởi tạo kết nối PDO trong biến $pdo.');
            }

            if (empty($_SESSION['csrf_token'])) {
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            }

            $formError = null;
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $postedToken = (string) ($_POST['csrf_token'] ?? '');
                if (!hash_equals($_SESSION['csrf_token'], $postedToken)) {
                    http_response_code(400);
                    $formError = 'Phiên biểu mẫu không hợp lệ. Hãy tải lại trang và thử lại.';
                } else {
                    $productId = filter_var(
                        $_POST['MaSP'] ?? null,
                        FILTER_VALIDATE_INT,
                        ['options' => ['min_range' => 1]]
                    );
                    $quantity = filter_var(
                        $_POST['SoLuong'] ?? null,
                        FILTER_VALIDATE_INT,
                        ['options' => ['min_range' => 1]]
                    );
                    $supplier = trim((string) ($_POST['NhaCungCap'] ?? ''));
                    $unitCost = trim((string) ($_POST['DonGiaNhap'] ?? ''));

                    if ($productId === false || $quantity === false) {
                        $formError = 'Vui lòng chọn sản phẩm và nhập số lượng nguyên lớn hơn 0.';
                    } elseif ($supplier === '' || mb_strlen($supplier, 'UTF-8') > 150) {
                        $formError = 'Tên nhà cung cấp không được để trống và tối đa 150 ký tự.';
                    } elseif (!preg_match('/^\d{1,16}(?:\.\d{1,2})?$/', $unitCost)) {
                        $formError = 'Đơn giá nhập phải là số không âm, tối đa 2 chữ số thập phân.';
                    } else {
                        try {
                            $statement = $pdo->prepare(
                                'DECLARE @MaPN INT;
                                 EXEC dbo.sp_NhapKho
                                     @MaNV = ?, @NhaCungCap = ?, @MaSP = ?,
                                     @SoLuong = ?, @DonGiaNhap = ?, @MaPNOut = @MaPN OUTPUT;
                                 SELECT @MaPN AS MaPN;'
                            );
                            $statement->execute([
                                $employeeId,
                                $supplier,
                                $productId,
                                $quantity,
                                $unitCost,
                            ]);
                            $result = $statement->fetch(PDO::FETCH_ASSOC);
                            while ($result === false && $statement->nextRowset()) {
                                $result = $statement->fetch(PDO::FETCH_ASSOC);
                            }

                            if ($result === false || !isset($result['MaPN'])) {
                                throw new RuntimeException('Stored procedure không trả về mã phiếu nhập.');
                            }

                            $_SESSION['import_flash'] = 'Tạo phiếu nhập #' . (int) $result['MaPN'] . ' thành công.';
                            header('Location: import.php');
                            exit;
                        } catch (PDOException $exception) {
                            error_log('Warehouse import failed: ' . $exception->getMessage());
                            $formError = 'Không thể tạo phiếu nhập. Vui lòng kiểm tra dữ liệu và thử lại.';
                        }
                    }
                }
            }

            try {
                $products = $pdo->query(
                    'SELECT MaSP, MaSKU, TenSP, SoLuongTon
                     FROM dbo.SanPham
                     WHERE TrangThai = 1
                     ORDER BY TenSP'
                )->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $exception) {
                error_log('Warehouse product list failed: ' . $exception->getMessage());
                http_response_code(500);
                $pageError = 'Không thể tải danh sách sản phẩm. Vui lòng thử lại sau.';
            }
        }
    }
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nhập kho</title>
</head>
<body>
    <main>
        <h1>Lập phiếu nhập kho</h1>

        <?php if (isset($pageError)): ?>
            <p role="alert"><?= h($pageError) ?></p>
        <?php else: ?>
            <?php if (!empty($_SESSION['import_flash'])): ?>
                <p role="status"><?= h($_SESSION['import_flash']) ?></p>
                <?php unset($_SESSION['import_flash']); ?>
            <?php endif; ?>

            <?php if ($formError !== null): ?>
                <p role="alert"><?= h($formError) ?></p>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">

                <label for="MaSP">Sản phẩm</label>
                <select id="MaSP" name="MaSP" required>
                    <option value="">-- Chọn sản phẩm --</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?= h($product['MaSP']) ?>"
                            <?= (string) ($_POST['MaSP'] ?? '') === (string) $product['MaSP'] ? 'selected' : '' ?>>
                            <?= h($product['MaSKU'] . ' - ' . $product['TenSP'] . ' (tồn: ' . $product['SoLuongTon'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="NhaCungCap">Nhà cung cấp</label>
                <input id="NhaCungCap" name="NhaCungCap" maxlength="150" required
                    value="<?= h($_POST['NhaCungCap'] ?? '') ?>">

                <label for="SoLuong">Số lượng nhập</label>
                <input id="SoLuong" name="SoLuong" type="number" min="1" step="1" required
                    value="<?= h($_POST['SoLuong'] ?? '') ?>">

                <label for="DonGiaNhap">Đơn giá nhập</label>
                <input id="DonGiaNhap" name="DonGiaNhap" type="number" min="0" step="0.01" required
                    value="<?= h($_POST['DonGiaNhap'] ?? '') ?>">

                <button type="submit">Tạo phiếu nhập</button>
            </form>

            <h2>Tồn kho hiện tại</h2>
            <table>
                <thead>
                    <tr><th>Mã SKU</th><th>Sản phẩm</th><th>Số lượng tồn</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?= h($product['MaSKU']) ?></td>
                            <td><?= h($product['TenSP']) ?></td>
                            <td><?= h($product['SoLuongTon']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>
</body>
</html>