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
        DECLARE @GiaBan     DECIMAL(18,2);

        -- Khóa dòng sản phẩm để chống bán âm khi nhiều nhân viên tạo đơn cùng lúc
        SELECT @TonHienTai = SoLuongTon, @GiaBan = GiaBan
        FROM SanPham WITH (UPDLOCK, HOLDLOCK)
        WHERE MaSP = @MaSP AND TrangThai = 1;

        IF @TonHienTai IS NULL
            THROW 50002, N'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.', 1;

        IF @TonHienTai < @SoLuong
            THROW 50003, N'Không đủ tồn kho để xuất bán!', 1;

        DECLARE @TongTien DECIMAL(18,2) = @GiaBan * @SoLuong;

        -- 1. Tạo hóa đơn
        INSERT INTO HoaDon (MaKH, MaNV, NgayLap, TongTien, TrangThai)
        VALUES (@MaKH, @MaNV, GETDATE(), @TongTien, 'HOAN_TAT');

        SET @MaHDOut = SCOPE_IDENTITY();

        -- 2. Thêm chi tiết hóa đơn
        INSERT INTO ChiTietHoaDon (MaHD, MaSP, SoLuong, DonGia)
        VALUES (@MaHDOut, @MaSP, @SoLuong, @GiaBan);

        -- 3. Trừ tồn kho
        UPDATE SanPham
        SET SoLuongTon = SoLuongTon - @SoLuong
        WHERE MaSP = @MaSP;

        COMMIT TRAN;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0
            ROLLBACK TRAN;

        DECLARE @ErrMsg   NVARCHAR(4000) = ERROR_MESSAGE();
        DECLARE @ErrState INT            = ERROR_STATE();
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

        IF NOT EXISTS (SELECT 1 FROM SanPham WITH (UPDLOCK, HOLDLOCK) WHERE MaSP = @MaSP)
            THROW 50012, N'Sản phẩm không tồn tại.', 1;

        DECLARE @TongTien DECIMAL(18,2) = @DonGiaNhap * @SoLuong;

        -- 1. Tạo phiếu nhập
        INSERT INTO PhieuNhap (MaNV, NhaCungCap, NgayNhap, TongTien)
        VALUES (@MaNV, @NhaCungCap, GETDATE(), @TongTien);

        SET @MaPNOut = SCOPE_IDENTITY();

        -- 2. Thêm chi tiết phiếu nhập
        INSERT INTO ChiTietPhieuNhap (MaPN, MaSP, SoLuong, DonGiaNhap)
        VALUES (@MaPNOut, @MaSP, @SoLuong, @DonGiaNhap);

        -- 3. Cộng tồn kho và cập nhật giá vốn mới
        UPDATE SanPham
        SET SoLuongTon = SoLuongTon + @SoLuong,
            GiaVon     = @DonGiaNhap
        WHERE MaSP = @MaSP;

        COMMIT TRAN;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0
            ROLLBACK TRAN;

        DECLARE @ErrMsg   NVARCHAR(4000) = ERROR_MESSAGE();
        DECLARE @ErrState INT            = ERROR_STATE();
        THROW 50010, @ErrMsg, @ErrState;
    END CATCH
END;
GO