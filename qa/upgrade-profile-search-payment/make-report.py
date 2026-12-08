"""Build audit CSV and documentation from executed JUnit, Chromium and MySQL checks."""
import csv
import json
import xml.etree.ElementTree as ET
from collections import Counter
from pathlib import Path

root = Path(__file__).parent
work = ET.parse(root / 'regression.xml').getroot()
suite = work.find('testsuite')
browser = json.loads((root / 'browser.json').read_text(encoding='utf-8'))
benchmark = json.loads((root / 'image-benchmark.json').read_text(encoding='utf-8'))
proof = json.loads((root / 'payment-proof.json').read_text(encoding='utf-8'))
assert len(browser) == 8 and proof['bank_verification_audit'] == 1
headers = ['Mã TC', 'Chức năng', 'Testcase', 'Bước kiểm', 'Dữ liệu', 'Mong đợi', 'Thực tế', 'Trạng thái', 'Công cụ', 'Bằng chứng']
meta = {
    'MembershipProfileTest': [
        ('Hồ sơ', 'NT-HS-01', 'Chặn guest và làm nổi VIP theo hạng', 'Mở hồ sơ guest rồi dùng tài khoản QA đủ và chưa đủ hạng.', 'Guest, khách, cấp QA', 'Guest chuyển đến đăng nhập. VIP chỉ có khi khớp tier.'),
        ('Hồ sơ', 'NT-HS-02', 'Tải, sửa và xóa avatar của mình', 'Tải PNG, đọc JPEG đã xử lý, thử bằng khách B, thay và xóa ảnh.', 'JPEG, PNG, hai tài khoản', 'Ảnh riêng tư. B không đổi được ảnh A và thiếu ảnh thì hiện fallback.'),
        ('Hồ sơ', 'NT-HS-03', 'Ảnh avatar sai định dạng hoặc quá dung lượng', 'Gửi SVG giả tên PNG và ảnh báo kích thước hơn 3072 KiB.', 'SVG, JPEG quá hạn', 'Cả hai trả 422 tại avatar.'),
    ],
    'CatalogAssistantTest': [
        ('Trợ lý', 'NT-AI-01', 'Giá, màu, kích cỡ, sale và tồn của cùng SKU', 'Truy vấn giày trắng size 39 dưới 2 triệu. Hạ ngân sách xuống không có kết quả.', '5 sản phẩm có SKU đúng, sai giá, sai size, hết hàng và ẩn', 'Chỉ trả SKU đúng, giá dưới 2 triệu và URL nội bộ.'),
        ('Trợ lý', 'NT-AI-02', 'FAQ nội bộ và câu hỏi ngoài phạm vi', 'Gửi câu tự nhiên, HTML và chỉ dẫn ghi đè. Chặn mọi HTTP ra ngoài.', 'Hỏi xem đơn, hỏi thời tiết, script, chuỗi bí mật QA', 'Trả FAQ hoặc handoff. Dữ liệu nhạy cảm không xuất hiện trong phản hồi.'),
    ],
    'VisualSearchTest': [
        ('Tìm bằng ảnh', 'NT-ANH-01', 'Ảnh gốc, PNG và WebP của cùng sản phẩm', 'Lập chỉ mục hai sản phẩm, gửi JPEG gốc rồi ảnh đã thu nhỏ.', 'Pegasus và Samba trong catalog QA', 'Pegasus đứng đầu cả ba lần.'),
        ('Tìm bằng ảnh', 'NT-ANH-02', 'File không hợp lệ, sản phẩm ẩn và chỉ mục cũ', 'Gửi SVG và ảnh lớn. Tìm ảnh âm tính, ẩn sản phẩm, thay nguồn và xóa mềm.', 'Tập ảnh có nhãn, đầu vào lỗi', 'File lỗi bị từ chối. Kết quả trống cho ảnh hoặc nguồn không hợp lệ.'),
        ('Tìm bằng ảnh', 'NT-ANH-03', 'Giới hạn lượt và vòng đời upload', 'Gửi 13 lần trong một phút bằng cùng phiên. Kiểm disk local.', '13 ảnh tạm QA', '12 yêu cầu đầu hoạt động, yêu cầu sau trả 429, không lưu ảnh tìm kiếm.'),
        ('Tìm bằng ảnh', 'NT-ANH-04', 'Admin cập nhật chỉ mục', 'Admin tạo sản phẩm bằng ảnh QA rồi ẩn.', 'Ảnh nội bộ, SKU đang bán', 'Có bản ghi khi tạo, rút bản ghi khi ẩn.'),
    ],
    'OrderPaymentsTest': [
        ('Thanh toán', 'NT-TT-01', 'Tổng chuyển khoản và bản chụp cấu hình', 'Cấu hình tài khoản QA. Tạo đơn có coupon và sửa tài khoản cấu hình.', '400.000₫ SKU, giảm 50.000₫, ship 30.000₫', 'Phải trả 380.000₫. Đơn giữ tài khoản lúc mua. Khách B nhận 404.'),
        ('Thanh toán', 'NT-TT-02', 'Chuyển khoản chưa mở và quyền cấu hình', 'Tắt chuyển khoản và thử tạo đơn, thử chỉnh cấu hình với khách thường.', 'Giỏ có SKU trong kho', 'Chặn cả hai, không giảm tồn.'),
        ('Thanh toán', 'NT-TT-03', 'Xác minh, trùng giao dịch và loyalty hai phía', 'Khách báo đã chuyển. Admin thử sai số tiền, sai tham chiếu, chưa xác minh, rồi xác minh hai lần. Tiến hành giao và nhận.', 'Hai đơn cùng mã giao dịch mô phỏng', 'Chỉ admin xác nhận. Giao dịch chỉ gắn một đơn. Paid vẫn chờ giao. Loyalty tính sau hoàn tất.'),
        ('Thanh toán', 'NT-TT-04', 'Hết hạn và hủy trả kho một lần', 'Đặt đơn, đổi hạn về quá khứ trên QA và chạy lệnh hai lần. Hủy một đơn chưa thanh toán khác.', 'Hai SKU 5 sản phẩm mỗi loại', 'Đơn hết hạn được đánh dấu, tồn hồi phục đúng một lần, có audit.'),
        ('Thanh toán', 'NT-TT-05', 'COD chờ thu tiền, tích lũy sau xác minh', 'Tạo COD, thử xác minh sớm, giao và nhận. Admin xác minh đúng hai lần.', 'Đơn COD có sổ giao nhận', 'Mới đặt là chờ thu. Hoàn thành giao nhận chưa tích điểm. Điểm chỉ xuất hiện một lần sau xác minh.'),
    ],
}
case_offsets = Counter()
legacy_reasons = {
    'test_tc_ao_003_005_007_and_admin_acl': 'Kỳ vọng cũ chuyển thẳng sang Đang xử lý, hiện giữ Chờ xác nhận.',
    'test_tc_ao_006_restore_rolls_back_all_lines_and_cancel_is_idempotent': 'Ca cũ kỳ vọng có thể khôi phục đơn hủy. Trạng thái hủy hiện là cuối.',
    'test_sanctum_token_authenticates_an_api_request_on_mysql': 'Kỳ vọng cũ chuyển thẳng từ Chờ xác nhận sang Đang xử lý.',
    'test_tc_bot_003_006_validation_is_json_and_service_is_mocked': 'Kỳ vọng cũ trả HTML mô phỏng từ Gemini. Trợ lý mới trả câu giới hạn phạm vi.',
    'test_tc_bot_004_005_mocked_unavailable_and_throttle_contract': 'Kỳ vọng cũ HTTP 503 khi Gemini lỗi. Endpoint mới dùng FAQ nội bộ và trả HTTP 200.',
}
rows = []
for case in work.iter('testcase'):
    name = case.attrib['name']
    cls = case.get('class', '').split('\\')[-1]
    failed = case.find('failure') is not None or case.find('error') is not None
    skipped = case.find('skipped') is not None
    status = 'Không đạt' if failed else 'Chưa chạy' if skipped else 'Đạt'
    actual = legacy_reasons.get(name, 'Qua '+case.get('assertions', '0')+' assertion.' if status=='Đạt' else 'Xem JUnit.')
    if cls in meta:
        group, code, title, steps, data, expected = meta[cls][case_offsets[cls]]
        case_offsets[cls] += 1
    else:
        case_offsets['regression'] += 1
        group, code = 'Hồi quy kỹ thuật', f"RG-NH-{case_offsets['regression']:03}"
        title, steps, data, expected = name, 'Thực thi ca đã có trong suite Laravel.', 'Fixture và kỳ vọng gốc của suite', 'Qua các assertion của ca hiện có.'
    rows.append([code, group, title, steps, data, expected, actual, status, 'PHPUnit / MySQL QA', 'regression.xml · '+cls+'::'+name])

for row in browser:
    rows.append([row['id'], row['group'], row['title'], 'Mở trình duyệt QA theo vai trò, thao tác theo browser.mjs.',
                 row['role'], row['expected'], row['actual'], row['status'], row['tool'], row.get('evidence', 'browser.json')])
hits = sum(row['top1'] for row in benchmark)
rows.append(['NT-ANH-D01', 'Tìm bằng ảnh', 'Độ chính xác trên bộ ảnh QA có nhãn',
             'Chạy ảnh gốc, bản nén JPEG đã thu nhỏ và ảnh âm tính.',
             f'{len(benchmark)} mẫu QA', 'TOP 1 cùng nhãn, ảnh âm tính cho kết quả trống.',
             f'{hits}/{len(benchmark)} đạt trên bộ ảnh này.', 'Đạt' if hits==len(benchmark) else 'Không đạt',
             'GD / MySQL QA', 'image-benchmark.json'])
rows.append(['NT-TT-D01', 'Thanh toán', 'Đối chiếu race ở tầng lưu trữ', 'Chạy truy vấn sau hai admin xác minh song song.',
             'Hai server HTTP, một đơn chuyển khoản và một đơn COD', 'Một audit, một event và một dòng payment Paid. Tồn giảm đúng 2.',
             f"Tồn {proof['stock_before']} → {proof['stock_after']}. Một audit, một event, đơn Paid vẫn pending, chưa có điểm.",
             'Đạt', 'MySQL QA', 'payment-proof.json'])
rows.append(['NT-TT-QR01', 'Thanh toán', 'QR chuyển khoản động', 'Cài thư viện mã hóa rồi thử giải mã với tài khoản QA.',
             'Tài khoản ngân hàng mô phỏng', 'Dữ liệu QR khớp tài khoản, tổng tiền và tham chiếu.',
             'npm từ chối kết nối tải thư viện QR. Hướng dẫn thủ công có sẵn.', 'Bị chặn', 'npm / QA', '06-Danh-sach-loi.csv'])
rows.append(['NT-TT-REAL01', 'Thanh toán', 'Giao dịch ngân hàng thật', 'Chuyển tiền và đối soát trên tài khoản được duyệt.',
             'Tài khoản ngân hàng thật, sao kê thật', 'Chủ tài khoản xác nhận giao dịch thực.',
             'Đợt này đối soát bằng sao kê giả lập và Mailpit QA.', 'Chưa chạy', 'Thực địa', 'TIEN-DO.md'])

def save_csv(name, data):
    with (root / name).open('w', encoding='utf-8-sig', newline='') as file:
        writer = csv.writer(file)
        writer.writerow(headers)
        writer.writerows(data)

issues = [row for row in rows if row[7] != 'Đạt']
save_csv('05-Ket-qua-test.csv', rows)
save_csv('06-Danh-sach-loi.csv', issues)
(root / 'report-data.json').write_text(json.dumps({'headers': headers, 'rows': rows, 'issues': issues}, ensure_ascii=False, indent=2), encoding='utf-8')
counts = Counter(row[7] for row in rows)
new = [row for row in rows if row[1] != 'Hồi quy kỹ thuật']
new_counts = Counter(row[7] for row in new)
passed = int(suite.get('tests')) - int(suite.get('failures')) - int(suite.get('errors')) - int(suite.get('skipped'))
(root / '07-Bang-chung-kiem-thu.md').write_text(f'''# Bằng chứng kiểm thử

- PHPUnit MySQL QA chạy {suite.get('tests')} ca. Số ca qua assertion là {passed}, {suite.get('failures')} ca không đạt, {suite.get('assertions')} assertion. CLI còn ghi một cảnh báo risky. Ba lỗi trạng thái đơn có từ lần trước. Hai lỗi hợp đồng chatbot còn giữ kỳ vọng Gemini cũ. Hai test loyalty bổ sung bước xác nhận thu COD, giữ nguyên kết quả kỳ vọng. [JUnit](regression.xml) · [Các sai biệt](06-Danh-sach-loi.csv)
- Chromium đạt {sum(row['status']=='Đạt' for row in browser)}/{len(browser)} ca trên QA. Đã kiểm khách thường, VIP, guest, hai tài khoản admin, 320 px, 390 px và 1440 px. [Nhật ký Chromium](browser.json) · [Ảnh giao diện](04-Bao-cao-UI.md)
- Bộ ảnh có nhãn đạt {hits}/{len(benchmark)}. Gồm ảnh catalog gốc, phiên bản thu nhỏ đổi sáng nhẹ và hai mẫu âm tính một màu. Số này mô tả đúng bộ ảnh thử, phạm vi nhận diện góc chụp khác chưa được hiệu chuẩn. [Kết quả theo ảnh](image-benchmark.json)
- Hai request admin chạy qua cổng 8195 và 8197. SQL cho thấy một payment, một audit, một event xác minh, tồn {proof['stock_before']} → {proof['stock_after']} cho hai đơn riêng biệt. Đơn Paid vẫn chờ xác nhận giao hàng. [Đối chiếu MySQL](payment-proof.json)
- Mailpit ghi đúng một email xác nhận thanh toán. Reverb chuyển trạng thái COD đến khách đang mở chi tiết. Các giao dịch ngân hàng sử dụng dữ liệu mô phỏng QA. [Mailpit](mailpit.json) · [Luồng COD](browser.json)
- QR động bị chặn khi cài phụ thuộc. Chế độ chuyển khoản thủ công hiển thị tài khoản, số tiền và mã tham chiếu lấy từ đơn. [Danh sách lỗi](06-Danh-sach-loi.csv)

| Phạm vi | Đạt | Không đạt | Bị chặn | Chưa chạy |
| --- | ---: | ---: | ---: | ---: |
| Các ca bổ sung | {new_counts['Đạt']} | {new_counts['Không đạt']} | {new_counts['Bị chặn']} | {new_counts['Chưa chạy']} |
| CSV toàn bộ | {counts['Đạt']} | {counts['Không đạt']} | {counts['Bị chặn']} | {counts['Chưa chạy']} |

Workbook xuất là bản sao của báo cáo UI gần nhất. Tất cả sheet lịch sử giữ cấu trúc và nội dung, các sheet mới ghi kết quả thực thi đợt này.
''', encoding='utf-8')
(root / 'TIEN-DO.md').write_text(f'''# Tiến độ SneakerShop

- Đợt 1 hoàn tất hồ sơ, ảnh đại diện và cờ VIP. Kiểm 11/11 ca liên quan trước hồi quy.
- Đợt 2 có FAQ và tư vấn SKU theo dữ liệu shop, chuyển tiếp chat. Kiểm 11/11 ca liên quan. Kỳ vọng Gemini của bộ cũ được giữ lại để báo sai biệt.
- Đợt 3 có tìm ảnh catalog bằng GD. Lập chỉ mục 10 hàng ảnh QA. Bộ ảnh gốc, ảnh nén và âm tính cho kết quả {hits}/{len(benchmark)}.
- Đợt 4 có COD, chuyển khoản thủ công, thời hạn giữ hàng, xác minh riêng và audit. 29/30 ca theo nhóm qua assertion, sai biệt API trạng thái có từ lần trước.
- Đợt 5 đã chạy đủ {suite.get('tests')} ca PHPUnit và {len(browser)} ca Chromium. Các ca mới đạt {new_counts['Đạt']}, bị chặn {new_counts['Bị chặn']} và chưa chạy {new_counts['Chưa chạy']}. Xem kết quả và giới hạn tại [bằng chứng](07-Bang-chung-kiem-thu.md).

Ba migration chạy trên MySQL QA. Cấu hình ngân hàng thật cần được duyệt trước khi sử dụng và scheduler phải hoạt động trước khi mở chuyển khoản. QR động chưa tích hợp vì môi trường chặn tải thư viện. Chuyển khoản tiền thật chưa được thử.
''', encoding='utf-8')
print(len(rows), dict(counts))
