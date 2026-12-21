sql
USE QL_BanHang_TonKho;
GO

-- ==========================================================
-- 1. sp_TaoHoaDon: Bán hàng & trừ tồn kho (Transaction + UPDLOCK)
-- ==========================================================
CREATE OR ALTER PROCEDURE sp_TaoHoaDon
    @MaKH     INT = NULL,
    @MaNV     INT,
    @MaSP     INT,
    @SoLuong  INT,
    @MaHDOut  INT OUTPUT
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;

    IF @SoLuong <= 0
        THROW 50001, N'Số lượng bán phải lớn hơn 0.', 1;

    BEGIN TRY
        BEGIN TRAN;

        DECLARE @TonHienTai INT;
        DECLARE @GiaBan DECIMAL(18,2);

        SELECT @TonHienTai = SoLuongTon, @GiaBan = GiaBan
        FROM SanPham WITH (UPDLOCK, HOLDLOCK)
        WHERE MaSP = @MaSP AND TrangThai = 1;

        IF @TonHienTai IS NULL
            THROW 50002, N'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.', 1;

        IF @TonHienTai < @SoLuong
            THROW 50003, N'Không đủ tồn kho để xuất bán!', 1;

        DECLARE @TongTien DECIMAL(18,2) = @GiaBan * @SoLuong;

        INSERT INTO HoaDon (MaKH, MaNV, NgayLap, TongTien, TrangThai)
        VALUES (@MaKH, @MaNV, GETDATE(), @TongTien, 'HOAN_TAT');

        SET @MaHDOut = SCOPE_IDENTITY();

        INSERT INTO ChiTietHoaDon (MaHD, MaSP, SoLuong, DonGia)
        VALUES (@MaHDOut, @MaSP, @SoLuong, @GiaBan);

        UPDATE SanPham
        SET SoLuongTon = SoLuongTon - @SoLuong
        WHERE MaSP = @MaSP;

        COMMIT TRAN;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0
            ROLLBACK TRAN;

        DECLARE @ErrMsg NVARCHAR(4000) = ERROR_MESSAGE();
        DECLARE @ErrState INT = ERROR_STATE();
        THROW 50000, @ErrMsg, @ErrState;
    END CATCH
END;
GO

-- ==========================================================
-- 2. sp_NhapKho: Nhập hàng & cộng tồn kho (Transaction + UPDLOCK)
-- ==========================================================
CREATE OR ALTER PROCEDURE sp_NhapKho
    @MaNV        INT,
    @NhaCungCap  NVARCHAR(150),
    @MaSP        INT,
    @SoLuong     INT,
    @DonGiaNhap  DECIMAL(18,2),
    @MaPNOut     INT OUTPUT
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;

    IF @SoLuong <= 0 OR @DonGiaNhap < 0
        THROW 50011, N'Số lượng nhập phải > 0 và đơn giá nhập không được âm.', 1;

    BEGIN TRY
        BEGIN TRAN;

        IF NOT EXISTS (
            SELECT 1 FROM SanPham WITH (UPDLOCK, HOLDLOCK)
            WHERE MaSP = @MaSP
        )
            THROW 50012, N'Sản phẩm không tồn tại.', 1;

        DECLARE @TongTien DECIMAL(18,2) = @DonGiaNhap * @SoLuong;

        INSERT INTO PhieuNhap (MaNV, NhaCungCap, NgayNhap, TongTien)
        VALUES (@MaNV, @NhaCungCap, GETDATE(), @TongTien);

        SET @MaPNOut = SCOPE_IDENTITY();

        INSERT INTO ChiTietPhieuNhap (MaPN, MaSP, SoLuong, DonGiaNhap)
        VALUES (@MaPNOut, @MaSP, @SoLuong, @DonGiaNhap);

        UPDATE SanPham
        SET SoLuongTon = SoLuongTon + @SoLuong,
            GiaVon = @DonGiaNhap
        WHERE MaSP = @MaSP;

        COMMIT TRAN;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0
            ROLLBACK TRAN;

        DECLARE @ErrMsg NVARCHAR(4000) = ERROR_MESSAGE();
        DECLARE @ErrState INT = ERROR_STATE();
        THROW 50010, @ErrMsg, @ErrState;
    END CATCH
END;
GO

-- ==========================================================
-- 3. sp_TaoHoaDonNhieuSP: Bán nhiều sản phẩm trong một hóa đơn
-- ==========================================================
CREATE OR ALTER PROCEDURE sp_TaoHoaDonNhieuSP
    @MaKH INT = NULL,
    @MaNV INT,
    @DanhSachSP NVARCHAR(MAX),
    @MaHDOut INT OUTPUT
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;

    BEGIN TRY
        BEGIN TRAN;

        -- Lưu danh sách sản phẩm trong giỏ hàng
        DECLARE @ChiTiet TABLE (
            MaSP INT PRIMARY KEY,
            SoLuong INT NOT NULL
        );

        INSERT INTO @ChiTiet (MaSP, SoLuong)
        SELECT MaSP, SoLuong
        FROM OPENJSON(@DanhSachSP)
        WITH (
            MaSP INT '$.MaSP',
            SoLuong INT '$.SoLuong'
        );

        -- Kiểm tra giỏ hàng
        IF NOT EXISTS (SELECT 1 FROM @ChiTiet)
            THROW 50020, N'Giỏ hàng đang trống.', 1;

        IF EXISTS (SELECT 1 FROM @ChiTiet WHERE SoLuong <= 0)
            THROW 50021, N'Số lượng phải lớn hơn 0.', 1;

        -- Khóa và kiểm tra sản phẩm, tồn kho
        IF EXISTS (
            SELECT 1
            FROM @ChiTiet c
            LEFT JOIN SanPham sp WITH (UPDLOCK, HOLDLOCK)
                ON sp.MaSP = c.MaSP AND sp.TrangThai = 1
            WHERE sp.MaSP IS NULL
               OR sp.SoLuongTon < c.SoLuong
        )
            THROW 50022, N'Sản phẩm không tồn tại hoặc không đủ tồn kho.', 1;

        -- Tính tổng tiền hóa đơn
        DECLARE @TongTien DECIMAL(18,2);

        SELECT @TongTien = SUM(c.SoLuong * sp.GiaBan)
        FROM @ChiTiet c
        JOIN SanPham sp ON sp.MaSP = c.MaSP;

        -- Tạo hóa đơn
        INSERT INTO HoaDon (MaKH, MaNV, NgayLap, TongTien, TrangThai)
        VALUES (@MaKH, @MaNV, GETDATE(), @TongTien, 'HOAN_TAT');

        SET @MaHDOut = SCOPE_IDENTITY();

        -- Thêm chi tiết hóa đơn
        INSERT INTO ChiTietHoaDon (MaHD, MaSP, SoLuong, DonGia)
        SELECT @MaHDOut, c.MaSP, c.SoLuong, sp.GiaBan
        FROM @ChiTiet c
        JOIN SanPham sp ON sp.MaSP = c.MaSP;

        -- Trừ tồn kho tất cả sản phẩm
        UPDATE sp
        SET sp.SoLuongTon = sp.SoLuongTon - c.SoLuong
        FROM SanPham sp
        JOIN @ChiTiet c ON c.MaSP = sp.MaSP;

        COMMIT TRAN;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0
            ROLLBACK TRAN;

        THROW;
    END CATCH
END;
GO