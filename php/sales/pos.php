
<?php
session_start();

require_once __DIR__ . '/../config/db.local.php';

// Kiểm tra người dùng đã đăng nhập chưa
if (!isset($_SESSION['maND'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Kiểm tra quyền nhân viên bán hàng
if ((int)$_SESSION['maVaiTro'] !== 2) {
    http_response_code(403);
    die('Bạn không có quyền truy cập màn hình bán hàng.');
}

// Lấy mã nhân viên từ tài khoản đăng nhập
$maNV = (int)$_SESSION['maND'];

$thongBao = '';
$loaiThongBao = '';

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$thongBao = '';
$loaiThongBao = '';

// Khởi tạo giỏ hàng
if (!isset($_SESSION['gio_hang'])) {
    $_SESSION['gio_hang'] = [];
}

// Lấy danh sách sản phẩm
$sqlSanPham = "
    SELECT MaSP, MaSKU, TenSP, GiaBan, SoLuongTon
    FROM vw_SanPham_CongKhai
    ORDER BY TenSP
";

$sanPhamList = $pdo->query($sqlSanPham)->fetchAll();

// Lấy danh sách khách hàng
$sqlKhachHang = "
    SELECT MaKH, HoTen
    FROM KhachHang
    ORDER BY HoTen
";

$khachHangList = $pdo->query($sqlKhachHang)->fetchAll();

// Xử lý thao tác
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // THÊM SẢN PHẨM
    if ($action === 'them') {

        $maSP = filter_input(INPUT_POST, 'MaSP', FILTER_VALIDATE_INT);
        $soLuong = filter_input(INPUT_POST, 'SoLuong', FILTER_VALIDATE_INT);

        if (!$maSP || !$soLuong || $soLuong <= 0) {
            $thongBao = 'Vui lòng chọn sản phẩm và số lượng hợp lệ.';
            $loaiThongBao = 'error';
        } else {

            $stmt = $pdo->prepare("
                SELECT MaSP, TenSP, MaSKU, GiaBan, SoLuongTon
                FROM SanPham
                WHERE MaSP = ? AND TrangThai = 1
            ");

            $stmt->execute([$maSP]);
            $sp = $stmt->fetch();

            if (!$sp) {
                $thongBao = 'Sản phẩm không tồn tại.';
                $loaiThongBao = 'error';
            } else {

                $soLuongMoi = $soLuong;

                if (isset($_SESSION['gio_hang'][$maSP])) {
                    $soLuongMoi += $_SESSION['gio_hang'][$maSP]['SoLuong'];
                }

                if ($soLuongMoi > $sp['SoLuongTon']) {
                    $thongBao = 'Số lượng vượt quá tồn kho.';
                    $loaiThongBao = 'error';
                } else {

                    $_SESSION['gio_hang'][$maSP] = [
                        'MaSP' => $sp['MaSP'],
                        'TenSP' => $sp['TenSP'],
                        'MaSKU' => $sp['MaSKU'],
                        'GiaBan' => $sp['GiaBan'],
                        'SoLuong' => $soLuongMoi,
                        'SoLuongTon' => $sp['SoLuongTon']
                    ];

                    $thongBao = 'Đã thêm sản phẩm vào giỏ hàng.';
                    $loaiThongBao = 'success';
                }
            }
        }
    }

    // XÓA SẢN PHẨM
    if ($action === 'xoa') {

        $maSP = $_POST['MaSP'] ?? '';

        unset($_SESSION['gio_hang'][$maSP]);

        $thongBao = 'Đã xóa sản phẩm khỏi giỏ hàng.';
        $loaiThongBao = 'success';
    }

    // XÓA TOÀN BỘ GIỎ HÀNG
    if ($action === 'xoa_het') {

        $_SESSION['gio_hang'] = [];

        $thongBao = 'Đã xóa toàn bộ giỏ hàng.';
        $loaiThongBao = 'success';
    }

    // THANH TOÁN
    if ($action === 'thanhtoan') {

        $maKHInput = $_POST['MaKH'] ?? '';
        $maKH = ($maKHInput === '') ? null : filter_var($maKHInput, FILTER_VALIDATE_INT);

        if (empty($_SESSION['gio_hang'])) {

            $thongBao = 'Giỏ hàng đang trống.';
            $loaiThongBao = 'error';

        } elseif ($maKHInput !== '' && !$maKH) {

            $thongBao = 'Khách hàng không hợp lệ.';
            $loaiThongBao = 'error';

        } else {

            try {

                $danhSachSP = [];

                foreach ($_SESSION['gio_hang'] as $sp) {
                    $danhSachSP[] = [
                        'MaSP' => (int)$sp['MaSP'],
                        'SoLuong' => (int)$sp['SoLuong']
                    ];
                }

                $json = json_encode($danhSachSP);

                $sql = "
                    SET NOCOUNT ON;
                    DECLARE @MaHD INT;

                    EXEC dbo.sp_TaoHoaDonNhieuSP
                        @MaKH = ?,
                        @MaNV = ?,
                        @DanhSachSP = ?,
                        @MaHDOut = @MaHD OUTPUT;

                    SELECT @MaHD AS MaHD;
                ";

                $stmt = $pdo->prepare($sql);

                $stmt->bindValue(1, $maKH, $maKH === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
                $stmt->bindValue(2, $maNV, PDO::PARAM_INT);
                $stmt->bindValue(3, $json, PDO::PARAM_STR);

                $stmt->execute();

                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $maHD = $result['MaHD'] ?? null;

                if ($maHD) {

                    $_SESSION['gio_hang'] = [];

                    $thongBao = 'Thanh toán thành công! Mã hóa đơn: ' . $maHD;
                    $loaiThongBao = 'success';

                    // Cập nhật tồn kho mới
                    $sanPhamList = $pdo->query($sqlSanPham)->fetchAll();

                } else {

                    $thongBao = 'Không lấy được mã hóa đơn.';
                    $loaiThongBao = 'error';
                }

            } catch (PDOException $e) {

                error_log("POS PAYMENT ERROR: " . $e->getMessage());

                $thongBao = 'Lỗi SQL: ' . $e->getMessage();
                $loaiThongBao = 'error';
            }
        }
    }
}

// Tính tổng tiền giỏ hàng
$tongTien = 0;

foreach ($_SESSION['gio_hang'] as $sp) {
    $tongTien += $sp['GiaBan'] * $sp['SoLuong'];
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>POS - Bán hàng</title>

<style>
* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    margin: 0;
    padding: 30px;
    background: #f3f4f6;
    color: #222;
}

.container {
    max-width: 950px;
    margin: auto;
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.08);
}

h1 {
    color: #2563eb;
}

.header-pos {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.btn-logout {
    display: inline-block;
    padding: 11px 16px;
    background: #dc2626;
    color: white;
    text-decoration: none;
    border-radius: 6px;
}

.btn-logout:hover {
    background: #b91c1c;
}

.form-group {
    margin-bottom: 18px;
}

label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
}

select, input {
    width: 100%;
    padding: 11px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 15px;
}

button {
    padding: 11px 16px;
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
}

button:hover {
    background: #1d4ed8;
}

.btn-delete {
    background: #dc2626;
}

.btn-delete:hover {
    background: #b91c1c;
}

.message {
    padding: 13px;
    margin-bottom: 20px;
    border-radius: 7px;
}

.success {
    background: #dcfce7;
    color: #166534;
}

.error {
    background: #fee2e2;
    color: #991b1b;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

th, td {
    padding: 12px;
    border-bottom: 1px solid #ddd;
    text-align: center;
}

th {
    background: #f3f4f6;
}

.total {
    font-size: 22px;
    font-weight: bold;
    color: #16a34a;
    margin: 20px 0;
}

.cart-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 15px;
}

@media (max-width: 600px) {
    body {
        padding: 10px;
    }

    .container {
        padding: 15px;
        overflow-x: auto;
    }
}
</style>
</head>

<body>
<div class="container">

<div class="header-pos">
    <h1>Hệ thống bán hàng POS</h1>

    <a href="../auth/logout.php" class="btn-logout"
       onclick="return confirm('Bạn có chắc muốn đăng xuất?')">
        Đăng xuất
    </a>
</div>

<p>
    Nhân viên:
    <strong><?= h($_SESSION['hoTen']) ?></strong>
    (MaND: <?= h($_SESSION['maND']) ?>)
</p>

<?php if ($thongBao !== ''): ?>
    <div class="message <?= h($loaiThongBao) ?>">
        <?= h($thongBao) ?>
    </div>
<?php endif; ?>

<h3>1. Chọn sản phẩm</h3>

<form method="POST">

    <input type="hidden" name="action" value="them">

    <div class="form-group">
        <label>Sản phẩm</label>

        <select name="MaSP" required>
            <option value="">-- Chọn sản phẩm --</option>

            <?php foreach ($sanPhamList as $sp): ?>
                <option value="<?= h($sp['MaSP']) ?>">
                    <?= h($sp['TenSP']) ?>
                    - <?= number_format($sp['GiaBan'], 0, ',', '.') ?>đ
                    (Tồn: <?= h($sp['SoLuongTon']) ?>)
                </option>
            <?php endforeach; ?>

        </select>
    </div>

    <div class="form-group">
        <label>Số lượng</label>
        <input type="number" name="SoLuong" min="1" value="1" required>
    </div>

    <button type="submit">THÊM VÀO GIỎ HÀNG</button>

</form>

<h3>2. Giỏ hàng</h3>

<table>
<thead>
<tr>
    <th>Sản phẩm</th>
    <th>Đơn giá</th>
    <th>Số lượng</th>
    <th>Thành tiền</th>
    <th>Xóa</th>
</tr>
</thead>

<tbody>

<?php if (empty($_SESSION['gio_hang'])): ?>

<tr>
    <td colspan="5">Giỏ hàng đang trống.</td>
</tr>

<?php else: ?>

<?php foreach ($_SESSION['gio_hang'] as $sp): ?>

<tr>
    <td><?= h($sp['TenSP']) ?></td>

    <td><?= number_format($sp['GiaBan'], 0, ',', '.') ?>đ</td>

    <td><?= h($sp['SoLuong']) ?></td>

    <td>
        <?= number_format($sp['GiaBan'] * $sp['SoLuong'], 0, ',', '.') ?>đ
    </td>

    <td>
        <form method="POST">
            <input type="hidden" name="action" value="xoa">
            <input type="hidden" name="MaSP" value="<?= h($sp['MaSP']) ?>">
            <button type="submit" class="btn-delete">Xóa</button>
        </form>
    </td>
</tr>

<?php endforeach; ?>

<?php endif; ?>

</tbody>
</table>

<div class="total">
    Tổng tiền:
    <?= number_format($tongTien, 0, ',', '.') ?>đ
</div>

<div class="cart-actions">

    <form method="POST">
        <input type="hidden" name="action" value="xoa_het">
        <button type="submit" class="btn-delete">
            XÓA GIỎ HÀNG
        </button>
    </form>

</div>

<hr>

<h3>3. Thanh toán</h3>

<form method="POST">

    <input type="hidden" name="action" value="thanhtoan">

    <div class="form-group">
        <label>Khách hàng</label>

        <select name="MaKH">
            <option value="">Khách hàng lẻ</option>

            <?php foreach ($khachHangList as $kh): ?>
                <option value="<?= h($kh['MaKH']) ?>">
                    <?= h($kh['HoTen']) ?>
                </option>
            <?php endforeach; ?>

        </select>
    </div>

    <button type="submit"
        <?= empty($_SESSION['gio_hang']) ? 'disabled' : '' ?>>
        XÁC NHẬN THANH TOÁN
    </button>

</form>

</div>
</body>
</html>
