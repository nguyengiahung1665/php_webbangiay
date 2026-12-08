# Báo cáo chạy lại TestSprite SneakerShop

Ngày 26/11/2026. Workspace `C:\laragon\www\LTMNM_WebBanGiay-main`.

**G01 bị chặn trước khi runner TestSprite khởi chạy.** CLI 0.18.0 trả `EPERM` và mã thoát 1 cho `auth status` và `project list`. Không có Run ID, screenshot, video, console hay network log từ TestSprite.

| Trạng thái | Số testcase |
| --- | ---: |
| Đạt | 0 |
| Không đạt | 0 |
| Bị chặn | 1 |
| Chưa chạy | 53 |
| Tổng | 54 |

Giữ 23 mã từ lần trước và thêm 31 ca dựa trên 116 tuyến Laravel, controller, Blade và suite QA hiện có. Phạm vi bổ sung gồm quyền sở hữu giữa hai khách, avatar, tìm ảnh, chức năng quản trị, dịch vụ thông báo và tính toàn vẹn MySQL. Các ca sau G01 chờ kết quả TestSprite. Các ca đồng thời và rollback dự kiến chạy bằng Laravel Feature Tests hoặc hai kết nối QA. [CSV testcase](Ket-qua-testcase.csv) · [Excel testcase](TESTCASE_TESTSPRITE_SNEAKERSHOP.xlsx)

## Tiền kiểm mới

| Kiểm tra | Quan sát |
| --- | --- |
| PHP | PHP 8.3.30. |
| MySQL QA | Schema `sneakershop_upgrade_http` tại `127.0.0.1:3307`, datadir riêng `qa/mysql-data`. |
| Tài khoản | Khách A, khách B và quản trị viên QA hiện hữu, đúng vai trò và mở khóa. Mật khẩu fixture khớp khi kiểm hash tại chỗ. |
| Dữ liệu | Có 10 hàng chỉ mục ảnh. Chuyển khoản QA đã bật, có BIN mô phỏng. |
| Laravel và asset | `/`, `/up`, CSS, JavaScript và JPEG mẫu trả 200 ở 8000 và 8205. |
| Origin QA | Một sản phẩm có trong MySQL QA trả 404 ở 8000, còn 8205 trả 200 và đúng tên mô phỏng. Cổng 8000 chưa xác minh khớp QA. |
| Tunnel | Chưa mở. Chờ xác thực và chọn origin QA. |

Yêu cầu chỉ chạy hai lệnh xác thực ngoài sandbox đã bị từ chối vì chính sách phiên đặt `sandbox_approval=false`. Phép thử Windows và Node trong cùng sandbox đều bị từ chối khi mở hồ sơ. Cần đối chứng trong PowerShell thường để phân biệt quyền Windows với sandbox. Điểm tiếp tục là xác thực, chọn origin QA, kiểm credit và chạy duy nhất G01. [Bằng chứng và cách tiếp tục](Bang-chung-TestSprite.md) · [Hai blocker](Danh-sach-loi.csv)

Các yêu cầu tới website trong bước tiền kiểm là GET. Lượt này chỉ tạo báo cáo và bằng chứng mới trong `qa/testsprite-retest`. Báo cáo `qa/testsprite-cli-20261126` được giữ làm lịch sử.