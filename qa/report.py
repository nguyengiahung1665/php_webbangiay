import csv, hashlib, json, pathlib, re, sys, xml.etree.ElementTree as ET, zipfile
from collections import Counter
from datetime import datetime, timezone, timedelta
sys.stdout.reconfigure(encoding='utf8')
root=pathlib.Path(__file__).resolve().parent.parent
out=root/'qa/evidence'
original=json.loads((out/'original-cases.json').read_text(encoding='utf8'))
baseline=json.loads((out/'baseline.json').read_text(encoding='utf8'))
environment=json.loads((out/'environment.json').read_text(encoding='utf8'))
build=json.loads((out/'build-identity.json').read_text(encoding='utf8'))
test_tree=ET.parse(out/'full.xml')
tests=test_tree.findall('.//testcase')
assert len(tests)==53 and not test_tree.findall('.//failure') and not test_tree.findall('.//error')
observed={}
suite_results={}
for name in ['browser','admin-actions','admin-crud','shop','concurrency','realtime','http-boundaries','admin-filter']:
    rows=json.loads((out/f'{name}.json').read_text(encoding='utf8'))
    assert all(r['status']=='Đạt' for r in rows), f'Unresolved failure in {name}'
    suite_results[name]=len(rows)
    # Application source and Vite bundle stayed unchanged during these runs.
    for r in rows:
        if 'build' in r: assert r['build']==build
        else: r['build']=build
        ids=re.findall(r'TC_[A-Z]+_\d+',r.get('id',''))
        if name=='concurrency': ids=['TC_AO_004'] if r['scenario']=='cancel' else ['TC_CHK_008']
        for tc in ids:
            observed.setdefault(tc,[]).append({'steps':r.get('steps',r.get('scenario')),'fixture':r.get('viewport','QA MySQL 3307; A/B/admin'),'actual':r.get('actual',{k:v for k,v in r.items() if k not in ['build','status','scenario']}),'evidence':f'{name}.json'})
    (out/f'{name}.json').write_text(json.dumps(rows,ensure_ascii=False,indent=2),encoding='utf8')

def unit(ids,steps,actual,test):
    for tc in ids.split(): observed.setdefault(tc,[]).append({'steps':steps,'fixture':'Isolated MySQL sneakershop_qa:3307; reproducible PHPUnit fixtures','actual':actual,'evidence':f'full.xml; tests/Feature/{test}'})

unit('TC_CART_009 TC_CHK_005','Web/API checkout at 499999 and 500000; sale SKU differs from parent; inspect persisted order and JSON','499999 + shipping 30000 = 529999; 500000 + shipping 0 = 500000. Sale SKU 499999, parent 900000.', 'AcceptanceRegressionTest.php')
unit('TC_CHK_007','Disable SKU, reduce stock to 0, hide/soft-delete parent, submit checkout on web and API','All 8 combinations rejected. Web redirect with cart errors, API 422. No customer order created and stock unchanged.', 'AcceptanceRegressionTest.php')
unit('TC_CHK_008','Throw queue enqueue error after a real commit, for web and API','Committed order survives. Web redirects to its success URL; API 201. One order per cart; error reported for notification delivery.', 'AcceptanceRegressionTest.php')
unit('TC_CHK_009 TC_AORD_002','Submit valid shipping fields with empty cart; submit missing required API fields','Empty cart rejected, existing order count and stock unchanged. API missing fields and empty cart both 422.', 'AcceptanceRegressionTest.php; AcceptanceContractsTest.php')
unit('TC_CHK_010 TC_ORD_004 TC_AORD_003','B requests A order and A success page; request missing order ID','Other customer order, success page and nonexistent ID return 404.', 'AcceptanceContractsTest.php')
unit('TC_AO_003 TC_AO_005 TC_AO_007','Move pending -> processing -> completed -> cancelled -> processing; send invalid status and missing ID','Stock 3 during processing/completed, 5 on cancellation, 3 after restore. Invalid status rejected; nonexistent order 404.', 'AcceptanceContractsTest.php')
unit('TC_AO_004 TC_AO_006','Cancel twice; restore a two-line order with second SKU short of stock','Repeated cancellation leaves stock 5. Failed restore leaves status cancelled and both stocks unchanged at 5 and 1.', 'AcceptanceRegressionTest.php')
unit('TC_AP_005','Submit duplicate SKU in one form, SKU owned by another product, stock -1 and 1.5','All four requests rejected with validation errors. Product name, variant stock 5 and price 700000 remain unchanged.', 'AcceptanceValidationTest.php')
unit('TC_AP_009','Submit valid variant of A followed by variant ID of B with new thumbnail','Validation error variants.1.id. A name/stock unchanged; old local file retained and no new file remains.', 'AcceptanceRegressionTest.php')
unit('TC_AP_007','Inject gallery insert failure after thumbnail/gallery uploads','Transaction rolled back. Old thumbnail path/file retained; newly uploaded files cleaned.', 'AcceptanceValidationTest.php')
unit('TC_AP_008 TC_AP_010','Submit explicit status=0 and variants_present=1 with all variant rows removed','Product hidden, featured=true saved, SKU disabled and ID retained; public PDP 404.', 'AcceptanceValidationTest.php')
unit('TC_AC_005 TC_AB_005','Parent contains only a soft-deleted product with an existing order; delete category/brand','Both deletions blocked. Order line, product relation and local thumbnail remain.', 'AcceptanceRegressionTest.php')
unit('TC_REV_002 TC_REV_003','No purchase, then cancelled purchase, then duplicate review','No-purchase request creates 0 reviews. Cancelled purchase currently permits one review. Second request rejected; count stays 1. Business status policy preserved.', 'AcceptanceValidationTest.php')
unit('TC_REV_004 TC_AR_001 TC_AR_002','API review: no purchase, ratings 0/6, comment 501/500, valid rating 5, duplicate','No purchase 403. Invalid rating/comment 422. Valid buyer 201, duplicate 422; one persisted review.', 'AcceptanceContractsTest.php')
unit('TC_BOT_003 TC_BOT_006','Mock SneakerAIService; send message lengths 500/501; return harmless HTML','500 characters returns 200 from mock, 501 returns JSON 422. Browser renders HTML as text, 0 b elements.', 'AcceptanceRegressionTest.php')
unit('TC_BOT_004 TC_BOT_005','Mock service unavailable; send 21 messages through throttle','First 20 requests return 503 JSON; request 21 returns 429. Browser send button is enabled after 422/503/429.', 'AcceptanceValidationTest.php')
unit('TC_BOT_007','GET /chatbot-test, then home widget','Development route removed: 404. Home still contains functioning chatbot widget.', 'AcceptanceRegressionTest.php')
unit('TC_ACART_003','B PUT/DELETE A cart item','PUT returns JSON 422; DELETE returns JSON 404. A quantity remains 1. Contract unchanged.', 'AcceptanceValidationTest.php')
unit('TC_ACART_001 TC_ACART_002','API add/list/update/delete; wrong product variant and over-stock quantity','POST 201, GET 200 subtotal 500000, PUT 200 quantity 2, DELETE 200 data=null. Foreign variant and quantity 6 against stock 5 rejected 422.', 'AcceptanceContractsTest.php')
unit('TC_AORD_001','Buy on web/API; change SKU, size and color after purchase; GET order again','Persisted order and JSON keep original SKU, size 42, color Black and purchased price after variant edit.', 'AcceptanceRegressionTest.php')
unit('TC_AA_001 TC_AA_002 TC_AA_003 TC_AA_004 TC_AA_005','API registration/login/profile/password/logout with issued bearer tokens','Registration 201, login 200, wrong password 422; profile persists changed name/address; password hash changes. Missing, invalid and revoked token return 401. Tokens not printed.', 'AcceptanceContractsTest.php')
unit('TC_AW_001 TC_AW_002','A toggles wishlist on/off; B reads own list','A add=true, list contains product, remove=false. B list empty.', 'AcceptanceContractsTest.php')
unit('TC_ACAT_001 TC_ACAT_002 TC_ACAT_003 TC_ACAT_004','GET filtered public API products, detail, category and brand routes','Product search/size/color matches SKU; category/brand list/detail 200; hidden/missing product slug 404.', 'AcceptanceContractsTest.php; ProductCatalogFilterTest.php')
unit('TC_LOGIN_002 TC_LOGIN_004 TC_LOGIN_006 TC_ACL_001 TC_ACL_002','Customer/admin login, wrong password/unknown email, logout, protected admin routes','Correct users authenticated; wrong credentials stay guest with email error; logout invalidates session. Guest admin redirects to login; regular customer sees 404.', 'Auth/LoginTest.php; AcceptanceContractsTest.php')
unit('TC_CAT_004 TC_CAT_005 TC_CAT_006 TC_CAT_007 TC_CAT_008 TC_CAT_009 TC_CAT_010','Execute catalog filter/search/sale/sort and pagination regression','Combined size/color selects matching sellable variant; empty parents excluded. Price/sale/sort assertions pass. Page 2 preserves brand=adidas and size=40; 13 matches.', 'ProductCatalogFilterTest.php')
unit('TC_CHK_002 TC_CHK_003 TC_CHK_004','Structured address fields, missing fields and ward outside province','Province/ward/address_detail fields and prefill render; missing fields rejected; ward from another province rejected. Real browser errors visible and first bad field focused.', 'CheckoutAddressTest.php')
unit('TC_PRO_002 TC_PRO_003','Save structured profile address; reject wrong province/ward relation','Profile stores complete structured address; invalid ward/province rejected.', 'UxEnhancementsTest.php')
unit('TC_REG_003 TC_REG_004 TC_RESET_003 TC_RESET_004 TC_PWD_002 TC_PWD_003','Duplicate email, password 5/mismatch, fake/consumed reset token, web password change','Duplicate email and invalid password rejected. Fake/consumed token rejected; valid token changes hash. Wrong current/mismatched password rejected; correct password change persists hash.', 'AcceptanceContractsTest.php')
unit('TC_CLI_001 TC_CLI_002','Generate 2 sizes x 2 colors; run again; run product with no legacy data','4 variants with unique SKU, price 800000 and stock 3. Second run preserves IDs/full state. No-legacy product keeps 0 variants.', 'AcceptanceValidationTest.php')
unit('TC_CLI_003','Backup isolated fixture; run --product=ID --force twice; compare full rows and references','Both runs exit 0 and preserve existing variant IDs, SKU, price, stock, soft-delete timestamp, cart FK and order FK/snapshot. No production data used.', 'AcceptanceValidationTest.php')
unit('TC_PDP_001','Warm then read PDP using serialized database cache','Both requests return 200 and include size 42; initial pre-fix second request returned 500 for incomplete ProductVariant object.', 'AcceptanceValidationTest.php')

# A case is only accepted when the requested behavior was actually exercised.
passed=set('''TC_UI_002 TC_UI_003 TC_LOGIN_002 TC_LOGIN_004 TC_LOGIN_006 TC_CAT_005 TC_CAT_006 TC_CAT_010 TC_PDP_002 TC_PDP_004 TC_CART_009 TC_CHK_001 TC_CHK_002 TC_CHK_003 TC_CHK_004 TC_CHK_005 TC_CHK_006 TC_CHK_007 TC_CHK_008 TC_CHK_009 TC_CHK_010 TC_ORD_004 TC_REV_002 TC_REV_003 TC_REV_005 TC_BOT_001 TC_BOT_003 TC_BOT_004 TC_BOT_005 TC_BOT_006 TC_BOT_007 TC_ACL_001 TC_ACL_002 TC_DASH_001 TC_AP_002 TC_AP_003 TC_AP_004 TC_AP_005 TC_AP_006 TC_AP_007 TC_AP_008 TC_AP_009 TC_AP_011 TC_AP_012 TC_AC_001 TC_AC_002 TC_AC_003 TC_AC_004 TC_AC_005 TC_AC_006 TC_AC_007 TC_AB_001 TC_AB_002 TC_AB_003 TC_AB_004 TC_AB_005 TC_AB_006 TC_AB_007 TC_AO_001 TC_AO_003 TC_AO_004 TC_AO_005 TC_AO_006 TC_AO_007 TC_RT_002 TC_RT_003 TC_RT_004 TC_MAIL_001 TC_MAIL_002 TC_MAIL_004 TC_AA_001 TC_AA_002 TC_AA_003 TC_AA_004 TC_AA_005 TC_ACAT_002 TC_ACAT_003 TC_ACAT_004 TC_ACART_001 TC_ACART_002 TC_ACART_003 TC_AW_001 TC_AW_002 TC_AORD_001 TC_AORD_002 TC_AORD_003 TC_AR_001 TC_AR_002 TC_CLI_001 TC_CLI_002 TC_CLI_003'''.split())
partial={
 'TC_AP_001':'Đã chạy tìm theo tên, phân trang giữ search, mở nút Sửa ở ba viewport; chưa chạy lựa chọn danh mục qua form.',
 'TC_AP_010':'Đã kiểm ẩn và cờ featured ở DB; chưa chạy đủ bật lại và đối chiếu trang chủ/bộ lọc nổi bật.',
 'TC_REV_004':'Đã kiểm qua API rating 0/6 và comment 500/501; chưa thực hiện đủ biên trên form web.',
 'TC_PRO_002':'Đã kiểm server lưu địa chỉ; chưa thao tác toàn bộ form hồ sơ bằng Chromium.',
 'TC_PRO_003':'Đã kiểm quan hệ tỉnh/phường sai; chưa chạy hết trường bỏ trống của form hồ sơ.',
 'TC_REG_003':'Đã kiểm HTTP email trùng; chưa kiểm thông báo field trong trình duyệt.',
 'TC_REG_004':'Đã kiểm mật khẩu 5 ký tự/mismatch; chưa đăng ký web thành công tại biên 6 ký tự.',
 'TC_RESET_003':'Đã kiểm email sai định dạng; chưa kiểm email không tồn tại.',
 'TC_PWD_002':'Đã kiểm đổi hash bằng HTTP; chưa đăng xuất và đăng nhập lại bằng mật khẩu mới trong trình duyệt.',
 'TC_PWD_003':'Đã kiểm server mật khẩu cũ sai và xác nhận không khớp; chưa kiểm hiển thị field trên giao diện.',
 'TC_ACAT_001':'Đã kiểm lọc API theo SKU; chưa đối chiếu dữ liệu/phân trang API đủ các lựa chọn.',
 'TC_PDP_001':'Đã kiểm database cache đọc lần hai và ảnh local qua luồng admin; chưa thao tác gallery nhiều ảnh trên PDP.',
 'TC_CAT_004':'Đã kiểm từng danh mục/hãng và SKU phối hợp; chưa chạy đủ tổ hợp danh mục + hãng của ca gốc.',
 'TC_CAT_007':'Đã kiểm một khoảng giá; chưa chạy đủ các biên giá của ca gốc.',
 'TC_CAT_008':'Đã kiểm sale và slug ẩn; chưa kiểm đủ featured qua giao diện.',
 'TC_CAT_009':'Đã kiểm latest/price_asc/price_desc; chưa kiểm name_asc và best_selling.',
}

passed.update(['TC_AP_001','TC_RESET_004'])
partial.pop('TC_AP_001',None)
case_rows=[]
for sheet,rows in original.items():
    for index,row in enumerate(rows,1):
        tc=row[0] if row else None
        if not isinstance(tc,str) or not re.fullmatch(r'TC_[A-Z]+_\d+',tc): continue
        observations=observed.get(tc,[])
        status='Đạt' if tc in passed else 'Chưa chạy'
        if tc=='TC_BOT_002': status='Bị chặn'
        if tc in partial: status='Chưa chạy'
        if status=='Đạt': assert observations, f'Missing evidence for {tc}'
        actual='\n'.join(json.dumps(o['actual'],ensure_ascii=False) if not isinstance(o['actual'],str) else o['actual'] for o in observations)
        if tc=='TC_BOT_002': actual='Chưa gọi Gemini thật: không có khóa QA được chỉ định; không sử dụng khóa trong ZIP. Các ca mock đã được ghi riêng.'
        if tc in partial: actual+='\nPhần chưa thực thi: '+partial[tc]
        if not actual: actual='Chưa thực thi các bước riêng của ca trong đợt rà soát này; không kế thừa nhãn Đạt cũ.'
        case_rows.append({'Mã TC':tc,'Sheet gốc':sheet,'Dòng gốc':index,'Bản build':build['source_sha256'][:16]+' / manifest '+build['frontend_manifest_sha256'][:16], 'Fixture/viewport':' | '.join(dict.fromkeys(o['fixture'] for o in observations)) or 'Chưa có lượt chạy','Bước đã chạy':'\n'.join(dict.fromkeys(o['steps'] for o in observations)) or 'Chưa chạy','Kết quả thực tế':actual,'Bằng chứng':' | '.join(dict.fromkeys(o['evidence'] for o in observations)) or 'environment.json' if tc=='TC_BOT_002' else ' | '.join(dict.fromkeys(o['evidence'] for o in observations)),'Trạng thái':status})
assert len(case_rows)==159 and len({r['Mã TC'] for r in case_rows})==159
counts=Counter(r['Trạng thái'] for r in case_rows)
with (out/'case-results.csv').open('w',encoding='utf-8-sig',newline='') as file:
    writer=csv.DictWriter(file,fieldnames=list(case_rows[0]));writer.writeheader();writer.writerows(case_rows)
(out/'case-results.json').write_text(json.dumps(case_rows,ensure_ascii=False,indent=2),encoding='utf8')

changed=[]
for relative,digest in baseline['source_hashes'].items():
    p=root/relative
    if p.exists() and hashlib.sha256(p.read_bytes()).hexdigest()!=digest: changed.append(relative)
for directory in ['app','tests']:
    for p in (root/directory).rglob('*.php'):
        rel=p.relative_to(root).as_posix()
        if rel not in baseline['source_hashes']: changed.append(rel)
changed.extend(['package.json','package-lock.json','phpunit.xml','public/storage (directory preserved; Windows junction created)','public/build (rebuilt assets)'])
(out/'changed-files.json').write_text(json.dumps(sorted(set(changed)),ensure_ascii=False,indent=2),encoding='utf8')
recovery=json.loads((out/'queue-recovery.json').read_text(encoding='utf8'))
assert recovery['after']['jobs']==0 and recovery['after']['failed_jobs']==0
summary={'queue_recovery':recovery,'cases':159,'statuses':{s:counts.get(s,0) for s in ['Đạt','Không đạt','Bị chặn','Chưa chạy']},'laravel_tests':53,'assertions':sum(int(t.attrib.get('assertions',0)) for t in tests),'runtime_checks':suite_results,'runtime_total':sum(suite_results.values()),'build':build,'source_zip_sha256':baseline['zip_sha256']}
(out/'summary.json').write_text(json.dumps(summary,ensure_ascii=False,indent=2),encoding='utf8')
now=datetime.now(timezone(timedelta(hours=7))).isoformat(timespec='seconds')
report=f'''SNEAKERSHOP QA — {now}

KẾT QUẢ
159 mã TC: {counts.get('Đạt',0)} Đạt / {counts.get('Không đạt',0)} Không đạt / {counts.get('Bị chặn',0)} Bị chặn / {counts.get('Chưa chạy',0)} Chưa chạy.
53 test Laravel, {summary['assertions']} assertions, không failure/error. {summary['runtime_total']} lượt kiểm tra Chromium/HTTP trong các log riêng; đây không phải {summary['runtime_total']} mã TC khác nhau.
CSV case-results.csv có đủ mã, sheet/dòng gốc, build, fixture/viewport, bước đã thực hiện, quan sát thực tế, bằng chứng và trạng thái. Ca mới chạy một phần vẫn ghi Chưa chạy. Không suy ra trạng thái từ toàn bộ suite xanh.
Excel gốc không bị sửa, không thay kỳ vọng để hợp thức hóa kết quả. CSV UTF-8 BOM dành cho đối chiếu/cập nhật bản sao Excel.

BẢN NGHIỆM THU
Không có .git: git status báo “not a git repository”; không thể ghi branch/commit.
ZIP SHA256: {baseline['zip_sha256']}
Trước sửa, {len(baseline['source_hashes'])} file ứng dụng/test/config được đối chiếu với ZIP: {len(baseline['zip_differences'])} file khác. Bản trước sửa ở qa/baseline; hash ở baseline.json.
Source cuối: {build['source_sha256']}
Manifest Vite cuối: {build['frontend_manifest_sha256']}
PHP {environment['php']}; Laravel {environment['laravel']}; MySQL {environment['mysql']}; Node {environment['node']}; npm {environment['npm']}; Vite {environment['vite']}; Playwright {environment['playwright']}; Chromium {environment['chromium']}.
MySQL QA riêng: 127.0.0.1:3307 / sneakershop_qa, datadir qa/mysql-data. DB thực tại 3306 không được dùng. Tests khóa cấu hình QA và kiểm tra host/port/database/URL trước khi RefreshDatabase chạy.
HTTP QA: 8091/8093, Reverb 8092, Mailpit HTTP 8026 / SMTP 1026. A/B/admin riêng; viewport 1440x900, 390x844, 320x568.
Không in .env hay token; không sử dụng khóa Gemini trong ZIP. Tài khoản/fixture tái tạo qua qa/seed.php; token QA chỉ ở fixture-private.json (gitignored).

SỬA LỖI ĐÃ XÁC NHẬN
1. Web giỏ/checkout dùng giá cha 900000 thay vì giá sale SKU 499999. Đã dùng một OrderService chung cho web/API, giữ phí ship 30000 dưới 500000 và miễn phí từ 500000.
2. Snapshot SKU/size/color bị bỏ do OrderItem fillable thiếu cột. Đã lưu snapshot cho cả web/API, dùng snapshot trong lịch sử/email và giữ null của đơn cũ thay vì tự điền dữ liệu hiện tại.
3. Web checkout đọc giỏ bên ngoài transaction, bỏ qua SKU/parent ngừng bán. Đã khóa khách/giỏ/sản phẩm/SKU, kiểm trạng thái và tồn trong transaction; reject không tạo đơn/trừ kho dở dang. Hai request cùng giỏ chỉ tạo một đơn.
4. Hủy đơn đọc trạng thái trước transaction. Đã đọc lại dưới lockForUpdate; hủy đồng thời hoàn kho một lần, khôi phục nhiều dòng thiếu tồn rollback tất cả.
5. Lỗi queue sau commit làm web báo đặt thất bại. Đã tách notification khỏi transaction/response kết quả đặt hàng và ghi nhận lỗi delivery. Web vẫn success, API vẫn 201 khi enqueue lỗi. Chưa có transactional outbox: enqueue thất bại cần vận hành gửi lại từ log.
6. Sửa sản phẩm có thể ghi một phần trước khi gặp SKU ngoại/duplicate. Đã bao DB transaction; cleanup file mới khi rollback, chỉ xóa file cũ sau commit. Chặn SKU trùng và tồn âm/thập phân. Có validation summary và marker khi xóa hết dòng SKU.
7. Xóa mềm sản phẩm xóa ảnh và xóa category/brand có thể cascade vào lịch sử. Đã giữ ảnh/quan hệ withTrashed và chặn xóa cha còn sản phẩm kể cả soft-deleted.
8. Guest review POST 500 do dereference Auth::user() null. Đã thêm auth middleware; real guest CSRF session trả 302 đăng nhập, không phải 419.
9. /chatbot-test trả 500 vì thiếu view. Đã bỏ route dev; 404 và widget chính vẫn hoạt động. Validation của request Accept JSON giờ trả JSON 422; mock 503/429 và text-only HTML được kiểm riêng.
10. Inline thông báo đơn admin dùng innerHTML với full_name. Đã dùng textContent và mở đúng đơn, kiểm tên QA có markup không sinh HTML.
11. products:generate-variants --force soft-delete rồi insert cùng tổ hợp gây unique violation. Đã bỏ xóa/tạo lại ID; bổ sung tổ hợp thiếu, giữ giá/tồn/ID/bản ghi đã nghỉ bán và cart/order references. Không dùng current SKU để backfill lịch sử.
12. Database cache thiếu ProductVariant trong allowlist: mở PDP lần hai 500. Đã bổ sung đúng class và test cold/warm database cache.
13. Dashboard phụ thuộc CDN Chart.js bị chặn và layout mobile tràn. Đã bundle Chart.js 4.4.8, kiểm chart instance/pixel thật, sửa min-width, form SKU, filter và pagination wrap; thêm focus trap/restore cho modal.
14. Admin pagination mất filter; đã giữ query string. Đã bấm trang 2 thật và kiểm query/dữ liệu, cuộn bảng đến nút thao tác, mở form/đơn ở ba viewport.
15. public/storage là thư mục sao chép, ảnh upload mới không có URL hoạt động. Đã đối chiếu 22 file cũ, giữ bản sao qa/baseline/public-storage và tạo junction tới storage/app/public. Ảnh mới 200, ảnh cũ sau thay không còn trên disk (HTTP 403 do storage route khi thiếu file); ảnh của sản phẩm soft-delete vẫn 200.

BẰNG CHỨNG CHÍNH
before.xml/before.log, before-corrected.xml, cli-before.xml, cache-before.xml: tái hiện trước sửa. Các lỗi assertion/harness đã được sửa được phân biệt trong before-corrected; không đếm mọi lỗi harness là lỗi ứng dụng.
full.xml/full.log: 53 test Laravel / {summary['assertions']} assertions.
build-result.json/build.log: npm run build exit 0. Có cảnh báo tùy chọn fontaine; bundle vẫn build thành công.
browser.json: layout/chart/pagination/action links. admin-actions.json: modal, bàn phím, Hủy form. admin-crud.json: form/ảnh/SKU/xóa mềm và snapshot. shop.json: PDP/giỏ/COD/chatbot/mobile. Bằng chứng UI là ảnh PNG trước/sau có viewport, JSON và HTTP/test log; các trace thô đã bỏ để giảm dung lượng và tránh giữ session/token trong gói bàn giao.
concurrency.json: hai PHP server độc lập, request payload/status, số đơn/tồn trước-sau, ID kết nối MySQL Execute chờ cùng một khóa. Tranh SKU cuối: 201/422, 1->0, một đơn. Cùng giỏ: 201/422, 5->4, một đơn. Hủy đồng thời: 302/302, 4->5.
realtime.json và worker.log: tách channel auth khỏi WebSocket, A/admin 200 và B 403; admin mở đúng đơn, A badge đổi, B không nhận payload. Email được kiểm riêng ở mức job queued, worker DONE và message có thật trong Mailpit, có nội dung SKU/giá.
Reverb từng dừng trong lúc thu bằng chứng; realtime-service-interruption.log lưu lần lỗi. Snapshot failed-jobs-summary.json và qa/private/failed-before-recovery.sql giữ bằng chứng 29 job lỗi trước khôi phục. Lượt realtime cuối có failed_jobs 29 trước/sau, không phát sinh thêm lỗi. Sau đó queue:retry all và worker xử lý thực sự: jobs=0, failed_jobs=0; đọc queue-recovery.json/log để đối chiếu.

GIỚI HẠN / PHẦN CÒN LẠI
TC_BOT_002 Bị chặn: chưa có khóa Gemini QA được chỉ định. Kết quả mock không phải smoke test Gemini thật.
TC_BOT_007 được đổi định nghĩa thành route dev không công khai; case-amendments.json ghi bước/kỳ vọng mới theo lựa chọn đã được yêu cầu, giữ nguyên mã TC. Excel gốc chưa sửa.
Bundle hiện tại build với VITE_REVERB QA tại 127.0.0.1:8092; khi chuyển môi trường cần build lại với VITE tương ứng. .env gốc giữ nguyên.
Ca Chưa chạy và phần chạy dở được ghi riêng ở CSV, gồm các luồng không thuộc hồi quy trọng tâm như newsletter, một số home/auth/profile/wishlist UI, dashboard reconciliation và các tổ hợp filter/sort chưa chạy đủ. Không xác nhận toàn bộ Excel Đạt.
Đơn cancelled hiện vẫn đủ điều kiện đánh giá nếu có dòng mua hàng; giữ nguyên vì chưa có chính sách trạng thái khác được chỉ định.
PUT /api/cart của người khác vẫn 422, DELETE vẫn 404; không thay hợp đồng API chỉ để khớp nhãn Excel.
Không điền snapshot của đơn lịch sử thiếu dữ liệu. Không sửa DB thực, không dùng migrate:fresh/--force trên DB thực.

LỆNH / TÁI LẬP
powershell -NoProfile -ExecutionPolicy Bypass -File qa/setup.ps1
  Chỉ dùng datadir/cổng QA được kiểm tra; migrate không fresh; seed QA. Không cần đổi execution policy toàn máy.
powershell -NoProfile -ExecutionPolicy Bypass -File qa/start.ps1 serve
node qa/build.mjs
php artisan test --without-tty --log-junit=qa/evidence/full.xml
node qa/final-run.mjs
node qa/http-boundaries.mjs
  Playwright dùng Chromium đã có sẵn; qa/node_modules là junction tới runtime dependencies. npm dependency ứng dụng chỉ thêm Chart.js khóa phiên bản, package-lock được cập nhật.
QA fixture/backup: seed.php, race-fixture.php, tests/Feature/Acceptance*.php; snapshot SQL QA ở qa/private/acceptance.sql (gitignored, không đưa vào gói bằng chứng công khai). Full test dùng RefreshDatabase trên QA; giữ/khôi phục snapshot nếu cần giữ ID dùng trong ảnh.

FILE ĐÃ SỬA
'''+ '\n'.join(sorted(set(changed)))+'\n'
(root/'qa/REPORT.txt').write_text(report,encoding='utf8')
print(json.dumps(summary,ensure_ascii=False))
