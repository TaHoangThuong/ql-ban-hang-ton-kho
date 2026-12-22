USE QL_BanHang_TonKho;
GO

-- ==========================================================
-- 1. Tạo Database Roles (RBAC)
-- ==========================================================
IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'role_admin' AND type = 'R')
    CREATE ROLE role_admin;
IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'role_sales' AND type = 'R')
    CREATE ROLE role_sales;
IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'role_warehouse' AND type = 'R')
    CREATE ROLE role_warehouse;
GO

-- ==========================================================
-- 2. Tạo SQL Logins & Users (khớp NguoiDung.SqlLoginName)
--    Đổi mật khẩu mạnh trước khi chạy thật / demo.
-- ==========================================================
IF SUSER_ID(N'login_admin') IS NULL
    CREATE LOGIN login_admin WITH PASSWORD = N'ChangeMe_Admin@123', CHECK_POLICY = ON;
IF SUSER_ID(N'login_sales') IS NULL
    CREATE LOGIN login_sales WITH PASSWORD = N'ChangeMe_Sales@123', CHECK_POLICY = ON;
IF SUSER_ID(N'login_warehouse') IS NULL
    CREATE LOGIN login_warehouse WITH PASSWORD = N'ChangeMe_WH@123', CHECK_POLICY = ON;
GO

IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'user_admin' AND type = 'S')
    CREATE USER user_admin FOR LOGIN login_admin;
IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'user_sales' AND type = 'S')
    CREATE USER user_sales FOR LOGIN login_sales;
IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'user_warehouse' AND type = 'S')
    CREATE USER user_warehouse FOR LOGIN login_warehouse;
GO

ALTER ROLE role_admin ADD MEMBER user_admin;
ALTER ROLE role_sales ADD MEMBER user_sales;
ALTER ROLE role_warehouse ADD MEMBER user_warehouse;
GO

-- ==========================================================
-- 3. Quyền cho ADMIN
-- ==========================================================
GRANT CONTROL ON DATABASE::QL_BanHang_TonKho TO role_admin;
GO

-- ==========================================================
-- 4. Chặn truy cập trực tiếp bảng gốc cho SALES & WAREHOUSE
-- ==========================================================
DENY SELECT, INSERT, UPDATE, DELETE ON dbo.NguoiDung TO role_sales, role_warehouse;
DENY SELECT, INSERT, UPDATE, DELETE ON dbo.SanPham TO role_sales, role_warehouse;
DENY SELECT, INSERT, UPDATE, DELETE ON dbo.AuditLog TO role_sales, role_warehouse;

DENY INSERT, UPDATE, DELETE ON dbo.VaiTro TO role_sales, role_warehouse;
DENY INSERT, UPDATE, DELETE ON dbo.DanhMuc TO role_sales, role_warehouse;

DENY SELECT, INSERT, UPDATE, DELETE ON dbo.HoaDon TO role_warehouse;
DENY SELECT, INSERT, UPDATE, DELETE ON dbo.ChiTietHoaDon TO role_warehouse;

DENY SELECT, INSERT, UPDATE, DELETE ON dbo.PhieuNhap TO role_sales;
DENY SELECT, INSERT, UPDATE, DELETE ON dbo.ChiTietPhieuNhap TO role_sales;
GO

-- ==========================================================
-- 5. Quyền đọc danh mục tối thiểu & gọi Stored Procedures
-- ==========================================================
GRANT SELECT ON dbo.VaiTro TO role_sales, role_warehouse;
GRANT SELECT ON dbo.DanhMuc TO role_sales, role_warehouse;
GRANT SELECT ON dbo.KhachHang TO role_sales;

GRANT EXECUTE ON dbo.sp_TaoHoaDon TO role_sales;
GRANT EXECUTE ON dbo.sp_NhapKho TO role_warehouse;
GO

-- ==========================================================
-- 6. Quyền cho View / Function (từ 03_views_functions.sql)
-- ==========================================================
IF OBJECT_ID(N'dbo.vw_SanPham_CongKhai', N'V') IS NOT NULL
BEGIN
    GRANT SELECT ON dbo.vw_SanPham_CongKhai TO role_sales, role_warehouse;
END;

IF OBJECT_ID(N'dbo.vw_DoanhThuTheoNgay', N'V') IS NOT NULL
BEGIN
    GRANT SELECT ON dbo.vw_DoanhThuTheoNgay TO role_admin;
END;

IF OBJECT_ID(N'dbo.fn_TinhTongTienDon', N'FN') IS NOT NULL
BEGIN
    GRANT EXECUTE ON dbo.fn_TinhTongTienDon TO role_sales;
END;

IF OBJECT_ID(N'dbo.fn_KiemTraTonKho', N'FN') IS NOT NULL
BEGIN
    GRANT EXECUTE ON dbo.fn_KiemTraTonKho TO role_sales, role_warehouse;
END;
GO