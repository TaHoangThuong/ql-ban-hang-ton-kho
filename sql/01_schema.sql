
CREATE DATABASE QL_BanHang_TonKho;
GO
USE QL_BanHang_TonKho;
GO

-- 1. Vai trò phân quyền (RBAC: ADMIN, SALES, WAREHOUSE)
CREATE TABLE VaiTro (
    MaVaiTro    INT IDENTITY(1,1) PRIMARY KEY,
    MaCode      VARCHAR(20)   NOT NULL UNIQUE,
    TenVaiTro   NVARCHAR(100) NOT NULL UNIQUE
);

-- 2. Người dùng
CREATE TABLE NguoiDung (
    MaND         INT IDENTITY(1,1) PRIMARY KEY,
    TenDangNhap  VARCHAR(50)   NOT NULL UNIQUE,
    MatKhauHash  VARCHAR(255)  NOT NULL,
    HoTen        NVARCHAR(120) NOT NULL,
    LuongCoBan   DECIMAL(18,2) NOT NULL DEFAULT 0 CHECK (LuongCoBan >= 0),
    MaVaiTro     INT           NOT NULL REFERENCES VaiTro(MaVaiTro),
    SqlLoginName SYSNAME       NULL, -- map user web sang login SQL Server
    TrangThai    BIT           NOT NULL DEFAULT 1
);

-- 3. Danh mục sản phẩm
CREATE TABLE DanhMuc (
    MaDM      INT IDENTITY(1,1) PRIMARY KEY,
    TenDM     NVARCHAR(120) NOT NULL UNIQUE,
    TrangThai BIT           NOT NULL DEFAULT 1
);

-- 4. Sản phẩm 
CREATE TABLE SanPham (
    MaSP        INT IDENTITY(1,1) PRIMARY KEY,
    MaDM        INT           NOT NULL REFERENCES DanhMuc(MaDM),
    MaSKU       VARCHAR(40)   NOT NULL UNIQUE,
    TenSP       NVARCHAR(180) NOT NULL,
    GiaVon      DECIMAL(18,2) NOT NULL DEFAULT 0 CHECK (GiaVon >= 0),
    GiaBan      DECIMAL(18,2) NOT NULL DEFAULT 0 CHECK (GiaBan >= 0),
    SoLuongTon  INT           NOT NULL DEFAULT 0 CHECK (SoLuongTon >= 0),
    TrangThai   BIT           NOT NULL DEFAULT 1
);

-- 5. Khách hàng
CREATE TABLE KhachHang (
    MaKH        INT IDENTITY(1,1) PRIMARY KEY,
    HoTen       NVARCHAR(120) NOT NULL,
    HangKhach   VARCHAR(20)   NOT NULL DEFAULT 'THUONG'
                CHECK (HangKhach IN ('THUONG', 'BAC', 'VANG', 'VIP')),
    CongNo      DECIMAL(18,2) NOT NULL DEFAULT 0 CHECK (CongNo >= 0)
);

-- 6. Hóa đơn bán hàng
CREATE TABLE HoaDon (
    MaHD        INT IDENTITY(1,1) PRIMARY KEY,
    MaKH        INT           NULL REFERENCES KhachHang(MaKH),
    MaNV        INT           NOT NULL REFERENCES NguoiDung(MaND),
    NgayLap     DATETIME      NOT NULL DEFAULT GETDATE(),
    TongTien    DECIMAL(18,2) NOT NULL DEFAULT 0 CHECK (TongTien >= 0),
    TrangThai   VARCHAR(20)   NOT NULL DEFAULT 'HOAN_TAT'
                CHECK (TrangThai IN ('NHAP', 'HOAN_TAT', 'DA_HUY'))
);

-- 7. Chi tiết hóa đơn (khóa chính kép tránh trùng 1 SP trong cùng 1 hóa đơn)
CREATE TABLE ChiTietHoaDon (
    MaHD        INT           NOT NULL REFERENCES HoaDon(MaHD),
    MaSP        INT           NOT NULL REFERENCES SanPham(MaSP),
    SoLuong     INT           NOT NULL CHECK (SoLuong > 0),
    DonGia      DECIMAL(18,2) NOT NULL CHECK (DonGia >= 0),
    PRIMARY KEY (MaHD, MaSP)
);

-- 8. Phiếu nhập kho
CREATE TABLE PhieuNhap (
    MaPN        INT IDENTITY(1,1) PRIMARY KEY,
    MaNV        INT           NOT NULL REFERENCES NguoiDung(MaND),
    NhaCungCap  NVARCHAR(150) NOT NULL,
    NgayNhap    DATETIME      NOT NULL DEFAULT GETDATE(),
    TongTien    DECIMAL(18,2) NOT NULL DEFAULT 0 CHECK (TongTien >= 0)
);

-- 9. Chi tiết phiếu nhập
CREATE TABLE ChiTietPhieuNhap (
    MaPN        INT           NOT NULL REFERENCES PhieuNhap(MaPN),
    MaSP        INT           NOT NULL REFERENCES SanPham(MaSP),
    SoLuong     INT           NOT NULL CHECK (SoLuong > 0),
    DonGiaNhap  DECIMAL(18,2) NOT NULL CHECK (DonGiaNhap >= 0),
    PRIMARY KEY (MaPN, MaSP)
);

-- 10. Nhật ký kiểm toán
CREATE TABLE AuditLog (
    MaLog       BIGINT IDENTITY(1,1) PRIMARY KEY,
    ThoiGian    DATETIME       NOT NULL DEFAULT GETDATE(),
    SqlUser     SYSNAME        NOT NULL DEFAULT SUSER_SNAME(),
    DoiTuong    NVARCHAR(120)  NOT NULL,
    HanhDong    VARCHAR(30)    NOT NULL,
    GiaTriCu    NVARCHAR(MAX)  NULL,
    GiaTriMoi   NVARCHAR(MAX)  NULL
);