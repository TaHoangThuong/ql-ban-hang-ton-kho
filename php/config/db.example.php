<?php
// php/config/db.example.php
// Hướng dẫn: Copy file này thành db.local.php và điền thông tin SQL Server cục bộ.
// KHÔNG commit file db.local.php lên GitHub!

const DB_SERVER = 'DGM\\MSSQLSERVER01';
const DB_NAME   = 'QL_BanHang_TonKho';

const DB_ACCOUNTS = [
    // Tài khoản tối thiểu dùng lúc xác thực đăng nhập (chỉ SELECT NguoiDung/VaiTro)
    'auth' => [
        'user' => 'login_auth',
        'pass' => 'YOUR_AUTH_PASSWORD',
    ],
    'admin' => [
        'user' => 'login_admin',
        'pass' => 'YOUR_ADMIN_PASSWORD',
    ],
    'sales' => [
        'user' => 'login_sales',
        'pass' => 'YOUR_SALES_PASSWORD',
    ],
    'warehouse' => [
        'user' => 'login_warehouse',
        'pass' => 'YOUR_WAREHOUSE_PASSWORD',
    ],
];

function getDbConnection(string $role): PDO {
    if (!isset(DB_ACCOUNTS[$role])) {
        throw new InvalidArgumentException("Vai trò kết nối không hợp lệ: $role");
    }

    $cred = DB_ACCOUNTS[$role];
    $dsn  = "sqlsrv:Server=" . DB_SERVER . ";Database=" . DB_NAME . ";TrustServerCertificate=1";

    return new PDO($dsn, $cred['user'], $cred['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}