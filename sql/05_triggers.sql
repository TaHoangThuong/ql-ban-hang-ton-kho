USE QL_BanHang_TonKho;
GO

-- Ghi lại mọi thay đổi thực tế của giá vốn hoặc giá bán.
CREATE OR ALTER TRIGGER dbo.trg_GhiLog_GiaSanPham
ON dbo.SanPham
AFTER UPDATE
AS
BEGIN
    SET NOCOUNT ON;

    INSERT INTO dbo.AuditLog (DoiTuong, HanhDong, GiaTriCu, GiaTriMoi)
    SELECT
        CONCAT(N'SanPham.MaSP=', i.MaSP),
        'UPDATE_PRICE',
        CONCAT(N'GiaVon=', CONVERT(NVARCHAR(50), d.GiaVon),
               N'; GiaBan=', CONVERT(NVARCHAR(50), d.GiaBan)),
        CONCAT(N'GiaVon=', CONVERT(NVARCHAR(50), i.GiaVon),
               N'; GiaBan=', CONVERT(NVARCHAR(50), i.GiaBan))
    FROM inserted AS i
    INNER JOIN deleted AS d ON d.MaSP = i.MaSP
    WHERE i.GiaVon <> d.GiaVon
       OR i.GiaBan <> d.GiaBan;
END;
GO

-- Bảng SanPham đã có CHECK (SoLuongTon >= 0); trigger này bổ sung thông báo
-- nghiệp vụ rõ ràng nếu ràng buộc CHECK bị vô hiệu hóa khi bảo trì dữ liệu.
CREATE OR ALTER TRIGGER dbo.trg_KiemTraTonKhoKhongAm
ON dbo.SanPham
AFTER INSERT, UPDATE
AS
BEGIN
    SET NOCOUNT ON;

    IF EXISTS (SELECT 1 FROM inserted WHERE SoLuongTon < 0)
        THROW 50021, N'Số lượng tồn kho không được âm.', 1;
END;
GO