USE QL_BanHang_TonKho;
GO

-- 1. VIEW: Danh sach san pham dang kinh doanh
CREATE OR ALTER VIEW vw_SanPham_CongKhai
AS
SELECT
    sp.MaSP,
    sp.MaSKU,
    sp.TenSP,
    dm.TenDM,
    sp.GiaBan,
    sp.SoLuongTon
FROM SanPham sp
JOIN DanhMuc dm ON sp.MaDM = dm.MaDM
WHERE sp.TrangThai = 1
  AND dm.TrangThai = 1;
GO

-- 2. VIEW: Doanh thu theo ngay
CREATE OR ALTER VIEW vw_DoanhThuTheoNgay
AS
SELECT
    CAST(NgayLap AS DATE) AS Ngay,
    COUNT(MaHD) AS SoHoaDon,
    SUM(TongTien) AS TongDoanhThu
FROM HoaDon
WHERE TrangThai = 'HOAN_TAT'
GROUP BY CAST(NgayLap AS DATE);
GO

-- 3. FUNCTION: Tinh tong tien hoa don
CREATE OR ALTER FUNCTION fn_TinhTongTienDon
(
    @MaHD INT
)
RETURNS DECIMAL(18,2)
AS
BEGIN
    DECLARE @TongTien DECIMAL(18,2);

    SELECT @TongTien = SUM(SoLuong * DonGia)
    FROM ChiTietHoaDon
    WHERE MaHD = @MaHD;

    RETURN ISNULL(@TongTien, 0);
END;
GO

-- 4. FUNCTION: Kiem tra ton kho
CREATE OR ALTER FUNCTION fn_KiemTraTonKho
(
    @MaSP INT,
    @SoLuongCan INT
)
RETURNS BIT
AS
BEGIN
    DECLARE @KetQua BIT = 0;

    IF EXISTS
    (
        SELECT 1
        FROM SanPham
        WHERE MaSP = @MaSP
          AND TrangThai = 1
          AND SoLuongTon >= @SoLuongCan
          AND @SoLuongCan > 0
    )
    BEGIN
        SET @KetQua = 1;
    END;

    RETURN @KetQua;
END;
GO
