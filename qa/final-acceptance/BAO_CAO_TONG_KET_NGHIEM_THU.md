# Báo cáo tổng kết nghiệm thu SneakerShop

**CHƯA ĐỦ ĐIỀU KIỆN NGHIỆM THU**. Còn **13 lỗi mở**, gồm **11 lỗi mức Cao** và **2 lỗi mức Trung bình**. Hai ca tích hợp chưa thực thi được. Các lỗi về trạng thái đơn, số điện thoại, đánh giá trùng và phản hồi HTTP 500 cần được xử lý và chạy lại trước khi chốt.

Phiên bản nguồn SHA-256 DFC613F4FEFB7C65F30EB03A5D62C0945A60E16DF2566C00F8A62D631C7637E2. Thời gian ghi nhận kết quả từ 09:39:19 đến 10:23:46 ngày 21/11/2026 (UTC+7). Workspace không có metadata Git để xác định commit. [Môi trường](04-Moi-truong-kiem-thu.md)

## Phạm vi và kết quả

Đã kiểm **64 chức năng**, **50 màn hình chính** và **81 cặp HTTP method/route**. Tổng cộng **383 testcase**, trong đó **381 ca đã thực thi**. Dòng theo viewport không cộng vào tổng testcase. [Ma trận thực thi](05-Ket-qua-thuc-thi.csv)

| Phạm vi | Tổng ca | Đạt | Không đạt | Bị chặn | Chưa chạy | Đã thực thi | Đạt / tổng | Đạt / đã thực thi |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Kế hoạch ban đầu | 380 | 368 | 10 | 2 | 0 | 378 | 96,84% | 97,35% |
| Ca bổ sung khi thực thi | 3 | 2 | 1 | 0 | 0 | 3 | 66,67% | 66,67% |
| Toàn bộ testcase | 383 | 370 | 11 | 2 | 0 | 381 | 96,61% | 97,11% |

Số ca thực thi bằng số Đạt cộng số Không đạt. Có 197 mã ngoài 186 mã lịch sử, gồm 194 mã lập thêm trong kế hoạch và 3 mã phát sinh khi chạy.

| Ưu tiên testcase | Tổng ca | Đạt | Không đạt | Bị chặn | Chưa chạy | Đã thực thi |
| --- | --- | --- | --- | --- | --- | --- |
| P0 · Ưu tiên cao nhất | 162 | 155 | 7 | 0 | 0 | 162 |
| P1 · Ưu tiên cao | 219 | 213 | 4 | 2 | 0 | 217 |
| P2 · Ưu tiên thường | 2 | 2 | 0 | 0 | 0 | 2 |

## Phân quyền theo vai trò

| Vai trò | Ca được giao | Đạt | Không đạt | Bị chặn | Chưa chạy | Chức năng có kết luận |
| --- | --- | --- | --- | --- | --- | --- |
| Khách vãng lai | 134 | 130 | 3 | 1 | 0 | 30 |
| Khách hàng A | 164 | 160 | 4 | 0 | 0 | 40 |
| Khách hàng B | 78 | 76 | 2 | 0 | 0 | 31 |
| Quản trị viên | 152 | 146 | 6 | 0 | 0 | 46 |
| Vận hành QA | 21 | 19 | 1 | 1 | 0 | 12 |
| Hệ thống | 15 | 15 | 0 | 0 | 0 | 6 |

Ca nhiều vai trò được tính cho từng vai trò liên quan. FA-355 đến FA-362 đều đạt. Khách vãng lai bị chuyển về đăng nhập ở route web yêu cầu phiên. Khách A/B nhận 404 khi thử route quản trị, các bản ghi không đổi. API riêng từ chối token thiếu, sai hoặc đã thu hồi. Truy cập đơn, giỏ, hồ sơ và kênh riêng được kiểm bằng phiên độc lập. [Nhật ký phân quyền](evidence/security.ndjson) · [Bằng chứng Reverb](evidence/realtime.ndjson)

## Giao diện desktop và mobile

| Viewport | Lượt kiểm | Đạt | Không đạt | Bị chặn | Chưa chạy |
| --- | --- | --- | --- | --- | --- |
| 1440×900 | 50 | 50 | 0 | 0 | 0 |
| 1024×768 | 50 | 49 | 1 | 0 | 0 |
| 768×1024 | 50 | 50 | 0 | 0 | 0 |
| 390×844 | 50 | 50 | 0 | 0 | 0 |
| 320×568 | 50 | 50 | 0 | 0 | 0 |

Menu ở 1024×768 bị CSS ẩn sau khi bấm trên cổng 8000 và QA. Trên QA, khách vãng lai, khách A và quản trị viên đều gặp lỗi khi dùng giao diện cửa hàng. Dữ liệu ảnh Skechers Uno gắn nhầm ảnh Adidas Samba được ghi riêng trên cổng 8000. [Ảnh menu](evidence/ui-live-1024-hamburger.png) · [Kiểm tra ảnh và catalog](evidence/catalog.ndjson)

## API, dữ liệu và tích hợp

- **API.** 22/22 cặp method/route dưới /api đạt bài kiểm hợp đồng. Giá trị bộ lọc sai kiểu trong FA-196 vẫn trả HTTP 500. [Nhật ký hợp đồng](evidence/contracts.ndjson)

- **MySQL QA.** Luồng COD xác nhận giá sản phẩm 500.000đ, giá SKU 650.000đ, mua 2 đôi, tiền hàng 1.300.000đ, phí giao hàng 0đ, tồn giảm từ 3 xuống 1. Giao diện, API và MySQL cho cùng số tiền. Các ca tranh chấp dùng hai tiến trình với kết nối MySQL độc lập. Phát hiện lỗi về đánh giá trùng, yêu thích và chuyển trạng thái đơn. [Giá và checkout](evidence/commerce-tail.ndjson) · [Chạy đồng thời](evidence/replay/concurrency.json)

- **PHPUnit và frontend.** Đạt 58/58 với 633 assertions. Vite build thành công vào thư mục tạm. JS trùng hash với bản ở 8000 và CSS có hash khác. Các ca UI trên QA dùng cùng CSS đang phục vụ tại 8000. [PHPUnit](evidence/phpunit-junit.json) · [Vite](evidence/build.log) · [Đối chiếu asset](evidence/bundle-check.json)

- **Mailpit và hàng đợi.** Email xác nhận COD và email đổi trạng thái đã tới Mailpit. Đã mô phỏng lỗi SMTP, xác minh job lỗi, đưa đúng job chạy lại và nhận thư. [Email](evidence/mail.ndjson) · [Hàng đợi](evidence/queue.ndjson)

- **Realtime.** Reverb QA đã chạy xác thực kênh, nhận sự kiện, phân tách phiên A/B, ngắt và kết nối lại, rồi thử auth sau đăng xuất. Cổng 8000 dùng cấu hình khác và chưa có kết quả realtime có xác thực. [Reverb QA](evidence/realtime.ndjson)

## Lỗi còn lại

| Mã lỗi | Mức độ | Testcase | Ghi nhận | Bằng chứng |
| --- | --- | --- | --- | --- |
| BUG-001 | Cao | FA-234 | Menu mobile mở bằng JavaScript nhưng drawer vẫn bị CSS ẩn ở 1024×768 | [ui-recheck.ndjson](evidence/ui-recheck.ndjson) |
| BUG-002 | Cao | FA-196 | Query filter không đúng kiểu dẫn tới HTTP 500 | [catalog.ndjson](evidence/catalog.ndjson) |
| BUG-003 | Trung bình | FA-195 | Một mẫu giày đang trỏ tới thumbnail của mẫu khác | [catalog.ndjson](evidence/catalog.ndjson) |
| BUG-004 | Cao | FA-210 | Slug trùng chưa được phản hồi theo validation | [admin.ndjson](evidence/admin.ndjson) |
| BUG-005 | Cao | FA-211 | Slug trùng chưa được phản hồi theo validation | [admin.ndjson](evidence/admin.ndjson) |
| BUG-006 | Cao | FA-207 | Giá vượt giới hạn lưu trữ trả HTTP 500 thay vì lỗi validation | [admin.ndjson](evidence/admin.ndjson) |
| BUG-007 | Cao | FA-382 | Dữ liệu điện thoại sai vẫn được chấp nhận | [commerce.ndjson](evidence/commerce.ndjson) |
| BUG-008 | Cao | FA-203 | Hai yêu cầu đồng thời lưu trùng đánh giá cho cùng khách và sản phẩm | [commerce.ndjson](evidence/commerce.ndjson) |
| BUG-009 | Cao | FA-202 | Hai lần toggle song song của cùng khách có thể trả HTTP 500 | [commerce.ndjson](evidence/commerce.ndjson) |
| BUG-010 | Cao | FA-202 | Danh sách yêu thích trả HTTP 500 sau khi sản phẩm đã lưu bị xóa mềm | [commerce.ndjson](evidence/commerce.ndjson) |
| BUG-011 | Cao | FA-208 | Tổ hợp size và màu trùng trả HTTP 500 | [admin.ndjson](evidence/admin.ndjson) |
| BUG-012 | Cao | FA-212 | POST cho đổi completed sang pending dù giao diện khóa thao tác | [admin.ndjson](evidence/admin.ndjson) |
| BUG-013 | Trung bình | FA-207 | Hai yêu cầu tạo cùng tên gây HTTP 500 ở một yêu cầu | [admin.ndjson](evidence/admin.ndjson) |

## Đối chiếu với nghiệm thu trước

Workbook giữ **159 mã ca gốc** và thứ tự **10 cột mẫu** từ workbook-source.xlsx. Thêm **27 mã audit lịch sử** và **197 mã FA mở rộng**. Trạng thái hiện tại lấy từ dữ liệu lượt mới. Sheet **ĐỐI CHIẾU LỊCH SỬ** nối từng mã cũ với ca tương đương và các ca mở rộng liên quan. [Excel gốc](../acceptance-20261121/workbook-source.xlsx) · [Kết quả trước](../acceptance-20261121/Ket-qua-theo-ma-ca.csv) · [Kiểm lại sau sửa](../acceptance-retest-20261121/Bao-cao-kiem-thu-lai.md)

| Trạng thái trước sửa | Trạng thái ca tương đương lượt cuối | Số mã |
| --- | --- | --- |
| Đạt | Đạt | 173 |
| Không đạt | Đạt | 10 |
| Bị chặn | Bị chặn | 2 |
| Bị chặn | Đạt | 1 |

Cả 10 mã Không đạt cũ đạt khi chạy lại ca tương đương. TC_UI_001 đạt hạng mục desktop gốc, đồng thời FA-234 ghi lỗi menu ở viewport bổ sung 1024×768. Ca validation gốc liên quan checkout tiếp tục đạt theo dữ liệu cũ. FA-382 phát hiện số điện thoại chứa chữ được chấp nhận. Không có mã cũ chuyển trực tiếp từ Đạt sang Không đạt theo cùng kịch bản.

| Mã tích hợp cũ | Mã lượt cuối | Kết quả | Điều kiện |
| --- | --- | --- | --- |
| TC_BOT_002 | FA-083 | Bị chặn | Thiếu khóa Gemini dành cho QA. Các ca mock có kết quả riêng. |
| AUDIT_TS_SMOKE | FA-160 | Bị chặn | Windows từ chối đọc cấu hình runner (EPERM). Smoke Chromium có bằng chứng riêng. |
| AUDIT_RT_TRANSPORT | FA-184 / FA-214 / FA-215 | Đạt trên QA | Đã kiểm kết nối và phân quyền trên QA. Cổng 8000 chưa xác nhận realtime có xác thực. |

## Giới hạn và điều kiện để nghiệm thu lại

- Ma trận ghi 25 tổ hợp chức năng/vai trò thuộc phạm vi nhưng chưa có ca giao cho vai trò đó. Số 0 ca Chưa chạy chỉ tính các testcase đã lập.

- Kiểm Gemini thật bằng khóa QA và chạy TestSprite khi runner đọc được cấu hình trỏ đúng môi trường QA. Xác nhận realtime trên cấu hình dùng khi bàn giao và chạy lại bộ UI nếu dùng CSS từ bản build mới.

- Sau khi xử lý lỗi, chạy lại các ca Không đạt và luồng liên quan, ưu tiên COD, trạng thái đơn, quyền và dữ liệu đánh giá, API cùng các viewport bị ảnh hưởng.

- Bản xuất giữ nguyên mã nguồn, Excel gốc và báo cáo cũ. Trong lượt thực thi, PHP trên Windows đặt 7 tệp thử vào kho mặc định. Sau khi xác minh các tệp thuộc QA, nhóm kiểm thử chuyển chúng về đúng kho và chạy lại ca lưu trữ. [Bằng chứng](evidence/qa-storage-correction.json)

[Workbook nghiệm thu](TESTCASE_SNEAKERSHOP_NGHIEM_THU_CUOI_CUNG.xlsx) · [Danh sách lỗi CSV](06-Danh-sach-loi.csv) · [Danh mục bằng chứng](07-Bang-chung-kiem-thu.md) · [Coverage theo vai trò](08-Coverage-theo-vai-tro.csv)
