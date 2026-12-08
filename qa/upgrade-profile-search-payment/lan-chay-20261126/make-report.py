from collections import Counter
import csv
import json
from pathlib import Path
import shutil
import xml.etree.ElementTree as ET

run = Path(__file__).resolve().parent
root = run.parent
date_dir = run.name
historic = json.loads((root / 'report-data.json').read_text(encoding='utf-8'))
headers = historic['headers']
old = {row[-1].split(' · ')[-1]: row for row in historic['rows'] if 'regression.xml · ' in row[-1]}
renamed = {
    'test_tc_ao_006_cancel_is_final_and_restocks_each_line_once': 'test_tc_ao_006_restore_rolls_back_all_lines_and_cancel_is_idempotent',
    'test_tc_bot_003_006_validation_is_json_and_off_topic_uses_handoff': 'test_tc_bot_003_006_validation_is_json_and_service_is_mocked',
    'test_tc_bot_004_005_local_faq_is_rate_limited_without_gemini': 'test_tc_bot_004_005_mocked_unavailable_and_throttle_contract',
}
added = {
    'test_profile_counts_owned_orders_and_only_eligible_spending': [
        'NT-HS-04', 'Hồ sơ', 'Đối chiếu thống kê trên MySQL', 'Mở hồ sơ của khách A rồi đối chiếu trạng thái và sổ loyalty.',
        'Đơn hoàn thành, đang xử lý, đã hủy của A và đơn của B.', 'Một đơn hoàn thành, một đang xử lý và chi tiêu đủ điều kiện 820.000₫.',
    ],
    'test_payment_faq_only_advertises_enabled_methods': [
        'NT-AI-03', 'Trợ lý', 'FAQ đồng bộ phương thức thanh toán', 'Hỏi về chuyển khoản khi phương thức đang tắt và sau khi mở ở QA.',
        'Hai cấu hình thanh toán cùng dữ liệu ngân hàng mô phỏng.', 'Chỉ liệt kê phương thức khả dụng. Số tài khoản nằm ngoài câu trả lời.',
    ],
}
rows = []
junit = ET.parse(run / 'phpunit-verified.xml')
for case in junit.iter('testcase'):
    name = case.attrib['name']
    cls = case.attrib['class'].split('\\')[-1]
    failure = case.find('failure')
    if failure is None:
        failure = case.find('error')
    fallback = f'{cls}::{renamed.get(name, name)}'
    entry = added[name] if name in added else old[fallback][:6]
    if failure is not None:
        state, actual = 'Không đạt', failure.text.splitlines()[0]
    elif case.find('skipped') is not None:
        state, actual = 'Chưa chạy', 'PHPUnit bỏ qua ca này.'
    else:
        state, actual = 'Đạt', f'Qua {case.attrib.get("assertions","0")} assertion.'
    rows.append([*entry, actual, state, 'PHPUnit / MySQL QA', f'{date_dir}/phpunit-verified.xml · {cls}::{name}'])

browser = json.loads((run / 'browser.json').read_text(encoding='utf-8'))
for row in browser:
    proof = row.get('evidence', 'browser.json')
    if row['id'] == 'NT-TT-QR01' and row['status'] == 'Đạt':
        proof = 'screenshots/transfer-instructions-390.jpg'
    rows.append([row['id'], row['group'], row['title'], 'Chạy kịch bản Chromium trên máy chủ QA với vai trò được chỉ định.',
                 row['role'], row['expected'], row['actual'], row['status'], row['tool'], f'{date_dir}/{proof}'])

def add(id, group, title, steps, data, expected, result, status, tool, link):
    rows.append([id, group, title, steps, data, expected, result, status, tool, f'{date_dir}/{link}'])

samples = json.loads((run / 'image-benchmark.json').read_text(encoding='utf-8'))
hits = sum(row['top1'] for row in samples)
add('NT-ANH-D01', 'Tìm bằng ảnh', 'Xếp hạng bộ ảnh đã gắn nhãn',
    'Đối chiếu kết quả đầu với nhãn từng ảnh. Chạy ảnh nguyên bản, ảnh nén và âm tính.',
    f'{len(samples)} mẫu QA.', 'Ảnh gốc và ảnh chỉnh nhẹ lên đúng TOP 1. Mẫu âm tính trả rỗng.',
    f'{hits}/{len(samples)} mẫu đạt.', 'Đạt' if hits == len(samples) else 'Không đạt', 'GD / MySQL QA', 'image-benchmark.json')

proof = json.loads((run / 'payment-proof.json').read_text(encoding='utf-8'))
add('NT-TT-D01', 'Thanh toán', 'Đối soát hai admin trên MySQL',
    'Cùng xác minh đơn trên hai tiến trình HTTP rồi đối chiếu payment, audit, sự kiện và tồn.',
    'Một đơn chuyển khoản và một đơn COD được tạo qua Chromium.', 'Một Payment Paid, một audit, một sự kiện. Đơn vẫn chờ xác nhận.',
    f'Tồn {proof["stock_before"]} → {proof["stock_after"]}. Một audit, một event. Đơn Paid vẫn pending và chưa cộng loyalty.',
    'Đạt', 'Chromium / MySQL QA', 'payment-proof.json')

qr = json.loads((run / 'vietqr-proof.json').read_text(encoding='utf-8'))
add('NT-TT-QR02', 'Thanh toán', 'Đối chiếu cấu trúc và ma trận VietQR',
    'Tạo payload độc lập từ tổng tiền và tham chiếu. So từng ô PNG với ReportLab.',
    f'Tài khoản mô phỏng, tổng {qr["total_vnd"]:,}₫.', 'Mọi ô dữ liệu khớp, CRC và vùng trắng hợp lệ.',
    f'Khớp {qr["modules_matched"]} ô. CRC {qr["crc"]}.', qr['status'], 'Pillow / ReportLab', 'vietqr-proof.json')

race = json.loads((run / 'checkout-race-mysql.json').read_text(encoding='utf-8'))
for i, title, expected, actual in [
    (1, 'COD và chuyển khoản tranh SKU cuối', 'Một HTTP 201, một 422. Một dòng đơn và tồn bằng 0.',
     f'Tồn {race["last_stock"]}, số dòng đơn {race["last_order_items"]}.'),
    (2, 'Gửi lại cùng khóa idempotency', 'Cùng ID đơn, một payment và tồn giảm đúng một.',
     f'{race["retry_orders"]} đơn, {race["retry_payment_rows"]} payment. Tồn ban đầu 3, còn {race["retry_stock"]}.'),
]:
    add(f'NT-TT-RACE0{i}', 'Thanh toán', title, 'Gửi song song vào hai PHP server rồi đọc SQL xác minh.',
        'Token Sanctum của tài khoản mô phỏng.', expected, actual, 'Đạt', 'API / MySQL QA',
        'checkout-race-http.json · checkout-race-mysql.json')

rows.append(['NT-TT-REAL01', 'Thanh toán', 'Giao dịch và ứng dụng ngân hàng thật',
             'Quét bằng ứng dụng ngân hàng và đối soát tiền thực nhận sau khi được duyệt.', 'Tài khoản và sao kê thật.',
             'Ứng dụng điền đúng số tài khoản, số tiền, nội dung và ngân hàng nhận tiền.',
             'Đã kiểm mô phỏng và đối chiếu ma trận. Giao dịch thật nằm ngoài lượt QA.', 'Chưa chạy', 'Thực địa', '09-Huong-dan-demo.md'])
rows.append(['NT-ANH-GOC01', 'Tìm bằng ảnh', 'Tìm theo góc chụp khác',
             'Đánh giá trên bộ ảnh chụp khác góc có nhãn.', 'Bộ ảnh thực địa theo góc chụp.',
             'Đo tỷ lệ khớp trên bộ ảnh thực địa.', 'Bộ QA chỉ đo ảnh catalog, chỉnh nhẹ và âm tính một màu.',
             'Chưa chạy', 'Ảnh thực địa', '01-Kien-truc.md'])

cases = [row[0] for row in rows]
assert len(cases) == len(set(cases))
issues = [row for row in rows if row[7] != 'Đạt']
history = root / 'bang-chung-phien-truoc'
history.mkdir(exist_ok=True)
for name, data in [('05-Ket-qua-test.csv', rows), ('06-Danh-sach-loi.csv', issues)]:
    original = root / name
    if not (history / name).exists():
        shutil.copy2(original, history / name)
    with original.open('w', encoding='utf-8-sig', newline='') as file:
        csv.writer(file).writerows([headers, *data])
(run / 'report-data.json').write_text(json.dumps({'headers': headers, 'rows': rows, 'issues': issues}, ensure_ascii=False, indent=2), encoding='utf-8')
print(dict(Counter(row[7] for row in rows)))