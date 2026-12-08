# Thay đổi database và tương thích

Đã bổ sung 4 migration và 12 bảng. Chạy kiểm chứng trên MySQL 8.4.3 TCP 3307, gồm schema HTTP, PHPUnit và bản sao dữ liệu tổng hợp để phát lại bộ cũ. [Migration trên snapshot](evidence/regression/migration.log)

| Migration | Bảng mới | Bổ sung vào bảng hiện có |
| --- | --- | --- |
| 2026_11_22_000001 | `order_events` | `orders`: dấu giao, nhận, hoàn tất, hủy; ID tác nhân; lý do và chỉ mục |
| 2026_11_22_000002 | `support_conversations`, `support_messages`, `support_ai_questions` | `users`: ngày khóa và lần đăng nhập gần nhất |
| 2026_11_22_000003 | `loyalty_tiers`, `loyalty_ledger`, `promotions`, `promotion_redemptions` | `orders`: khóa đặt đơn, tạm tính, tổng giảm và snapshot ưu đãi |
| 2026_11_22_000004 | `visitor_sessions`, `visitor_page_views`, `audit_logs`, `customer_activity` | Bảng độc lập và chỉ mục theo thời gian |

## Nghiệp vụ và tương thích

- Trạng thái cũ giữ giá trị. Đơn cũ `completed` vẫn hiện trong lịch sử; hai mốc xác nhận để trống. Tab Đã giao, doanh thu hoàn tất và ledger chỉ sử dụng đơn có đủ xác nhận. Đơn cũ `processing` có thể tiếp tục sang Đang giao; đơn hủy có thể đưa hàng còn bán vào giỏ. Không cập nhật lại giá đơn lịch sử.
- Chuỗi mới là chờ xác nhận → đã xác nhận → đang xử lý → đang giao → shop ghi đã giao → hoàn thành. Chủ đơn có thể gửi xác nhận trong thời gian đang giao; trạng thái vẫn chờ cửa hàng. Hủy thường được phép trước khi bắt đầu giao. Kho hoàn theo SKU lịch sử, kể cả SKU soft-deleted, đúng một lần.
- Coupon hợp lệ được ưu tiên. Khi bỏ mã, hệ thống chọn ưu đãi tự động hoặc ưu đãi thân thiết có mức giảm lớn nhất. Mỗi giao dịch áp một ưu đãi trên giá SKU hiện tại, gồm SKU giá sale. Phạm vi khác nhóm là giao của các điều kiện. Ngưỡng miễn phí 500.000₫ tính trước ưu đãi, phí thông thường 30.000₫. Mã đã dùng giữ lượt sau khi hủy. Điều kiện khách mới là chưa từng đặt đơn.
- Thân thiết yêu cầu đồng thời ngưỡng đơn và ngưỡng tiền đã cấu hình. Hạng hiệu lực có độ ưu tiên cao nhất. Chi tiêu đủ điều kiện là tiền hàng đã thanh toán sau giảm, trừ phí giao. Ledger có số đơn và số tiền dạng có dấu cho điều chỉnh sau này. Quản trị có thể tạo các ngưỡng demo; migration để trống cấu hình cấp và khuyến mãi.
- Wishlist khách dùng session phía máy chủ. Gộp bằng khóa người dùng và unique user–product; dữ liệu session được dọn sau khi gộp. Khóa tài khoản thu hồi token, phiên database và remember token; module chỉ hỗ trợ khóa tài khoản khách.
- Tin nhắn cửa hàng và chỉ số AI lưu 90 ngày. Thống kê AI lưu chủ đề, kết quả và thời điểm. Quyền xem hội thoại dựa trên chủ tài khoản hoặc khóa ngẫu nhiên trong session khách. Chat dùng polling 5 giây. Nội dung đọc qua Blade escape hoặc DOM textContent, với lọc các mẫu thông tin xác thực.
- Dashboard và cấu hình thời hạn ưu đãi dùng giờ Việt Nam, dữ liệu thời gian lưu theo UTC.
- Tracking lưu mã trình duyệt ước tính, phiên theo 30 phút không hoạt động, đường dẫn catalog/sản phẩm và nhóm thiết bị. Lượt xem cùng đường dẫn trong một phiên được khử lặp theo khoảng 10 giây. Dọn dữ liệu tracking, hoạt động khách và hỗ trợ sau 90 ngày bằng scheduler 03:30. Audit nghiệp vụ giữ riêng, có ID yêu cầu và không sao chép payload HTTP.

## Đưa lên database chính

DDL đã chạy thành công trên bản sao QA có dữ liệu. Database chính có thể khác phiên bản schema, kích thước hoặc tải ghi. Trước khi áp dụng, sao lưu và xác nhận khôi phục được, chạy `migrate:status` trên bản sao mới từ database đích và đối chiếu số dòng, tổng đơn và tồn kho. Dự kiến thực hiện trong thời gian bảo trì và chạy migration trước khi cho mã mới nhận request. Sau migration, chạy kiểm tra đơn lịch sử, checkout, chat và admin bằng tài khoản thử.

Rollback migration sẽ loại bỏ các trường và bảng nâng cấp, gồm dữ liệu phát sinh sau triển khai. Khi cần quay lại sau khi đã nhận dữ liệu mới, ưu tiên kế hoạch quay lại bằng bản sao đã xác minh và giữ dữ liệu mới để đối soát.
