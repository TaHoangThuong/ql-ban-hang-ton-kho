# Ma trận phân quyền — Hệ thống Quản lý bán hàng & tồn kho mini

- **Cơ sở dữ liệu:** `QL_BanHang_TonKho`
- **Các vai trò (DB Roles):** `role_admin`, `role_sales`, `role_warehouse`
- **Nguyên tắc bảo mật:** Không dùng tài khoản `sa` cho ứng dụng PHP; chặn `SELECT/INSERT/UPDATE/DELETE` trực tiếp trên bảng gốc cho `role_sales` và `role_warehouse`; ẩn cột nhạy cảm (`GiaVon`, `LuongCoBan`) bằng View / `DENY`.

## Bảng ma trận phân quyền (Role × Đối tượng)

| Đối tượng / Cột                  |    `role_admin`     | `role_sales` (Bán hàng)  | `role_warehouse` (Thủ kho) | Ghi chú vấn đáp                      |
| :------------------------------- | :-----------------: | :----------------------: | :------------------------: | :----------------------------------- |
| `VaiTro`, `DanhMuc`, `KhachHang` | Full (qua quản trị) | `SELECT` (hoặc qua View) |          `SELECT`          | Tránh sửa danh mục/vai trò tùy tiện  |
| `NguoiDung` (bảng gốc)           |        Full         |          `DENY`          |           `DENY`           | Chặn lộ mật khẩu/thông tin nhân sự   |
| `NguoiDung.LuongCoBan`           |      Có quyền       |          `DENY`          |           `DENY`           | Cột nhạy cảm dùng test lỗi truy cập  |
| `SanPham` (bảng gốc)             |        Full         |          `DENY`          |           `DENY`           | Bắt buộc đi qua View/SP              |
| `SanPham.GiaVon`                 |      Có quyền       |          `DENY`          |      Qua SP nhập kho       | Ẩn giá vốn khỏi nhân viên bán hàng   |
| `HoaDon`, `ChiTietHoaDon`        |        Full         |    Qua `sp_TaoHoaDon`    |           `DENY`           | Không tự ý sửa/xóa hóa đơn trực tiếp |
| `PhieuNhap`, `ChiTietPhieuNhap`  |        Full         |          `DENY`          |      Qua `sp_NhapKho`      | Chỉ thủ kho mới nhập hàng            |
| `AuditLog`                       |      `SELECT`       |          `DENY`          |           `DENY`           | Nhật ký kiểm toán chỉ Admin xem      |
| `vw_SanPham_CongKhai`            |      `SELECT`       |         `SELECT`         |          `SELECT`          | Ẩn `GiaVon`, chỉ hiện thông tin bán  |
| `vw_DoanhThuTheoNgay`            |      `SELECT`       |  `DENY` (hoặc giới hạn)  |           `DENY`           | Báo cáo doanh thu cho quản trị       |
| `fn_TinhTongTienDon`             |      `EXECUTE`      |        `EXECUTE`         |             —              | Tính tổng tiền đơn                   |
| `fn_KiemTraTonKho`               |      `EXECUTE`      |        `EXECUTE`         |         `EXECUTE`          | Kiểm tra tồn kho                     |
| `sp_TaoHoaDon` (Transaction)     |      `EXECUTE`      |        `EXECUTE`         |           `DENY`           | Lập hóa đơn + trừ kho có rollback    |
| `sp_NhapKho` (Transaction)       |      `EXECUTE`      |          `DENY`          |         `EXECUTE`          | Nhập kho + cộng tồn có rollback      |
| `trg_GhiLog_GiaSanPham`          |    Tự kích hoạt     |       Tự kích hoạt       |        Tự kích hoạt        | Ghi log khi đổi giá sản phẩm         |
