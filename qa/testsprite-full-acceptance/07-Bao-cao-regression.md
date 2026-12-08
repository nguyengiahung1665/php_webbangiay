# Hồi quy Laravel và build

| Lượt | Tests | Qua | Failure | Error | Assertions |
| --- | ---: | ---: | ---: | ---: | ---: |
| Ban đầu | 116 | 108 | 5 | 3 | 1254 |
| Chạy lại trên MySQL scratch | 116 | 116 | 0 | 0 | 1371 |

Lượt đầu có 5 thất bại và 3 lỗi. Các lỗi đọc ảnh đến từ storage cách ly thiếu ảnh mẫu. Một ca kiểm callback mail thực hiện commit, để lại hai sản phẩm fixture trước nhóm lọc catalog và làm bẩn kết quả. Lượt chạy lại dùng datadir mới, sao chép ảnh QA và đảo thứ tự để ca chủ động commit chạy sau các ca lệ thuộc catalog trống. Đủ 116 ca qua. Cả hai log được lưu.

- Dùng php artisan migrate trên schema scratch mới và kiểm migrate:status. PHPUnit sử dụng bootstrap khả dụng trên schema QA, giữ transaction của test và chặn các lệnh migration phá hủy ngoài phạm vi.
- Suite hiện có bao phủ hoàn tồn một lần, rollback, duplicate review, kiểm tra thanh toán và chống lặp, loyalty, coupon và authorization. Stock/payment race hai kết nối độc lập chưa được chạy lại trong lượt này.
- npm run build thoát mã 0. Manifest có 9 đầu ra tồn tại. QA trả CSS/JS theo đúng manifest và hash HTTP trùng file trên đĩa. Không có public/hot. Cảnh báo fontaine tùy chọn không làm build thất bại.

[Lượt đầu](evidence/phpunit.log) · [Lượt chạy lại](evidence/phpunit-retest.log) · [JUnit](evidence/phpunit-retest-junit.xml) · [Build Vite](evidence/vite-build.log) · [Asset HTTP](evidence/build-assets.json)
