# Hồi quy SneakerShop

Laravel chạy trên schema MySQL QA. 100 test, 97 đạt, 3 không đạt, 1122 assertion. Ba lỗi trùng mốc nâng cấp trước và liên quan đến kỳ vọng trạng thái cũ. [JUnit](phpunit-final.xml) · [Mốc nâng cấp](../upgrade/07-Bao-cao-regression.md)

- `AcceptanceContractsTest::test_tc_ao_003_005_007_and_admin_acl`
- `AcceptanceRegressionTest::test_tc_ao_006_restore_rolls_back_all_lines_and_cancel_is_idempotent`
- `MySqlCompatibilityTest::test_sanctum_token_authenticates_an_api_request_on_mysql`

| Phạm vi | Tổng | Đạt | Không đạt | Bị chặn | Chưa chạy |
| --- | ---: | ---: | ---: | ---: | ---: |
| Bộ ảnh trước sửa | 414 | 302 | 112 | 0 | 0 |
| Bộ ảnh sau sửa | 432 | 432 | 0 | 0 | 0 |
| Thao tác Chromium | 14 | 14 | 0 | 0 | 0 |
| Tổng kết quả lần chỉnh UI | 446 | 446 | 0 | 0 | 0 |

- Ưu tiên 1 ghi 144 lượt Chromium. Laravel theo nhóm 37/38 đạt. [Browser](priority-1.json) · [JUnit](phpunit-priority-1.xml)
- Ưu tiên 2 ghi 83/84 lượt Chromium đạt. Ca tràn lưới thương hiệu 320 px đã đạt khi thử lại. Laravel theo nhóm 33/33 đạt. [Browser](priority-2.json) · [Thử lại](priority-2-retest-home.json) · [JUnit](phpunit-priority-2.xml)
- Ưu tiên 3 phát hiện một lỗi Blade ở form sửa SKU, cùng sai lệch phiên khi chạy song song hai bộ Chromium với cùng tài khoản. Sửa Blade và chạy lại Chromium tuần tự. [Lượt phát hiện](priority-3.json) · [Kiểm tra cuối](after.json)
- Lượt cuối phát hiện nút gửi AI thiếu tương phản khi xem ảnh và kiểm tra menu admin trước khi drawer hiện xong. Đã sửa CSS, chờ trạng thái hiển thị rồi chạy lại kiểm tra menu và AI trên cả sáu viewport. [Menu quản trị](after-retest-admin-navigation.json) · [Trợ lý AI](after-retest-assistant.json)
- Cổng 8000 trả đúng asset Vite mới. [Build](vite-final.log) · [Đối chiếu manifest](build-8000.json)

Nhóm sau sửa gồm đăng nhập, lọc và tìm kiếm, chọn SKU, wishlist, giỏ, checkout, trạng thái đơn, quản trị và hỗ trợ. Kịch bản chống gửi lặp checkout giữ POST trong Playwright với phản hồi 204 mô phỏng. Hành vi đặt hàng backend được kiểm trong Laravel. Tin nhắn admin và phản hồi FAQ chạy bằng server QA thật. Điểm số toàn bộ 383 ca của đợt trước được giữ trong bản sao workbook. Phiên này kiểm hồi quy các nhóm liên quan UI. Bản sao giữ 71 sheet gốc, gồm giá trị và công thức, cùng 446 ca UI đối chiếu khớp CSV. [Kiểm workbook](workbook-verification.log) Gemini có khóa thật, Reverb dịch vụ ngoài và Mailpit không chạy lại trong đợt UI.
