# Bằng chứng kiểm thử 26/11/2026

| Tổng hợp | Đạt | Không đạt | Bị chặn | Chưa chạy |
| --- | ---: | ---: | ---: | ---: |
| Testcase trong CSV và Excel hiện hành | 130 | 0 | 0 | 2 |

- Lần baseline trước chỉnh sửa tái hiện 5 sai biệt. Các test sau chỉnh sửa kiểm đúng bước xác nhận hai phía, hủy là trạng thái cuối và chế độ trợ lý nội bộ. PHPUnit trên MySQL QA đạt 116 ca / 1.371 assertion. [Baseline](lan-chay-20261126/phpunit-baseline.xml) · [JUnit xác minh](lan-chay-20261126/phpunit-verified.xml) · [Artisan test, mã thoát 0](lan-chay-20261126/phpunit-artisan-clean.txt)
- Chromium đạt 9/9. Đã kiểm guest, khách thường, khách VIP, khách COD, khách chuyển khoản và hai admin. Reverb cập nhật trạng thái COD. Mailpit nhận một email xác nhận thanh toán. [Chromium](lan-chay-20261126/browser.json) · [Mailpit](lan-chay-20261126/mailpit.json)
- Bộ ảnh có nhãn đạt 20/20 gồm ảnh gốc, bản thu nhỏ/nén và âm tính một màu. Kết quả áp dụng cho mẫu này. [Kết quả theo ảnh](lan-chay-20261126/image-benchmark.json)
- Hai admin xác minh cùng đơn qua hai tiến trình PHP. MySQL ghi một payment Paid, một audit, một event. Đơn vẫn chờ xác nhận và chưa cộng loyalty. [Đối chiếu](lan-chay-20261126/payment-proof.json)
- Hai khách cạnh tranh SKU cuối qua API trả một HTTP 201 và một HTTP 422. Hai request cùng Idempotency-Key trả cùng mã đơn. SQL xác nhận không âm kho, không tạo đơn hay payment trùng. [API](lan-chay-20261126/checkout-race-http.json) · [SQL](lan-chay-20261126/checkout-race-mysql.json)
- Ảnh QR từ Chromium khớp 2.401 ô với ReportLab và khớp CRC tính độc lập từ BIN, số tài khoản, số tiền và tham chiếu. [Đối chiếu VietQR](lan-chay-20261126/vietqr-proof.json)
- Build Vite chạy thành công. `route:list` và cú pháp PHP được kiểm tra. Danh sách có 116 routes. Bản ghi migration chính là truy vấn chỉ đọc. [Build QA](lan-chay-20261126/build-qa.txt) · [Routes](lan-chay-20261126/routes.txt) · [Migration chính](lan-chay-20261126/migrations-db-chinh-chi-doc.txt)

Hai ca chưa chạy gồm chuyển tiền thật qua ứng dụng ngân hàng và đánh giá cùng mẫu qua góc chụp khác. Lượt hiện tại và hồ sơ cũ có ngày và đường dẫn riêng. [CSV hiện hành](05-Ket-qua-test.csv) · [Kết quả lịch sử](bang-chung-phien-truoc/05-Ket-qua-test.csv)