USE QL_BanHang_TonKho;
GO

-- 1. VaiTro (3 dòng - đúng RBAC: ADMIN, SALES, WAREHOUSE)
INSERT INTO VaiTro (MaCode, TenVaiTro) VALUES
('ADMIN',     N'Quản trị viên'),
('SALES',     N'Nhân viên bán hàng'),
('WAREHOUSE', N'Nhân viên kho');

-- 2. NguoiDung (5 dòng)
INSERT INTO NguoiDung (TenDangNhap, MatKhauHash, HoTen, LuongCoBan, MaVaiTro, SqlLoginName, TrangThai) VALUES
('admin01', 'HASH_ADMIN',  N'Nguyễn Văn Quản',  15000000, 1, 'login_admin',     1),
('sales01', 'HASH_SALES1', N'Trần Thị Bán',      8000000, 2, 'login_sales',     1),
('sales02', 'HASH_SALES2', N'Lê Văn Chào',       8000000, 2, NULL,              1),
('wh01',    'HASH_WH1',    N'Phạm Văn Kho',      9000000, 3, 'login_warehouse', 1),
('wh02',    'HASH_WH2',    N'Hoàng Thị Nhập',    9000000, 3, NULL,              0);

-- 3. DanhMuc (5 dòng)
INSERT INTO DanhMuc (TenDM, TrangThai) VALUES
(N'Nước giải khát', 1),
(N'Bánh kẹo',       1),
(N'Gia vị',         1),
(N'Đồ gia dụng',    1),
(N'Sữa & chế phẩm', 1);

-- 4. SanPham (8 dòng - SP 7 tồn = 2 và SP 8 tồn = 0 để test rollback)
INSERT INTO SanPham (MaDM, MaSKU, TenSP, GiaVon, GiaBan, SoLuongTon, TrangThai) VALUES
(1, 'SP001', N'Coca Cola 330ml',          7000,  10000, 100, 1),
(1, 'SP002', N'Sting Dâu 330ml',          8000,  12000,  50, 1),
(2, 'SP003', N'Oreo Socola',             12000,  18000,  40, 1),
(3, 'SP004', N'Nước mắm Nam Ngư',        28000,  38000,  30, 1),
(4, 'SP005', N'Khăn giấy Pulppy',        15000,  22000,  25, 1),
(5, 'SP006', N'Sữa tươi TH True Milk 1L',26000,  35000,  20, 1),
(2, 'SP007', N'Snack Lay''s (Sắp hết)',   9000,  15000,   2, 1),
(1, 'SP008', N'Red Bull (Hết hàng)',     11000,  15000,   0, 1);

-- 5. KhachHang (5 dòng - đúng CHECK HangKhach: THUONG, BAC, VANG, VIP)
INSERT INTO KhachHang (HoTen, HangKhach, CongNo) VALUES
(N'Khách lẻ',         'THUONG', 0),
(N'Nguyễn Minh Anh',  'BAC',    0),
(N'Trần Đức Bo',      'VANG',   500000),
(N'Lê Hoàng Nam',     'VIP',    0),
(N'Phạm Thu Hà',      'THUONG', 120000);

-- 6. HoaDon & ChiTietHoaDon (2 hóa đơn mẫu)
INSERT INTO HoaDon (MaKH, MaNV, NgayLap, TongTien, TrangThai) VALUES
(2, 2, DATEADD(DAY, -3, GETDATE()), 56000, 'HOAN_TAT'),
(3, 3, DATEADD(DAY, -1, GETDATE()), 70000, 'HOAN_TAT');

INSERT INTO ChiTietHoaDon (MaHD, MaSP, SoLuong, DonGia) VALUES
(1, 1, 2, 10000),
(1, 3, 2, 18000),
(2, 6, 2, 35000);

-- 7. PhieuNhap & ChiTietPhieuNhap (2 phiếu nhập mẫu)
INSERT INTO PhieuNhap (MaNV, NhaCungCap, NgayNhap, TongTien) VALUES
(4, N'Công ty TNHH Nước Giải Khát ABC', DATEADD(DAY, -10, GETDATE()), 1100000),
(4, N'Nhà phân phối Thực Phẩm Minh Phát', DATEADD(DAY, -7, GETDATE()), 1320000);

INSERT INTO ChiTietPhieuNhap (MaPN, MaSP, SoLuong, DonGiaNhap) VALUES
(1, 1, 100,  7000),
(1, 2,  50,  8000),
(2, 3,  40, 12000),
(2, 4,  30, 28000);

-- 8. AuditLog (1 dòng mẫu khởi tạo)
INSERT INTO AuditLog (DoiTuong, HanhDong, GiaTriCu, GiaTriMoi) VALUES
(N'System', 'INIT', NULL, N'Khởi tạo dữ liệu mẫu bởi TV2');
GO