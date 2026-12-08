
import csv, hashlib, json, re
from collections import Counter, defaultdict
from datetime import datetime
from pathlib import Path
from xml.etree import ElementTree as ET
import openpyxl

root = Path(__file__).resolve().parent
ev = root / 'evidence'
workbook_path = Path.home() / 'Downloads' / 'Test_Case_SneakerShop (1).xlsx'
book = openpyxl.load_workbook(workbook_path, read_only=True, data_only=False)
statuses = ('Đạt', 'Không đạt', 'Bị chặn', 'Chưa chạy')
original = []
for sheet in book:
    for n, cells in enumerate(sheet.values, 1):
        if not cells or not isinstance(cells[0], str) or not re.fullmatch(r'TC_[A-Z]+_\d+', cells[0]):
            continue
        original.append(dict(zip(('Mã TC','Tình huống','Ca kiểm thử','Điều kiện trước','Các bước kiểm thử','Dữ liệu kiểm thử','Kết quả mong đợi','Điều kiện sau'),cells[:8]),Sheet=sheet.title,**{'Dòng Excel':n}))
assert len(original) == len({r['Mã TC'] for r in original}) == 159

def write_csv(name, rows, fields):
    with (root/name).open('w',encoding='utf-8-sig',newline='') as f:
        w=csv.DictWriter(f,fieldnames=fields);w.writeheader();w.writerows(rows)
write_csv('Danh-muc-ca-goc.csv', original, ['Sheet','Dòng Excel','Mã TC','Tình huống','Ca kiểm thử','Điều kiện trước','Các bước kiểm thử','Dữ liệu kiểm thử','Kết quả mong đợi','Điều kiện sau'])

notes = defaultdict(list)
decisions = {}
def show(x):
    if x is None: return ''
    if isinstance(x,str): return re.sub(r'\x1b\[[0-9;]*m','',x)
    return json.dumps(x,ensure_ascii=False,separators=(', ', ': '))
def add(ids,tool,fixture,steps,actual,evidence,status=None):
    for case in ids.split():
        notes[case].append((tool,fixture,steps,show(actual),evidence))
        if status:
            decisions[case]=status
def read(name):
    f=ev/(name+'.json')
    return json.loads(f.read_text(encoding='utf8')) if f.exists() else []
def replay(name, allow='', extra='', rejected='', superseded='', tool='Playwright / Chromium', fixture='MySQL QA 3307'):
    for ix,r in enumerate(read(name),1):
        ids=r.get('id','')
        if not ids: continue
        for case in re.findall(r'\b(?:TC_[A-Z]+_\d+|AUDIT_[A-Z0-9_]+)\b',ids):
            if case in superseded.split(): continue
            expected=case in allow.split() or case in rejected.split()
            if r.get('status')!='Đạt' and case not in rejected.split():
                actual='Lượt kiểm chưa đủ để kết luận. '+show(r.get('actual'))
                expected=False
            else:
                actual=r.get('actual')
            state=(('Không đạt' if case in rejected.split() else 'Đạt') if expected else None)
            add(case,tool,(' · '.join(v for v in [fixture, r.get('viewport'), extra] if v)),
                r.get('steps',''),actual,f'evidence/{name}.json mục {ix}',state)
            if isinstance(actual,dict) and actual.get('image'):
                t,fx,st,obs,ref=notes[case][-1]
                notes[case][-1]=(t,fx,st,obs,ref+' | evidence/'+actual['image'])

add('AUDIT_TS_SMOKE','TestSprite MCP / CLI','8000 · khách · yêu cầu 1440×900',
    'Bootstrap frontend trên cổng 8000, tạo kế hoạch một ca, gọi generate_code_and_execute, thực thi lệnh CLI MCP trả về.',
    'Bootstrap hết 300 giây. MCP trả lệnh thực thi. Node trả EPERM khi lstat thư mục npm-cache/_npx. Không nhận run ID, trace hoặc bằng chứng browser của TestSprite trong lượt này.',
    'evidence/testsprite.json','Bị chặn')
add('AUDIT_HTTP_SMOKE','HTTP','8000 · GET công khai','Mở /, /dang-nhap, /san-pham và kiểm đường dẫn /login.',
    'GET / 200, /dang-nhap 200, /san-pham 200, /login 404. Sản phẩm đánh dấu QA qa-shoe-1 trên 8000 trả 404; trên 8091 và 8093 trả 200, ID 31 khớp MySQL QA.',
    'evidence/environment.json','Đạt')
replay('smoke','TC_HOME_001',fixture='8000 · chỉ đọc',superseded='AUDIT_SMOKE_BROWSER')
replay('catalog','TC_HOME_002 AUDIT_SMOKE_BROWSER TC_CAT_001 TC_CAT_002 TC_CAT_003 TC_CAT_004 TC_CAT_010 AUDIT_CLEAR_FILTERS TC_PDP_005 AUDIT_HTTP_NOT_FOUND',
       superseded='TC_HOME_003 TC_HOME_004')
replay('catalog-followup','TC_HOME_004',rejected='TC_HOME_003 AUDIT_CATALOG_PATH_CACHE')
# The outer OS mail app and mobile footer geometry were not observed with the browser runner.
for k in ['TC_HOME_006','TC_UI_005']:
    if k in notes:
        add(k,'Kiểm chứng còn lại','','', 'Cần kiểm ứng dụng email mặc định.' if k=='TC_HOME_006' else 'Cần kiểm cột footer trên mobile và thao tác bằng bàn phím.', '')
replay('shop','TC_REV_005 TC_PDP_002 TC_CHK_001 TC_BOT_001 TC_BOT_006')
replay('price','AUDIT_SKU_PRICE_CART AUDIT_SKU_PRICE_ORDER AUDIT_REPLAY_CHECKOUT TC_CART_009',tool='Playwright + HTTP API + MySQL',fixture='8091 · giá cha 500.000đ, SKU 650.000đ, SL 2')
replay('browser','TC_DASH_001 TC_AP_001 TC_AC_001 TC_AB_001 TC_AO_001')
replay('admin-filter','TC_AP_001')
replay('admin-actions','TC_AP_012 TC_AC_007 TC_AB_007')
replay('admin-crud','TC_AP_002 TC_AP_003 TC_AP_004 TC_AP_006 TC_AP_007 TC_AP_008 TC_AP_011 TC_AC_004 TC_AC_006 TC_AB_004 TC_AB_006')
accounts='accounts-retry' if read('accounts-retry') else 'accounts'
replay(accounts,'TC_LOGIN_001 TC_REG_001 TC_RESET_001 TC_LOGIN_004 TC_LOGIN_005 TC_REG_003 TC_REG_004 TC_ORD_002 TC_WISH_001 TC_CART_001 TC_CHK_009 TC_PRO_001 TC_PRO_002 TC_PRO_004 TC_PRO_005 TC_WISH_002 TC_WISH_003 TC_WISH_004 TC_PWD_001 TC_PWD_002 TC_PWD_003 TC_LOGIN_006 TC_LOGIN_002 TC_LOGIN_003 TC_RESET_003 TC_RESET_002 TC_MAIL_003')
replay('cart-flows','TC_CART_002 TC_CART_003 TC_CART_004 TC_CART_005 TC_CART_006 TC_CART_007 TC_CART_008 TC_PDP_003')
replay('dashboard-orders','TC_DASH_002 TC_DASH_003 TC_AO_002 TC_AU_001 TC_AU_002 TC_ORD_001 TC_ORD_003 AUDIT_ORDER_HISTORY TC_RT_001')
for n,r in enumerate(read('cart-flows'),1):
    if 'TC_ACART_003' in r.get('id','') and r.get('status')=='Đạt':
        add('TC_ACART_003','HTTP thực + Playwright','A và B fixture riêng','B gửi PUT và DELETE API vào dòng giỏ A, đọc lại API bằng token A.',
            r['actual'],f'evidence/cart-flows.json mục {n}','Không đạt')
for n,r in enumerate(read('concurrency'),1):
    ids={'last':'TC_CHK_008 AUDIT_CONCURRENT_LAST','duplicate':'AUDIT_CONCURRENT_DUPLICATE','cancel':'AUDIT_CONCURRENT_CANCEL'}[r['scenario']]
    tool='Hai tiến trình Laravel HTTP + MySQL/InnoDB'
    actual={'before':r['before'],'after':r['after'],'http':[x['status'] for x in r['responses']],
            'sessions_waiting':[x['id'] for x in r['mysql_connections'] if x['command']=='Execute']}
    add(ids,tool,'8091 + 8093, 3307; phiên A/B hoặc hai phiên admin; khóa fixture độc lập',
        {'last':'Khóa SKU cuối, gửi hai request checkout API thật đồng thời và giải phóng khóa.',
         'duplicate':'Khóa SKU, cùng A gửi hai checkout hai server, kiểm đơn và tồn.',
         'cancel':'Khóa order, hai phiên admin POST hủy đồng thời, sau đó đọc số đơn, trạng thái và tồn.'}[r['scenario']],
        actual,f'evidence/concurrency.json mục {n}',r['status'])

suite = ET.parse(ev/'laravel-isolated.xml')
tests = {t.attrib['name']:t for t in suite.findall('.//testcase')}
def unit(ids, fragments, steps, actual, status='Đạt'):
    hits=[t for name,t in tests.items() if any(f in name for f in fragments.split())]
    if not hits or any(any(t.find(k) is not None for k in ['failure','error','skipped']) for t in hits):
        return
    refs='evidence/laravel-isolated.xml · '+', '.join(t.attrib['name'] for t in hits)
    add(ids,'Laravel/PHPUnit + MySQL','Schema trống đã migrate, sneakershop_qa_acceptance_20261120:3307',steps,actual,refs,status)
unit('TC_ACL_001 TC_ACL_002','guest_cannot_access_admin ao_003_005_007',
     'GET /admin khách; khách thường GET nhiều trang admin bằng phiên xác thực.',
     'Khách chuyển 302 đến đăng nhập. Khách thường nhận 404 cho dashboard, sản phẩm, đơn, người dùng.')
unit('TC_AO_003 TC_AO_005 TC_AO_007','ao_003_005_007',
     'POST các trạng thái hợp lệ, trạng thái lạ và ID mất; đọc tồn sau mỗi lần.',
     'Đang xử lý và hoàn thành đều còn tồn 3. Hủy tăng lên 5; khôi phục về 3. Trạng thái lạ bị từ chối, ID không tồn tại trả 404.')
unit('TC_AO_004 TC_AO_006','ao_006_restore',
     'Hủy hai lần đơn SL 2, sau đó thử khôi phục đơn hai dòng khi SKU thứ hai thiếu tồn.',
     'Hủy lặp giữ tồn 5. Lần khôi phục hụt giữ trạng thái cancelled và tồn hai SKU 5, 1.')
unit('TC_CHK_005','both_shipping_boundaries',
     'Checkout web và API tại 499.999đ và 500.000đ; đọc phí và tổng lưu.',
     '499.999đ + 30.000đ = 529.999đ. 500.000đ + 0đ = 500.000đ. Cả hai kênh khớp.')
unit('TC_CHK_003','checkout_rejects_ward',
     'Gửi cặp tỉnh/phường fixture không cùng địa bàn.',
     'Validation từ chối ward_code; form trả luồng báo lỗi trên đúng trường.')
unit('TC_CHK_004','checkout_requires_each',
     'Bỏ lần lượt các trường địa chỉ bắt buộc; kiểm lỗi server. Lượt Chromium có biểu hiện lỗi tên/email và focus.',
     'Form từ chối province_code, ward_code và address_detail khi trống. Chromium thấy thông báo tên và chuyển focus về tên.')
unit('TC_CHK_007 AUDIT_STALE_CART','rejects_unavailable_cart',
     'SKU 0, SKU tắt, cha ẩn hoặc xóa mềm sau khi đã vào giỏ; POST qua web và API, đọc đơn và tồn cả hai dòng.',
     '8 tổ hợp bị từ chối. Web trả lỗi giỏ, API 422, số đơn của khách giữ 0 và SKU kiểm soát giữ nguyên tồn.')
unit('AUDIT_QUEUE_AFTER_COMMIT','queue_failure_after_commit',
     'Dùng fixture commit thật rồi mô phỏng lỗi enqueue sau ghi đơn, kiểm response web và API.',
     'Web trả chuyển hướng thành công, API 201, mỗi giỏ tạo đúng một đơn dù enqueue lỗi.')
unit('TC_CHK_010 TC_ORD_004 TC_AORD_003','order_ownership_and_empty_cart',
     'Khách khác yêu cầu trang thành công, chi tiết web/API và ID không tồn tại.',
     'Từng URL sở hữu sai trả 404, không trả dữ liệu đơn.')
unit('TC_AORD_002','order_ownership_and_empty_cart',
     'POST đặt hàng API thiếu trường, rồi với trường hợp giỏ rỗng.',
     'Cả hai trả 422, số đơn khách không tăng.')
unit('TC_AP_005','duplicate_sku_and_negative',
     'Gửi SKU lặp trong form và SKU sẵn có; gửi tồn -1 và 1,5.',
     'Bốn request lỗi được từ chối; tên sản phẩm, tồn 5 và giá 700.000đ không đổi.')
unit('TC_AP_009 AUDIT_ADMIN_ATOMIC_EDIT','foreign_variant_after_valid',
     'Sửa SP A với thumbnail mới và biến thể A hợp lệ trước ID từ SP B; so dữ liệu và tập ảnh sau lỗi.',
     'Lỗi variants.1.id. Tên A và tồn không thay đổi. Ảnh cũ còn; không còn ảnh tải mới sau rollback.')
unit('AUDIT_GALLERY_ROLLBACK','failed_gallery_insert',
     'Mô phỏng lỗi insert gallery sau khi tải thumbnail/gallery; đối chiếu DB và Storage fake.',
     'Lưu thất bại và rollback. Đường dẫn và file thumbnail cũ giữ nguyên; ảnh vừa tải được dọn.')
unit('TC_AC_005 TC_AB_005','soft_deleted_products_preserve',
     'Xóa danh mục/hãng khi SP liên kết đã xóa mềm và có đơn.',
     'Cả hai thao tác bị chặn; quan hệ với đơn, sản phẩm đã xóa mềm và ảnh giữ nguyên.')
unit('TC_CAT_005 TC_CAT_006','filter_options_and_combinations',
     'Tạo fixture phân biệt 2 tổ hợp size/màu, thử SKU tắt và hết hàng.',
     'Kết quả lọc loại trường hợp size/màu nằm ở hai SKU khác nhau. Size/màu từ SKU tắt và hết hàng không vào tập lựa chọn.')
unit('TC_CAT_007','search_price_sale_and_sort',
     'Chạy tìm kiếm kết hợp biên giá bán và kiểm các sản phẩm nằm/ngoài biên.',
     'Sản phẩm sale hợp lệ xuất hiện với giá từ trường sale; sản phẩm ngoài khoảng bị loại.')
unit('TC_CAT_008 TC_CAT_009','search_price_sale_and_sort',
     'Web kết hợp giá, tìm kiếm, sale, thứ tự giá và lọc.',
     'Các assertion về giá sale và thứ tự giá qua. Còn thiếu đối chiếu đầy đủ nổi bật/ẩn và các thứ tự ngoài giá.',None)
unit('TC_PRO_003','profile_rejects_ward',
     'Gửi phường không thuộc tỉnh khi cập nhật hồ sơ.',
     'Server từ chối với lỗi ward_code. Chưa xác minh phần bỏ trống ở UI.',None)
unit('TC_PWD_003','password_change',
     'Gửi sai mật khẩu cũ, xác nhận lệch và một request hợp lệ.',
     'Hai request sai bị từ chối. Request hợp lệ cập nhật được hash; hash cũ được giữ ở trường hợp sai.')
unit('TC_LOGIN_006','logout_invalidates_session',
     'Đăng xuất Laravel rồi truy cập lại đường dẫn được bảo vệ và đăng nhập lại.',
     'Session cũ mất quyền và người dùng có thể đăng nhập mới.')
unit('TC_RESET_004','password_change',
     'Gửi token giả, token hợp lệ, sau đó dùng lại token đã dùng.',
     'Token giả và token đã dùng bị từ chối; token hợp lệ đổi mật khẩu đúng một lần.')
unit('TC_REV_003 AUDIT_REVIEW_CANCELLED','cancelled_purchase_is_currently',
     'Gửi khi chưa mua, sau khi có đơn cancelled, rồi gửi trùng. Đọc số review.',
     'Chưa mua tạo 0. Đơn cancelled cho phép tạo 1. Lần trùng bị từ chối, số review vẫn 1.')
unit('TC_REV_002 TC_REV_004','rating_and_comment_boundaries',
     'Gửi đánh giá API với fixture đã mua, rating 0/6, comment 501/500 và gửi lại.',
     'Sai biên trả 422, request hợp lệ 201, trùng 422, đúng một bản ghi. Chưa đủ thao tác form web theo Excel.',None)
unit('TC_AR_002','rating_and_comment_boundaries',
     'POST JSON không mua, sai rating, comment dài, hợp lệ, sau đó lặp.',
     'Chưa mua 403. Sai dữ liệu và trùng 422. Tổng review hợp lệ tăng 1.')
unit('TC_AA_001 TC_AA_002 TC_AA_003 TC_AA_004 TC_AA_005','real_token_lifecycle',
     'Đăng ký, đăng nhập, đọc/sửa hồ sơ, đổi mật khẩu và thu hồi token; kiểm JSON/DB.',
     '201 đăng ký, 200 đăng nhập, sai mật khẩu 422. Cập nhật hợp lệ lưu; request thiếu tên bị từ chối. Token thiếu, sai và thu hồi trả 401.')
unit('TC_ACAT_002 TC_ACAT_003 TC_ACAT_004','public_catalog_and_hidden_slug',
     'GET API danh mục/hãng/danh sách và chi tiết sản phẩm, slug sai hoặc không hoạt động.',
     'API công khai trả JSON với sản phẩm và biến thể; chi tiết ẩn hoặc không tồn tại trả 404; filter dữ liệu loại mục không hoạt động.')
unit('TC_ACAT_001','public_catalog_and_hidden_slug api_uses_variants',
     'GET /api/products kết hợp filter cùng biến thể và xem payload phân trang.',
     'Tập kết quả lọc theo SKU khả dụng và giấu SKU ẩn. Còn thiếu đối chiếu toàn bộ page API với fixture >12.',None)
unit('TC_ACART_001 TC_ACART_002','tc_acart_001_002',
     'POST/GET/PUT/DELETE giỏ chủ sở hữu và POST sai biến thể hoặc số lượng vượt tồn.',
     '201 thêm, GET có subtotal 500.000đ, PUT tăng thành 2, DELETE bỏ dòng. SKU sai và SL 6 với tồn 5 đều 422.')
unit('TC_ACART_003','tc_acart_003_put',
     'Token khách B gọi PUT và DELETE dòng giỏ của A; xác nhận quantity A.',
     'PUT 422, DELETE 404. Dòng A vẫn tồn tại với quantity 1. Excel nêu mã 404 cho quyền sở hữu.',
     'Không đạt')
unit('TC_AW_001 TC_AW_002','tc_acart_001_002',
     'A bật/tắt sản phẩm bằng API, B đọc danh sách riêng; kiểm bảo vệ token.',
     'A nhận wished=true rồi false, B không có sản phẩm A. Các route API yêu cầu Sanctum.')
unit('TC_AORD_001','api_500000_free_shipping',
     'Checkout có SKU trên API, đọc lại chi tiết sau đổi size, color và SKU.',
     'POST trả 201. Chi tiết đọc lại giữ SKU, size, màu và giá tại thời điểm mua. Lượt giá 650.000đ có đối chiếu tồn thực.',None)
unit('TC_CLI_001 TC_CLI_002','generation_and_skip',
     'Chạy lệnh cho fixture 2 size × 2 màu, chạy lại rồi thử fixture không có legacy.',
     'Bốn SKU duy nhất, tồn 3=min(3,4), giá 800.000đ. Lần lặp không đổi snapshot, fixture không legacy giữ 0 SKU.')
unit('TC_CLI_003','repeated_force_preserves',
     'Chạy --force hai lần riêng cho một ID, so JSON toàn bộ variants, SKU xóa mềm và FK của cart/order.',
     'Cả hai exit 0 và bộ rows trước/sau bằng nhau. Giữ giá, tồn, ID, SKU xóa mềm và tham chiếu; kỳ vọng Excel mô tả sinh lại SKU hiện hành.',
     'Không đạt')
unit('TC_BOT_005','mocked_unavailable_and_throttle',
     'Mock dịch vụ lỗi trên Laravel. Gửi liên tiếp 21 request, đối chiếu UI mock.',
     '20 lần đầu JSON 503; lần 21 HTTP 429. Sau lỗi mock, Playwright thấy nút gửi khả dụng lại.')
unit('TC_BOT_007','dev_route_is_not_public',
     'GET /chatbot-test và đối chiếu route hiện hành.',
     'HTTP 404 và route không xuất hiện trong route:list. Widget vẫn chạy ở trang chủ.')
replay('http-boundaries','TC_BOT_004',tool='HTTP JSON + cookie/CSRF thật',fixture='8091 · không có khóa Gemini QA')
unit('TC_BOT_003','validation_is_json_and_service',
     'Mock nhà cung cấp cho thông điệp biên 500, gửi 501; xác minh JSON.',
     '500 được xử lý và trả 200 với mock, 501 trả 422. HTTP trực tiếp trống trả 422. Chưa xác minh đầy đủ thao tác trống và maxlength trên UI.',None)
add('TC_BOT_002','Gemini thật','QA không có credential được chỉ định','','Chưa gọi nhà cung cấp; có lượt kiểm mock và lỗi dịch vụ riêng.','evidence/environment.json','Bị chặn')

for n,r in enumerate(read('integrations'),1):
    actual=r['actual']
    if 'AUDIT_RT_TRANSPORT' in r['id']:
        add('AUDIT_RT_TRANSPORT TC_RT_002 TC_RT_003','Playwright / Chromium + HTTP','Bundle đang phục vụ · 8091 · 1440×900',
            'Đăng nhập A/B/admin; nghe socket và kiểm window.Echo khi tải trang.',actual,f'evidence/integrations.json mục {n}','Bị chặn')
        add('TC_RT_004','HTTP auth kênh','A/B/admin riêng','POST /broadcasting/auth, kiểm kênh đơn A và kênh admin.',actual.get('acl'),f'evidence/integrations.json mục {n}')
    if 'AUDIT_SKU_PRICE_EMAIL' in r['id']:
        add('AUDIT_SKU_PRICE_EMAIL TC_MAIL_001 TC_MAIL_004','Queue worker Laravel + Mailpit + MySQL','8091/3307/8026 · đơn fixture đúng giá 650.000đ',
            r['steps'], actual,f'evidence/integrations.json mục {n} | evidence/queue-worker.log',r['status'])
replay('realtime-qa-bundle','TC_RT_004 TC_MAIL_002',extra='Bundle Vite QA nạp riêng, WebSocket thật',tool='Playwright + Reverb + Mailpit')
for k in ['TC_RT_002','TC_RT_003']:
    if k in notes:
        decisions[k]='Bị chặn'
for n,r in enumerate(read('realtime-qa-bundle'),1):
    if 'TC_RT_002' in r.get('id','') or 'TC_RT_003' in r.get('id',''):
        add('AUDIT_RT_QA_BUILD','Playwright + Reverb','Bundle QA riêng 1440×900',
            r.get('steps',''),r.get('actual'),f'evidence/realtime-qa-bundle.json mục {n}',r['status'])
if not read('realtime-qa-bundle'):
    add('AUDIT_RT_QA_BUILD','Playwright + Reverb','Bundle Vite QA riêng','Build tách biệt và thử mở kết nối.',
        'Chưa có sự kiện websocket đủ bằng chứng.', 'evidence/realtime-bundle-identity.json','Bị chặn')

replay('password-flow','TC_PWD_001 TC_PWD_002 TC_RESET_002 TC_MAIL_003')
replay('review-gallery','TC_PDP_001 TC_PDP_004 TC_REV_004',rejected='TC_REV_002 TC_AR_001 AUDIT_REVIEW_CACHE')
replay('chatbot-ui','TC_BOT_003 TC_BOT_004 AUDIT_BOT_PENDING',extra='Ph?n h?i nh? cung c?p ???c mock t?i tr?nh duy?t')
replay('final-db-check','TC_CHK_006 AUDIT_REVIEW_CACHE_POST_CLEAR',tool='Laravel/MySQL + HTTP',fixture='8091 ? fixture ri?ng')
replay('supplement','TC_DASH_002 TC_DASH_003 TC_CHK_002 TC_AORD_001',rejected='AUDIT_ORDER_MODAL_A11Y')
replay('navigation','TC_UI_002 TC_UI_003 TC_UI_004 TC_UI_005 TC_REG_002')
for i,r in enumerate(read('navigation'),1):
    if r['id']=='TC_UI_001' and isinstance(r.get('actual'),dict) and r['actual'].get('defect'):
        add('TC_UI_001','Playwright + HTTP','1440x900 / QA',r['steps'],r['actual'],f'evidence/navigation.json m?c {i}','Kh?ng ??t')

# Routes and expanded test records are diagnostic evidence even when a whole Excel case was only partially exercised.
partial={
'TC_HOME_005':'Chưa có lượt UI trên cơ sở riêng không có sản phẩm công khai.',
'TC_UI_001':'Chưa bấm đủ dropdown/logo và đối chiếu từng hãng desktop.',
'TC_UI_002':'Đã mở/đóng menu mobile và đo chiều rộng; chưa kiểm mọi đường điều hướng trong menu.',
'TC_UI_003':'Tìm kiếm mobile chạy cùng TC_CAT_002. Thiếu kiểm riêng đầy đủ nút tìm trên cả hai kích thước.',
'TC_UI_004':'Đã đăng nhập khách và admin độc lập; chưa đối chiếu đủ trạng thái header/menu ba phiên.',
'TC_UI_006':'Đã kiểm focus modal admin và lỗi checkout; chưa kiểm đủ focus/thông báo toàn storefront.',
'TC_REG_002':'Đã kiểm phiên tự đăng nhập qua form; chưa đối chiếu tên người dùng xuất hiện ở menu.',
'TC_PDP_001':'Đã tải PDP nhiều lần và kiểm ảnh từ CRUD. Chưa thao tác gallery nhiều ảnh với đủ thông tin khu vực liên quan.',
'TC_PDP_004':'Đã bấm tăng/giảm tại ba viewport; thiếu lần bấm giảm dưới biên 1.',
'TC_CHK_002':'Đã chạy validate cặp tại server. Chưa thực hiện đổi tỉnh cũ sang tỉnh mới ngay trên form checkout.',
'TC_CHK_006':'Đã đặt COD trên ba viewport và xác minh SQL/API tiền, tồn. Chưa khớp toàn bộ xác nhận địa chỉ và giỏ rỗng theo ca Excel.',
'TC_REV_001':'Chưa đối chiếu trình bày sao và hai trạng thái có/không có review trên PDP.',
'TC_ACL_003':'Đã mở các phân hệ và kiểm kích thước, chưa bấm toàn bộ sidebar và đối chiếu trạng thái hiện hành.',
'TC_AC_002':'Đã tạo trên form và đọc danh sách, thiếu mở landing shop ngay khi danh mục mới hoạt động.',
'TC_AC_003':'Đã sửa tên/trạng thái và tải lại admin, thiếu đối chiếu đầy đủ ở shop.',
'TC_AB_002':'Đã tạo trên form và đọc danh sách, thiếu mở landing shop ngay khi hãng mới hoạt động.',
'TC_AB_003':'Đã sửa tên/trạng thái, thiếu đối chiếu trạng thái shop.',
'TC_AP_010':'Đã kiểm explicit status=0 và cờ featured trong DB, thiếu bật lại và kiểm lọc nổi bật.',
'TC_AR_001':'Đã POST 201 đối với người có dòng mua, thiếu kiểm cùng nội dung render trên web.',
}
for k,value in partial.items():
    if k not in decisions:
        add(k,'','','',value,'')

audits=[k for k in notes if k.startswith('AUDIT_')]
allcases=[(r['Sheet'],r['Mã TC']) for r in original]+[('Ca bổ sung',k) for k in audits]
fields=['Sheet','Mã TC','Công cụ','Fixture/viewport','Bước thực sự đã chạy','Kết quả quan sát','Bằng chứng','Trạng thái']
matrix=[]
for sheet,case in allcases:
    entries=notes[case]
    row={'Sheet':sheet,'Mã TC':case,'Trạng thái':decisions.get(case,'Chưa chạy')}
    for i,field in enumerate(fields[2:-1]):
        row[field]='\n'.join(dict.fromkeys(e[i] for e in entries if e[i]))
    if not row['Kết quả quan sát']:
        row['Kết quả quan sát']='Chưa có bằng chứng chạy hành vi riêng của mã này trong lượt hiện tại.'
    matrix.append(row)
write_csv('Ket-qua-theo-ma-ca.csv',matrix,fields)
by_sheet=defaultdict(Counter)
for r in matrix:
    by_sheet[r['Sheet']][r['Trạng thái']]+=1
original_counts=Counter(r['Trạng thái'] for r in matrix if r['Sheet']!='Ca bổ sung')
audit_counts=by_sheet['Ca bổ sung']
summary={ 'workbookSha256':hashlib.sha256(workbook_path.read_bytes()).hexdigest(), 'workbookCodes':len(original), 'auditCodes':len(audits), 'workbookStatuses':dict(original_counts), 'auditStatuses':dict(audit_counts), 'bySheet':{k:{s:v[s] for s in statuses} for k,v in by_sheet.items()}, 'laravelTests':len(tests), 'laravelAssertions':sum(int(t.attrib['assertions']) for t in tests.values()) }
(root/'Tong-hop.json').write_text(json.dumps(summary,ensure_ascii=False,indent=2),encoding='utf8')
table=['| Sheet | Đạt | Không đạt | Bị chặn | Chưa chạy | Tổng |','|---|---:|---:|---:|---:|---:|']
for sheet in [s.title for s in book]+['Ca bổ sung']:
    c=by_sheet[sheet];table.append('| '+sheet+' | '+' | '.join(str(c[s]) for s in statuses)+' | '+str(sum(c.values()))+' |')
def format_status(c): return ', '.join(f'{c[s]} {s}' for s in statuses)
left=defaultdict(list)
for row in matrix:
    if row['Trạng thái'] in ('Chưa chạy','Bị chặn'):
        left[(row['Sheet'],row['Trạng thái'])].append(row['Mã TC'])
pending='\n'.join(f"- **{sh} · {status}** — {', '.join(ids)}." for (sh,status),ids in left.items())
print(json.dumps(summary,ensure_ascii=False))

env = json.loads((ev/'environment.json').read_text(encoding='utf-8'))
src = env['artifact']
runtime = env['runtime']
timestamp = datetime.now().astimezone().isoformat(timespec='seconds')
catalog_issues=[r['actual'] for r in read('catalog-followup') if 'AUDIT_CATALOG_PATH_CACHE' in r['id']]
catalog_bullets='\n'.join(f"- `{d['landing']}` hiển thị {len(d['afterWarm'])} thẻ sau khi làm nóng danh sách chung. Có {len(d['mismatches'])} slug ngoài tập tham chiếu ({len(d['expected'])} mục). Truy vấn lọc tường minh trả {len(d['explicitlyFiltered'])} thẻ." for d in catalog_issues)
proof_rt=read('realtime-qa-bundle')
qa_rt_ok=any('TC_RT_003' in r['id'] and r['status']=='Đạt' for r in proof_rt)
qa_rt_text=('Bundle QA nạp riêng đã nhận sự kiện thật không F5, xác minh A đổi badge và B không nhận dữ liệu. Bằng chứng này dành cho bundle QA.' if qa_rt_ok else 'Bundle QA nạp riêng đã kết nối được Reverb. Xem từng bước đã có trong kết quả, gồm quyền kênh, thông báo và điều kiện phiên.')
routes=json.loads((ev/'routes.json').read_text(encoding='utf-8-sig'))
route_count=len(routes)
api_count=sum(r['uri'].startswith('api/') for r in routes)
cart_direct=any('TC_ACART_003' in r['id'] and r['status']=='Đạt' for r in read('cart-flows'))
cart_ref='[HTTP giỏ bằng phiên A/B](evidence/cart-flows.json)' if cart_direct else '[JUnit](evidence/laravel-isolated.xml)'
report=f"""# Nghiệm thu SneakerShop

**Thời điểm báo cáo** {timestamp}

**Kết luận** Chưa đủ điều kiện nghiệm thu toàn bộ. Lỗi danh mục/thương hiệu tái hiện được. Bundle đang phục vụ thiếu thiết lập Reverb phía trình duyệt. Smoke TestSprite và lượt gọi Gemini thật còn bị chặn.

Workbook có **159 ca** · {format_status(original_counts)}. Ca bổ sung có **{len(audits)} mã** · {format_status(audit_counts)}. Mỗi mã có một trạng thái tổng hợp. Ca mới chạy một phần giữ **Chưa chạy** nếu kỳ vọng gốc vẫn còn nhánh chưa xác minh.

- [Kết quả theo mã ca](Ket-qua-theo-ma-ca.csv) gồm đủ tám cột yêu cầu và dữ liệu thực quan sát.
- [Danh mục gốc theo sheet và dòng Excel](Danh-muc-ca-goc.csv) lưu điều kiện, bước, dữ liệu, kỳ vọng, điều kiện sau nguyên văn. Kết quả và trạng thái cũ không được nhập vào ma trận lượt mới.
- [Tổng hợp số liệu](Tong-hop.json) và [danh sách {route_count} route đã nạp, gồm {api_count} route API](evidence/routes.json).

## Bản và môi trường kiểm

- Có `artisan`; thư mục giải nén không có Git metadata, vì vậy không có commit, branch hay diff Git để ghi. SHA-256 ZIP tham chiếu `{env['sourceArchiveSha256']}`.
- Mã nguồn và lockfile được lấy dấu vân tay SHA-256 `{src['source_sha256']}`; manifest frontend `{src['frontend_manifest_sha256']}`. Cùng dấu vân tay ở đầu và cuối lượt. [Thông tin môi trường](evidence/environment.json).
- PHP {runtime['php']}, Laravel {runtime['laravel']}, MySQL {runtime['mysql']}. `8000` dùng cho GET công khai; `/dang-nhap` là trang đăng nhập thật. Fixture `qa-shoe-1` trả 404 trên 8000 và 200 trên hai HTTP QA 8091/8093. MySQL QA là `sneakershop_qa:3307`, datadir `qa/mysql-data`. Hai tiến trình QA dùng cùng instance MySQL. [Bằng chứng môi trường](evidence/environment.json).
- Dùng các phiên khách A, B, admin riêng. Viewport ghi theo từng lượt. Chromium chạy 1440×900, 390×844 và 320×568 ở các ca chính đã ghi, gồm trang chủ, lọc/phân trang, sản phẩm/giỏ/COD, widget và form admin. [Ảnh lọc trên 320×568](evidence/320x568-catalog-page2.png), [ảnh lỗi checkout trên 390×844](evidence/390x844-checkout-errors.png), [ảnh form admin trên 320×568](evidence/320x568-product-edit-before-save.png).
- **Laravel {len(tests)} test, {summary['laravelAssertions']} assertion**, schema `sneakershop_qa_acceptance_20261120` mới trên MySQL QA. Chạy migrate thông thường và giao dịch kiểm thử. Lượt đầu trên schema có dữ liệu tồn tại gặp ba assertion do token và lựa chọn lọc đã có từ fixture. Lượt schema trống loại được nhiễu đó. [JUnit lượt sạch](evidence/laravel-isolated.xml), [tóm tắt lượt đầu](evidence/laravel-preexisting.json).
- TestSprite bootstrap hết 300 giây. Lệnh chạy do MCP trả về gặp `EPERM` tại thư mục CLI trước khi có trình duyệt/TestSprite run ID. Log cũ có 401; lỗi lượt hiện tại là quyền truy cập. Smoke Playwright trên trang đang chạy xác minh ảnh sản phẩm decode được và CTA/thẻ mở được trang đích ở từng viewport. [TestSprite](evidence/testsprite.json), [smoke Chromium](evidence/smoke.json), [ảnh sản phẩm desktop](evidence/1440x900-product-image.png).
- Nguồn ứng dụng và Excel gốc không đổi. Test CLI có thao tác ghi vào đường dẫn cố định sẵn có `qa/evidence/cli-fixture-before.json`, vì vậy tệp bằng chứng QA cũ đó đã được test ghi lại. Phiên này chưa xác minh được nội dung trước đó để khôi phục. Các deliverable mới nằm riêng dưới thư mục báo cáo này.

## Bằng chứng trọng điểm

| Điểm kiểm | Quan sát thực tế | Bằng chứng |
|---|---|---|
| Giá SKU | Giá cha 500.000đ, đơn giá SKU 650.000đ, SL 2. Giỏ và checkout ghi 1.300.000đ, ship 0đ. Đơn fixture 126, dòng lưu đơn giá 650.000đ, tồn 5 → 3. API trả 200 cùng giá và tổng. Mailpit nhận thư đúng người nhận QA, mã đơn, SKU và tổng tiền. | [Giỏ/checkout/API/MySQL](evidence/price.json), [email](evidence/integrations.json) |
| Mua SKU cuối | Hai HTTP server và hai kết nối request ở trạng thái Execute dưới khóa fixture. Phản hồi 201/422, tồn 1 → 0, đúng một đơn pending. | [Đồng thời trên MySQL](evidence/concurrency.json) |
| Gửi lại checkout | Hai request cùng giỏ trả 201/422 và trừ đúng một SKU. Phát lại POST web hợp lệ trả 302 về cùng đơn 126, vẫn một đơn và tồn 3. | [Đồng thời](evidence/concurrency.json), [phát lại web](evidence/price.json) |
| Hủy đồng thời | Hai POST admin trả 302, một đơn chuyển cancelled, tồn 4 → 5. Ca hủy đơn SL 2 và khôi phục thiếu tồn được kiểm riêng bằng Laravel. | [Đồng thời](evidence/concurrency.json), [JUnit](evidence/laravel-isolated.xml) |
| Rollback khi sửa | Biến thể đúng đứng trước ID sai sản phẩm. Validation báo `variants.1.id`; tên và tồn giữ nguyên, ảnh cũ còn, ảnh tải mới không còn. Có ca inject lỗi insert gallery trên Storage fake. | [JUnit MySQL](evidence/laravel-isolated.xml) |
| Lịch sử và ảnh | Sau đổi SKU/size/màu, API vẫn đọc snapshot. Xóa mềm sản phẩm làm trang công khai trả 404, ảnh đang dùng của sản phẩm vẫn truy cập được và SKU đã mua còn trên API/admin. Chặn xóa danh mục/hãng liên quan ngay cả khi sản phẩm bị xóa mềm. | [CRUD admin](evidence/admin-crud.json), [JUnit](evidence/laravel-isolated.xml) |
| Phân trang thật | Cả ba viewport đã bấm trang 2. `search=QA shoe`, `size=42`, `sort=latest` được giữ, trang 1 có 12 mục, trang 2 không lặp slug, xóa lọc quay về URL sạch. | [Danh mục](evidence/catalog.json) |
| Chatbot HTTP | CSRF hợp lệ. Độ dài 0/501 trả JSON 422, độ dài 500 qua validation và trả 503 vì thiếu cấu hình Gemini QA. Laravel mock 500 trả 200, lần gửi 21 trả 429. Chromium mock kiểm nút gửi mở lại sau lỗi và markup hiển thị thành text. | [HTTP thực](evidence/http-boundaries.json), [UI mock](evidence/shop.json), [JUnit](evidence/laravel-isolated.xml) |
| Email/queue | Trước worker có 22 job; sau worker 0 job chờ, 22 DONE, 0 FAIL. Mailpit từ 65 lên 76 thư và tìm thấy thư đúng đơn giá fixture. | [Job và hộp thư](evidence/integrations.json), [worker](evidence/queue-worker.log) |
| Realtime | HTTP auth kênh đơn A: A/admin 200, B 403. Kênh admin: admin 200, A/B 403. Bundle hiện hành không khởi tạo Echo. {qa_rt_text} | [HTTP và bundle đang phục vụ](evidence/integrations.json), [dấu vân tay bundle QA](evidence/realtime-bundle-identity.json) |

## Lỗi website

### Mức cao · Danh mục hoặc hãng trả sai sản phẩm

Mã `TC_HOME_003` và `AUDIT_CATALOG_PATH_CACHE`. Mở danh sách chung, rồi bấm category/brand trên trang chủ với cache đã có. Trang hiện nhóm được chọn nhưng thẻ sản phẩm có thể thuộc nhóm khác. Thử độc lập lại trên QA với cùng query ở danh sách chung và landing theo slug.

{catalog_bullets}

Điểm nghi vấn là `routes/web.php:49` và `:53` merge slug vào request, trong khi `app/Http/Controllers/ProductController.php:20` tạo cache key từ query string. Đề xuất đưa route và các bộ lọc đã chuẩn hóa vào khóa cache, rồi kiểm hồi quy cold/warm cho category, brand và danh sách chung. [Bằng chứng so slug và HTTP API](evidence/catalog-followup.json).

## Khác biệt giữa kỳ vọng Excel và hành vi đã chạy

- **Trung bình · `TC_ACART_003`**. Excel nêu 404 khi B yêu cầu cart item của A. API trả PUT 422 và DELETE 404, dòng A nguyên trạng. Kiểm hợp đồng của `PUT /api/cart/{{id}}` tại `app/Http/Controllers/Api/CartController.php` và `app/Services/CartService.php`. Nếu 404 là hợp đồng đã duyệt, làm cho hai phương thức nhất quán. {cart_ref}.
- **Trung bình · `TC_CLI_003`**. Excel kỳ vọng sinh lại từ legacy. Chạy hai lần trên fixture cô lập cho thấy lệnh giữ ID, giá, tồn, dòng đã xóa mềm và khóa ngoại. Cần chốt ngữ nghĩa `--force` với bên nghiệm thu trước khi sửa lệnh hoặc cập nhật workbook. Điểm đối chiếu `app/Console/Commands/GenerateProductVariants.php`. [JUnit](evidence/laravel-isolated.xml).
- **Ghi chú phạm vi**. `TC_BOT_007` còn nhắc view thiếu trong ZIP. Ứng dụng hiện trả 404 vì route thử đã gỡ. `TC_CART_009` mô tả giá web lấy theo sản phẩm cha, nhưng lượt fixture 500.000đ/650.000đ đã quan sát dùng giá SKU. Chưa thay các kỳ vọng gốc. Đơn cancelled vẫn cho phép viết đánh giá trong test MySQL, cần diễn giải cụm “đã mua” nếu trạng thái này cần bị loại. [Routes](evidence/routes.json), [ca giá](evidence/price.json), [JUnit](evidence/laravel-isolated.xml).

## Trở ngại môi trường

- **Cao · TestSprite smoke**. MCP khởi tạo và trả lệnh CLI, nhưng Node bị từ chối đọc thư mục cài đặt đã nêu. Cần cho runner chạy được CLI TestSprite trong môi trường workspace. Ca chưa có run ID và kết quả browser TestSprite. [Bằng chứng](evidence/testsprite.json).
- **Cao · Realtime của bundle đang phục vụ**. Tải dashboard bằng phiên admin và trang shop của khách. `window.Echo` không được khởi tạo, không mở WebSocket. `resources/js/app.js:16` yêu cầu `VITE_REVERB_APP_KEY` lúc build. Cần cấu hình biến Vite theo môi trường và phát hành bundle tương ứng, sau đó chạy lại hai luồng giao nhận sự kiện trên bundle nghiệm thu. [Quan sát lúc tải](evidence/integrations.json), [bundle QA riêng](evidence/realtime-bundle-identity.json).
- **Trung bình · Gemini thật**. Không có credential QA được chỉ định. Endpoint đã kiểm trực tiếp với khóa trống và mock. Ca gợi ý sản phẩm thật cần credential QA hợp lệ được cấu hình tại môi trường. [HTTP](evidence/http-boundaries.json).

## Tổng hợp theo sheet

{chr(10).join(table)}

## Các mã còn chờ

{pending}

**Không áp dụng theo route hiện hành**. Thanh toán online, chỉnh sửa/xóa người dùng qua trang quản trị, và route demo chatbot đã gỡ. Trang người dùng admin có chức năng danh sách. Kiểm tra liên kết mailto có trong phạm vi, thao tác đăng ký newsletter vào DB không thuộc nghiệp vụ hiện hành. [Danh sách route](evidence/routes.json).
"""
(root/'Bao-cao-nghiem-thu.md').write_text(report,encoding='utf-8')
