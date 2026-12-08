import csv
import hashlib
import json
import re
import xml.etree.ElementTree as ET
from collections import Counter, defaultdict
from pathlib import Path

root = Path(__file__).resolve().parent
ev = root / 'evidence'
statuses = ('Đạt', 'Không đạt', 'Bị chặn', 'Chưa chạy')
with (root/'Danh-muc-ca-goc.csv').open(encoding='utf-8-sig', newline='') as f:
    original = list(csv.DictReader(f))
assert len(original) == len({r['Mã TC'] for r in original}) == 159
known_ids = {r['Mã TC'] for r in original}
notes = defaultdict(list)
decisions = {}

def scrub(s):
    return re.sub(r'\b[\w.+%-]+@[\w.-]+\.[A-Za-z]{2,}\b','[email QA]',re.sub(r'\x1b\[[0-9;]*m','',s))

def show(x):
    if x is None: return ''
    if isinstance(x,str): return scrub(x)
    return scrub(json.dumps(x,ensure_ascii=False,separators=(', ', ': ')))

def add(ids,tool,fixture,steps,actual,evidence,status=None):
    for case in ids.split():
        if not (case in known_ids or case.startswith('AUDIT_')): continue
        notes[case].append((tool,fixture,scrub(steps),show(actual),evidence))
        if status:
            decisions[case]=status

def read(name):
    f=ev/(name+'.json')
    if not f.exists(): return []
    return json.loads(f.read_text(encoding='utf-8-sig'))

def replay(name, allow='', extra='', rejected='', superseded='', tool='Playwright / Chromium', fixture='MySQL QA 3307'):
    for ix,r in enumerate(read(name),1):
        ids=r.get('id','')
        for case in re.findall(r'\b(?:TC_[A-Z]+_\d+|AUDIT_[A-Z0-9_]+)\b',ids):
            if case in superseded.split(): continue
            actual=r.get('actual')
            good=r.get('status')=='Đạt'
            wrong=r.get('status')=='Không đạt' and case in rejected.split() and isinstance(actual,dict)
            state='Không đạt' if wrong else 'Đạt' if good and case in allow.split() else None
            if not good and not wrong:
                actual='Kết quả lượt kiểm chưa đủ để chốt. '+show(actual).split('Call log:')[0][:320]
            evidence=f'evidence/{name}.json mục {ix}'
            if isinstance(actual,dict) and actual.get('image') and (ev/actual['image']).exists():
                evidence+=' | evidence/'+actual['image']
            step=r.get('steps','')
            if name=='final-db-check' and case=='TC_CHK_006':
                step='Đọc đơn COD của fixture giá SKU từ MySQL, đối chiếu địa chỉ, giỏ và tồn.'
            add(case,tool,' · '.join(v for v in [fixture, r.get('viewport'), extra] if v),step,actual,evidence,state)

add('AUDIT_TS_SMOKE','TestSprite MCP và CLI','8000, khách, yêu cầu 1440×900',
    'Gọi generate_code_and_execute cho đúng AUDIT_TS_SMOKE rồi chạy lệnh CLI do MCP trả về một lần.',
    'CLI exit 1, Access denied. Không có raw report, mã lượt chạy hay bằng chứng trình duyệt.',
    'evidence/testsprite.json','Bị chặn')
add('AUDIT_HTTP_SMOKE','HTTP curl','8000 và 8091, GET công khai',
    'Yêu cầu /, /dang-nhap, /login, /san-pham và asset ảnh.',
    'Cổng 8000 trả 200 cho trang chủ, đăng nhập /dang-nhap, danh sách và SVG. /login trả 404. Trên QA 8091, sản phẩm fixture trả 200.',
    'evidence/http-smoke.json','Đạt')
replay('smoke','TC_HOME_001',superseded='AUDIT_SMOKE_BROWSER',fixture='8091 · 24 sản phẩm QA')
for ix,r in enumerate(read('smoke'),1):
    if r.get('id')=='AUDIT_SMOKE_BROWSER':
        result=r['actual']
        if isinstance(result,dict):
            add('AUDIT_HOME_IMAGE_CLICK_QA','Playwright / Chromium','8091 · '+r['viewport'],r['steps'],result,f'evidence/smoke.json mục {ix} | evidence/{result["image"]}','Đạt' if r['viewport']!='1440x900' else None)
        else:
            add('AUDIT_HOME_IMAGE_CLICK_QA','Playwright / Chromium','8091 · '+r['viewport'],r['steps'],
                'Ảnh giải mã được. Khi click giữa link ảnh, nút yêu thích chiếm vùng click và Playwright hết thời gian chờ.',
                f'evidence/smoke.json mục {ix} | evidence/1440x900-product-image.png')
if any(x.get('viewport')=='1440x900' and x.get('id')=='AUDIT_SMOKE_BROWSER' and 'intercepts pointer events' in show(x.get('actual')) for x in read('smoke')):
    decisions['AUDIT_HOME_IMAGE_CLICK_QA']='Không đạt'
replay('catalog','TC_HOME_002 AUDIT_SMOKE_BROWSER TC_CAT_001 TC_CAT_002 TC_CAT_003 TC_CAT_004 TC_CAT_010 AUDIT_CLEAR_FILTERS TC_PDP_005 AUDIT_HTTP_NOT_FOUND',
       superseded='TC_HOME_003 TC_HOME_004')
replay('catalog-followup','TC_HOME_004 TC_UI_005',rejected='TC_HOME_003 AUDIT_CATALOG_PATH_CACHE')
replay('catalog-matrix','TC_CAT_008 TC_CAT_009 TC_ACAT_001 TC_AP_010 TC_ACL_003')
replay('shop','TC_REV_005 TC_PDP_002 TC_PDP_004 TC_CHK_001 TC_BOT_001 TC_BOT_006')
replay('price','AUDIT_SKU_PRICE_CART AUDIT_SKU_PRICE_ORDER AUDIT_REPLAY_CHECKOUT TC_CART_009',tool='Playwright + HTTP API + MySQL',fixture='8091 · giá cha 500.000đ, SKU 650.000đ, SL 2')
replay('browser','TC_DASH_001 TC_AP_001 TC_AC_001 TC_AB_001 TC_AO_001')
replay('admin-filter','TC_AP_001')
replay('admin-actions','TC_AP_012 TC_AC_007 TC_AB_007')
replay('admin-crud','TC_AP_002 TC_AP_003 TC_AP_004 TC_AP_006 TC_AP_007 TC_AP_008 TC_AP_011 TC_AC_004 TC_AC_006 TC_AB_004 TC_AB_006')
replay('accounts-retry','TC_LOGIN_001 TC_REG_001 TC_RESET_001 TC_LOGIN_004 TC_LOGIN_005 TC_REG_003 TC_REG_004 TC_ORD_002 TC_WISH_001 TC_CART_001 TC_CHK_009 TC_PRO_001 TC_PRO_002 TC_PRO_004 TC_PRO_005 TC_WISH_002 TC_WISH_003 TC_WISH_004 TC_LOGIN_002 TC_LOGIN_003 TC_RESET_003')
replay('cart-flows','TC_CART_002 TC_CART_003 TC_CART_004 TC_CART_005 TC_CART_006 TC_CART_007 TC_CART_008 TC_PDP_003')
replay('dashboard-orders','TC_DASH_002 TC_DASH_003 TC_AO_002 TC_AU_001 TC_AU_002 TC_ORD_001 TC_ORD_003 AUDIT_ORDER_HISTORY TC_RT_001')
for n,r in enumerate(read('cart-flows'),1):
    if 'TC_ACART_003' in r.get('id','') and r.get('status')=='Đạt':
        add('TC_ACART_003','HTTP thực + Playwright','A và B fixture riêng',
            'B gửi PUT rồi DELETE vào dòng giỏ của A. A đọc lại dòng bằng token của mình.',
            r['actual'],f'evidence/cart-flows.json mục {n}','Không đạt')
for n,r in enumerate(read('concurrency'),1):
    ids={'last':'TC_CHK_008 AUDIT_CONCURRENT_LAST','duplicate':'AUDIT_CONCURRENT_DUPLICATE','cancel':'AUDIT_CONCURRENT_CANCEL'}[r['scenario']]
    actual={'before':r['before'],'after':r['after'],'http':[x['status'] for x in r['responses']],
            'mysql_session_ids':[x['id'] for x in r['mysql_connections']], 'requests':[x['port'] for x in r['requests']]}
    add(ids,'Hai tiến trình Laravel HTTP + MySQL/InnoDB','8091 + 8093 · khóa fixture và kết nối độc lập',
        {'last':'Khóa SKU cuối rồi gửi đồng thời hai checkout API bằng A/B, kiểm MySQL sau khi nhả khóa.',
         'duplicate':'Khóa SKU rồi gửi đồng thời hai checkout API cùng A qua hai cổng, kiểm đơn và tồn.',
         'cancel':'Khóa dòng đơn rồi gửi hai request admin hủy qua hai cổng, kiểm số đơn, trạng thái và tồn.'}[r['scenario']],
        actual,f'evidence/concurrency.json mục {n}',r['status'])

tests = {t['test']:t for t in read('laravel-mysql')}
def unit(ids, fragments, steps, actual, status='Đạt'):
    hits=[t for name,t in tests.items() if any(f in name for f in fragments.split())]
    if not hits or any(t['status']!='Đạt' for t in hits): return
    refs='evidence/laravel-mysql.json · '+', '.join(t['test'] for t in hits)
    add(ids,'Laravel/PHPUnit + MySQL','sneakershop_qa_phpunit_20261121:3307 · transaction fixture',steps,actual,refs,status)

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
replay('review-gallery','TC_PDP_001 TC_PDP_004 TC_REV_004',rejected='TC_REV_002 TC_AR_001 AUDIT_REVIEW_CACHE')
replay('chatbot-ui','TC_BOT_003 TC_BOT_004 AUDIT_BOT_PENDING',extra='Phản hồi nhà cung cấp được mô phỏng ở trình duyệt')
replay('password-flow','TC_PWD_001 TC_PWD_002 TC_PWD_003 TC_RESET_002 TC_MAIL_003')
replay('navigation','TC_UI_002 TC_UI_003 TC_UI_004 TC_UI_005 TC_REG_002')
replay('final-ui','TC_HOME_005 TC_REV_001 TC_UI_004 TC_UI_006 TC_PRO_003',rejected='TC_UI_001')
replay('final-db-check','TC_CHK_006 AUDIT_REVIEW_CACHE_POST_CLEAR',tool='Laravel/MySQL + HTTP',fixture='8091 · fixture riêng')
replay('supplement','TC_DASH_002 TC_DASH_003 TC_CHK_002 TC_AORD_001',rejected='AUDIT_ORDER_MODAL_A11Y')
replay('last-checks','TC_DASH_001 TC_RT_001 TC_AP_001 TC_AO_001 TC_AC_001 TC_AB_001 TC_AU_001 TC_AU_002 TC_PDP_005 AUDIT_HTTP_NOT_FOUND TC_LOGIN_006')
replay('last-targeted','TC_CHK_004 TC_AC_002 TC_AC_003 TC_AB_002 TC_AB_003 AUDIT_ORDER_HISTORY_ADMIN TC_AO_002 TC_AU_001 TC_AU_002')
replay('mail-content','TC_MAIL_002',tool='HTTP Mailpit + MySQL',fixture='8026, địa chỉ nhận QA')
add('TC_BOT_002','Gemini thật','Không có credential Gemini QA','','Lượt gọi nhà cung cấp chưa thực hiện. HTTP trực tiếp trả lỗi dịch vụ; phản hồi thành công đã có mock.','evidence/http-boundaries.json','Bị chặn')
replay('mailto','TC_HOME_006',tool='Playwright / Chromium CDP',fixture='8000, công khai')
for n,r in enumerate(read('integrations'),1):
    a=r['actual']
    if 'AUDIT_RT_TRANSPORT' in r['id']:
        add('AUDIT_RT_TRANSPORT','Playwright / Chromium + HTTP','Bundle đang phục vụ trên Laravel QA, 1440×900',
            r['steps'],a,f'evidence/integrations.json mục {n}','Bị chặn' if not a.get('ws') else None)
        add('TC_RT_004','HTTP auth kênh','Ba phiên A/B/admin',
            'Gửi POST /broadcasting/auth với CSRF hợp lệ cho kênh đơn của A và kênh admin.',
            a.get('acl'),f'evidence/integrations.json mục {n}')
    if 'AUDIT_SKU_PRICE_EMAIL' in r['id']:
        add('AUDIT_SKU_PRICE_EMAIL TC_MAIL_001 TC_MAIL_004','Queue worker Laravel + Mailpit + MySQL','8091/3307/8026 · 2 × 650.000đ',
            r['steps'],a,f'evidence/integrations.json mục {n} | evidence/queue-worker.log',r['status'])
for n,r in enumerate(read('realtime-final'),1):
    extra='evidence/realtime-final.json mục '+str(n)
    if 'TC_RT_002' in r['id'] and r['id'].endswith('-connect'):
        add('AUDIT_RT_QA_BUILD','Playwright + Reverb','Bundle QA build riêng, 1440×900',
            'Nạp asset JS chứa cấu hình realtime của QA, kiểm chứng kết nối và đăng ký kênh admin.',
            r['actual'],extra+' | evidence/realtime-bundle-identity.json',r['status'])
    elif r['status']=='Đạt':
        add(r['id'],'Playwright + Laravel worker + Reverb + Mailpit','Bundle QA build riêng, 1440×900, A/B/admin',
            r['steps'],r['actual'],extra+' | evidence/realtime-bundle-identity.json',r['status'])
    else:
        add(r['id'],'Playwright + Reverb','Bundle QA build riêng, 1440×900',
            r['steps'],r['actual'],extra)
if (ev/'realtime-final-admin-notification.png').exists():
    add('TC_RT_002','Playwright','1440×900','Chụp thông báo nhận được từ Reverb trước thao tác mở đơn.','Có mục của đơn fixture.','evidence/realtime-final-admin-notification.png')
if (ev/'realtime-final-customer-status.png').exists():
    add('TC_RT_003','Playwright','1440×900','Đọc badge trên tài liệu ban đầu sau khi worker phát sự kiện.','Badge chuyển sang Đang xử lý.','evidence/realtime-final-customer-status.png')

partials={
 'TC_HOME_006':'Đã thấy mailto đúng định dạng trên web. Chưa xác nhận cửa sổ ứng dụng email mặc định sau click.',
 'TC_CHK_004':'Đã kiểm một số trường và lỗi email. Còn đối chiếu toàn bộ trường, dữ liệu hợp lệ giữ lại và số đơn ở cùng lượt.',
 'TC_AC_002':'Còn mở đường dẫn shop của danh mục mới khi đang hoạt động.',
 'TC_AC_003':'Còn đối chiếu danh mục đang hoạt động và sau khi ẩn ở bộ lọc storefront.',
 'TC_AB_002':'Còn mở đường dẫn shop của thương hiệu mới khi đang hoạt động.',
 'TC_AB_003':'Còn đối chiếu thương hiệu đang hoạt động và sau khi ẩn ở bộ lọc storefront.',
 'TC_DASH_001':'Còn xác nhận bố cục biểu đồ, bảng và bốn KPI ở các viewport thiếu bằng chứng.',
 'TC_AC_001':'Còn bấm phân trang trong danh sách và đối chiếu dữ liệu form sửa.',
 'TC_AB_001':'Còn bấm phân trang trong danh sách và đối chiếu dữ liệu form sửa.',
 'TC_AO_001':'Còn bấm trang 2 với bộ lọc trạng thái và kiểm badge.',
 'TC_AO_002':'Còn đối chiếu trọn vẹn thông tin người nhận và các lựa chọn theo trạng thái. Đã phát hiện lỗi riêng về Escape và aria-hidden.',
 'TC_AU_001':'Còn kiểm cột vai trò theo bản ghi QA và không hiển thị mật khẩu.',
 'TC_AU_002':'Còn xác minh thứ tự mới nhất và không lặp giữa hai trang.',
}
if 'TC_CHK_004' in decisions and not any(x.get('id')=='TC_CHK_004' and x.get('status')=='Đạt' for x in read('last-targeted')):
    decisions.pop('TC_CHK_004')
for k,msg in partials.items():
    if k not in decisions:
        add(k,'','','',msg,'')

audit_ids=[k for k in notes if k.startswith('AUDIT_')]
pairs=[(r['Sheet'],r['Mã TC']) for r in original]+[('Ca bổ sung',k) for k in audit_ids]
fields=['Sheet','Mã TC','Công cụ','Fixture/viewport','Bước thực sự đã chạy','Kết quả quan sát','Bằng chứng','Trạng thái']
rows=[]
stats=defaultdict(Counter)
for sheet,k in pairs:
    stack=notes[k]
    merged=['\n'.join(dict.fromkeys(v[i] for v in stack if v[i])) for i in range(5)]
    state=decisions.get(k,'Chưa chạy')
    if not merged[3]:
        merged[3]='Chưa có bằng chứng thực thi cho ca này.'
    rows.append(dict(zip(fields,[sheet,k,*merged,state])))
    stats[sheet][state]+=1
total=sum(stats.values(),Counter())
with (root/'Ket-qua-theo-ma-ca.csv').open('w',encoding='utf-8-sig',newline='') as f:
    w=csv.DictWriter(f,fieldnames=fields)
    w.writeheader()
    w.writerows(rows)
summary={'originalCases':len(original),'supplementalCases':len(audit_ids),'total':{s:total[s] for s in statuses},
         'bySheet':{sh:{s:c[s] for s in statuses} for sh,c in stats.items()},
         'unresolved':[{'sheet':r['Sheet'],'id':r['Mã TC'],'status':r['Trạng thái']} for r in rows if r['Trạng thái'] in ('Bị chặn','Chưa chạy')]}
(root/'Tong-hop.json').write_text(json.dumps(summary,ensure_ascii=False,indent=2),encoding='utf8')

titles={r['Mã TC']:r['Ca kiểm thử'] for r in original}
md=[
 '# Báo cáo nghiệm thu SneakerShop',
 '',
 'Lượt kiểm ngày 21/11/2026 (Asia/Saigon). Các mã gốc và kỳ vọng được đọc trực tiếp từ workbook. Kết quả dùng bằng chứng trong thư mục lượt kiểm này.',
 '',
 f'**{len(rows)} ca** gồm {len(original)} mã gốc trên 31 sheet và {len(audit_ids)} ca bổ sung. '+' · '.join(f'{total[s]} {s}' for s in statuses)+'.',
 '',
 'Xem [kết quả theo mã ca](Ket-qua-theo-ma-ca.csv), [danh mục nguyên gốc](Danh-muc-ca-goc.csv) và [tổng hợp có cấu trúc](Tong-hop.json).',
 '',
 '## Phạm vi và môi trường',
 '',
 '- Bản thư mục tại C:/laragon/www/LTMNM_WebBanGiay-main có artisan và không có metadata Git. Định danh bằng SHA-256 của manifest 177 tệp: C64E9D731F9D422A10C84204CFB70423CF9F65E6B2CB8329CBD4BD878F079F69. [Manifest](evidence/source-sha256.txt).',
 '- Workbook gốc tìm thấy trong Downloads. SHA-256 9C63B9469D4DDF37E3E0F0D2B25AEA763AABE4A04B74B7DC1F252C0B6894790F. CSV danh mục giữ tên sheet, số dòng, mã, điều kiện và kỳ vọng.',
 '- Cổng 8000 ban đầu chưa kết nối, sau đó trả 200 cho /, /dang-nhap, /san-pham và asset SVG. Các ca ở cổng này dùng GET công khai. Phiên web ghi dữ liệu ở 8091 và 8093 dùng MySQL 8.4.3 trên 3307, schema sneakershop_qa_acceptance_20261121. Schema trống mở ở 8094. PHPUnit có schema riêng. [HTTP](evidence/http-smoke.json) · [Routes](evidence/routes.json).',
 '- TestSprite MCP nhận đúng một ca smoke. CLI trả Access denied, exit 1, trước khi sinh raw report hoặc ID lượt chạy. Chromium chạy thay thế ở 1440×900, 390×844 và 320×568 theo từng dòng kết quả. [TestSprite](evidence/testsprite.json) · [Smoke Chromium](evidence/smoke.json).',
 '- PHPUnit trên MySQL chạy 53 test, 556 assertion, 0 lỗi và 0 ca bỏ qua. Lượt đầu khởi chạy với APP_ENV local gây 419 trong harness; lần xác minh chạy với APP_ENV testing. [JUnit đã rút gọn](evidence/laravel-mysql.json).',
 '- Ca dùng fixture ghi đã được chạy trên các schema mới, khởi tạo bằng migrate và fixture tổng hợp. Bộ test CLI dùng fixture transaction. Đối chiếu cuối lượt cho thấy 177 tệp nguồn trong manifest và workbook gốc giữ nguyên. [Đối chiếu SHA-256](evidence/provenance-check.json).',
 '',
 '## Kết quả theo sheet',
 '',
 '| Sheet | Đạt | Không đạt | Bị chặn | Chưa chạy | Tổng |',
 '|---|---:|---:|---:|---:|---:|'
]
for sh,c in stats.items():
    md.append('| '+sh+' | '+' | '.join(str(c[s]) for s in statuses)+f' | {sum(c.values())} |')
md.append('| **Tổng** | '+' | '.join(str(total[s]) for s in statuses)+f' | {len(rows)} |')
md.extend([
 '',
 '## Tiền, tồn và lịch sử đơn',
 '',
 '- Cha 500.000đ, SKU 650.000đ, SL 2. Giỏ và checkout hiện 1.300.000đ, phí ship 0đ. MySQL và API trả đơn giá 650.000đ, SL 2 và tổng 1.300.000đ. Tồn 5 xuống 3. Gửi lại checkout đưa về cùng đơn, số đơn và tồn giữ nguyên. Worker xử lý hàng đợi và Mailpit nhận email có SKU và tổng tương ứng. [Giỏ, checkout, DB và API](evidence/price.json) · [Email](evidence/integrations.json).',
 '- Hai tiến trình 8091/8093, InnoDB và khóa điều phối độc lập. Tranh SKU cuối trả một 201, một 422, đúng một đơn, tồn 1 xuống 0. Hủy cùng đơn hai lần trả 302 cả hai, còn một đơn cancelled và tồn 4 lên 5. Ca gửi lặp đồng thời giữ đúng một đơn. [Kết nối, request và số liệu](evidence/concurrency.json).',
 '- Sửa sản phẩm với dòng hợp lệ đứng trước ID của sản phẩm khác trả lỗi variants.1.id. Sản phẩm, SKU và ảnh cũ giữ nguyên, file mới được dọn. Kiểm đường đi rollback của gallery bằng lỗi insert giả lập và Storage fake. [MySQL/PHPUnit](evidence/laravel-mysql.json).',
 '- Sản phẩm QA đã đổi SKU, size, màu rồi xóa mềm. Khách vẫn xem dữ liệu lúc mua trên trang đơn. MySQL và API còn giữ giá, SKU, size và màu. Ảnh sản phẩm mới còn truy cập được sau xóa mềm. Trang admin cũng được đối chiếu đúng người nhận tổng hợp và snapshot của cùng đơn. [CRUD](evidence/admin-crud.json) · [Lịch sử khách](evidence/dashboard-orders.json) · [Lịch sử admin](evidence/last-targeted.json).',
 '',
 '## Lỗi website',
 '',
 '| Mức độ | Ca | Bước tái hiện và bằng chứng | Vị trí nghi vấn và đề xuất |',
 '|---|---|---|---|',
 '| Cao | TC_HOME_003, TC_UI_001, AUDIT_CATALOG_PATH_CACHE | Làm nóng trang danh sách rồi bấm danh mục hoặc hãng ở trang chủ hoặc menu. Landing có slug đúng nhưng trả nhiều sản phẩm ngoài tập fixture. [Hai lần đối chiếu](evidence/catalog-followup.json) · [Menu](evidence/final-ui.json) | routes/web.php và ProductController::index. Đưa slug lọc hiệu lực và tham số chuẩn hóa vào cache key; kiểm cách ly danh mục, hãng và danh sách mặc định. |',
 '| Cao | TC_REV_002, TC_AR_001, AUDIT_REVIEW_CACHE | Mở PDP trước để cache; khách đủ điều kiện gửi review qua web hoặc API. Web 302, API 201 và MySQL có một review, PDP vẫn hiện 0. Xóa đúng cache key fixture rồi tải lại thấy review. [Trước](evidence/review-gallery.json) · [Sau](evidence/final-db-check.json) | ReviewController web/API và ProductController::show. Invalidate cache PDP sau khi lưu hoặc truy vấn đánh giá theo dữ liệu mới. |',
 '| Trung bình | AUDIT_ORDER_MODAL_A11Y | Mở cập nhật trạng thái ở 1440, 390 và 320. Hộp nổi nhìn thấy, aria-hidden vẫn true, cây accessibility không có dialog, Escape không đóng. [Ba viewport](evidence/supplement.json) | resources/views/admin/orders/show.blade.php. Đồng bộ aria-hidden, xử lý Escape, quản lý focus và trả focus về nút mở. |',
 '| Trung bình | AUDIT_HOME_IMAGE_CLICK_QA | Ở 1440×900, ảnh giải mã nhưng lần click mặc định vào link ảnh bị nút yêu thích chặn; 390 và 320 mở được. [Smoke](evidence/smoke.json) | Kiểm vùng bấm chồng nhau trong thẻ sản phẩm và khai báo CSS của nút yêu thích. |',
 '',
 '## Sai lệch hợp đồng hoặc kỳ vọng Excel',
 '',
 '- TC_ACART_003. Excel ghi 404 cho thao tác khác chủ sở hữu. PUT trả 422, DELETE trả 404. Dòng A còn nguyên. Chuẩn hóa mã HTTP theo hợp đồng đã thống nhất. [HTTP hai phiên](evidence/cart-flows.json).',
 '- TC_CLI_003. Excel mô tả --force sẽ sinh lại biến thể legacy. Hai lượt trên fixture cho cùng snapshot gồm ID, giá, tồn, dòng đã nghỉ và tham chiếu. Xác nhận lại ý nghĩa --force trong lệnh artisan và tài liệu nghiệm thu. [PHPUnit/MySQL](evidence/laravel-mysql.json).',
 '- TC_AO_002. Màn hình đơn pending đưa ra processing và cancelled theo luồng chuyển trạng thái. Workbook ghi có bốn trạng thái hợp lệ. Xác định rõ bốn trạng thái của vòng đời và các lựa chọn được phép ở mỗi trạng thái. [Form](evidence/supplement.json).',
 '',
 '## Lỗi môi trường và mục không áp dụng',
 '',
 '- **Chặn TestSprite**. CLI báo từ chối truy cập trong môi trường chạy hiện tại. Xác minh quyền thực thi và quyền đọc cấu hình của TestSprite trong phiên, sau đó chạy lại duy nhất ca trang chủ. Lượt này chưa nhận được lỗi 401 hay ID từ dịch vụ. [Kết quả](evidence/testsprite.json).',
 '- **Chặn Gemini thật**. Thiếu credential QA. POST /chatbot/message đã được kiểm trực tiếp bằng CSRF thật, gồm 422 khi trống/quá 500 và 503 không cấu hình. Widget được kiểm thêm bằng mock có tải, gửi lại và hiển thị HTML dưới dạng chữ. [HTTP](evidence/http-boundaries.json) · [Chromium](evidence/chatbot-ui.json).',
 '- **Chặn realtime ở bundle đang phục vụ**. Không có window.Echo hay socket dưới cấu hình hiện tại của asset, dù auth kênh trả đúng. Bundle build riêng của QA dùng Reverb thật và có lượt kiểm bổ sung với admin/A/B, hàng đợi và hộp thư Mailpit. Cần triển khai bundle có cấu hình realtime theo môi trường rồi chạy lại trên asset phục vụ chính thức. [Asset hiện hành](evidence/integrations.json) · [Build QA](evidence/realtime-bundle-identity.json) · [Sự kiện](evidence/realtime-final.json).',
 '- Không áp dụng cho thanh toán online, CRUD người dùng quản trị, PUT/DELETE đơn qua API và route thử /chatbot-test. Routes hiện hành hỗ trợ COD, danh sách người dùng admin, API xem/tạo đơn và widget chat. [Routes hiện hành](evidence/routes.json).',
 '',
 '## Ca còn thiếu bằng chứng',
 '',
 '| Sheet | Mã TC | Trạng thái | Phần còn lại |',
 '|---|---|---|---|'
])
for r in rows:
    if r['Trạng thái'] not in ('Bị chặn','Chưa chạy'): continue
    k=r['Mã TC']
    what=partials.get(k,titles.get(k,''))
    if k=='AUDIT_TS_SMOKE': what='Thực thi smoke TestSprite đến trình duyệt, lấy ID và bằng chứng.'
    if k=='AUDIT_RT_TRANSPORT': what='Chạy realtime trên bundle thực sự được phục vụ.'
    if k=='TC_BOT_002': what='Gọi Gemini với khóa QA và đối chiếu gợi ý với sản phẩm có hàng.'
    md.append(f'| {r["Sheet"]} | {k} | {r["Trạng thái"]} | {what.replace("|","/")} |')
md+=['','Các chẩn đoán timeout hoặc xung đột phiên trong harness được giữ trong bằng chứng từng ca. Bản tổng hợp chỉ coi là sai lệch khi có quan sát tái hiện hoặc hợp đồng HTTP cụ thể.']
(root/'Bao-cao-nghiem-thu.md').write_text('\n'.join(md)+'\n',encoding='utf8')
print(json.dumps({'counts':summary['total'],'open':[x['id'] for x in summary['unresolved']]},ensure_ascii=True))
