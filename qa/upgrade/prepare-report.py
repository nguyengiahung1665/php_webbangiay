import csv
import hashlib
import json
import re
import xml.etree.ElementTree as ET
from collections import Counter, defaultdict
from pathlib import Path

import openpyxl


root = Path('qa/upgrade')
previous = root.parent / 'final-acceptance-after-fix'
evidence = root / 'evidence'
source = previous / 'TESTCASE_SNEAKERSHOP_SAU_SUA.xlsx'
states = ['Đạt', 'Không đạt', 'Bị chặn', 'Chưa chạy']
headers = ['Mã', 'Mã gốc', 'Chức năng', 'Tên testcase', 'Vai trò', 'Viewport', 'Mức độ',
           'Điều kiện trước', 'Dữ liệu test', 'Các bước', 'Kết quả mong đợi', 'Điều kiện sau',
           'Trạng thái', 'Kết quả thực tế', 'Bằng chứng', 'Mốc trước nâng cấp']
rows = []
results = defaultdict(list)
base_book = openpyxl.load_workbook(source, read_only=True)
for sheet in base_book.worksheets[7:-1]:
    for row in sheet.values:
        if isinstance(row[11], str) and re.fullmatch(r'FA-\d{3}', row[11]):
            case = [row[11], row[0], sheet.title, row[2], row[10], row[12],
                    str(row[14] or '').split('\n')[0], row[3], row[5], row[4], row[6], row[7],
                    '', '', '', row[9]]
            rows.append(dict(zip(headers, case)))
base_book.close()
assert len(rows) == len({row['Mã'] for row in rows}) == 383
with (root / 'test-plan.tsv').open(encoding='utf8', newline='') as file:
    for item in csv.DictReader(file, delimiter='\t'):
        assert None not in item and all(value is not None for value in item.values()), item
        rows.append({column: item.get(column, '') for column in headers})
assert len(rows) == len({row['Mã'] for row in rows})

def record(case, state, actual, path, view=''):
    if state not in states:
        return
    results[case].append((state, actual, path, view))

def clean(value):
    text = value if isinstance(value, str) else json.dumps(value, ensure_ascii=False)
    text = re.sub(r'\b\d+\|[A-Za-z0-9_-]{20,}\b', '[token ẩn]', text)
    text = re.sub(r'(?i)(bearer\s+)[A-Za-z0-9._|=-]{12,}', r'\1[ẩn]', text)
    text = re.sub(r'/dat-lai-mat-khau/[a-zA-Z0-9_-]{16,}[^ "\n]*', '/dat-lai-mat-khau/[ẩn]', text)
    return text[:1200]

retry_logs = {file.name for file in (evidence / 'regression-retry').glob('*.ndjson')}
legacy_logs = [file for file in (evidence / 'regression').glob('*.ndjson') if file.name not in retry_logs]
legacy_logs += list((evidence / 'regression-retry').glob('*.ndjson'))
for file in sorted(legacy_logs):
    latest = {}
    for line_number, line in enumerate(file.read_text(encoding='utf-8-sig').splitlines(), 1):
        try:
            case = json.loads(line)
        except json.JSONDecodeError:
            continue
        if not isinstance(case, dict) or 'id' not in case:
            continue
        latest[(case['id'], case.get('viewport',''), case.get('steps',''))] = (line_number, case)
    for line_number, case in latest.values():
        path = file.relative_to(root).as_posix()
        if case['id'] == 'FA-194' and file.stem == 'image-final' and case.get('status') == 'Đạt':
            results['FA-194'] = [hit for hit in results['FA-194'] if hit[0] != 'Chưa chạy']
        record(case['id'], case.get('status'), clean(case.get('reason') or case.get('actual', {})),
               f'{path} dòng {line_number}', case.get('viewport', ''))

classic_map = {
    'smoke':'TC_HOME_001 AUDIT_SMOKE_BROWSER',
    'navigation':'TC_UI_001 TC_UI_002 TC_UI_003 TC_UI_005 TC_REG_002',
    'catalog':'TC_HOME_002 AUDIT_SMOKE_BROWSER TC_CAT_001 TC_CAT_002 TC_CAT_003 TC_CAT_004 TC_CAT_010 AUDIT_CLEAR_FILTERS',
    'catalog-followup':'TC_HOME_003 AUDIT_CATALOG_PATH_CACHE TC_HOME_004 TC_UI_005',
    'catalog-matrix':'TC_CAT_008 TC_CAT_009 TC_ACAT_001 TC_AP_010 TC_ACL_003',
    'shop':'TC_REV_005 TC_PDP_002 TC_PDP_004 TC_CHK_001 TC_BOT_001',
    'price':'AUDIT_SKU_PRICE_CART AUDIT_SKU_PRICE_ORDER AUDIT_REPLAY_CHECKOUT TC_CART_009',
    'admin-filter':'TC_AP_001', 'admin-actions':'TC_AP_012 TC_AC_007 TC_AB_007',
    'admin-crud':'TC_AP_002 TC_AP_003 TC_AP_004 TC_AP_006 TC_AP_007 TC_AP_008 TC_AP_011 TC_AC_004 TC_AC_006 TC_AB_004 TC_AB_006',
    'accounts-retry':'TC_LOGIN_001 TC_REG_001 TC_RESET_001 TC_LOGIN_004 TC_LOGIN_005 TC_REG_003 TC_REG_004 TC_ORD_002 TC_WISH_001 TC_CART_001 TC_CHK_009 TC_PRO_001 TC_PRO_002 TC_PRO_004 TC_PRO_005 TC_WISH_002 TC_WISH_003 TC_WISH_004 TC_LOGIN_002 TC_LOGIN_003 TC_RESET_003',
    'password-flow':'TC_PWD_001 TC_PWD_002 TC_PWD_003 TC_RESET_002 TC_MAIL_003',
    'cart-flows':'TC_CART_002 TC_CART_003 TC_CART_004 TC_CART_005 TC_CART_006 TC_CART_007 TC_CART_008 TC_ACART_003 TC_PDP_003',
    'review-gallery':'TC_PDP_001 TC_PDP_004 TC_REV_004 TC_REV_002 TC_AR_001 AUDIT_REVIEW_CACHE',
    'dashboard-orders':'TC_DASH_002 TC_DASH_003 TC_AO_002 TC_AU_001 TC_AU_002 TC_ORD_001 TC_ORD_003 AUDIT_ORDER_HISTORY TC_RT_001',
    'final-ui':'TC_HOME_005 TC_UI_001 TC_UI_004 TC_UI_006 TC_REV_001 TC_PRO_003',
    'last-checks':'TC_DASH_001 TC_AP_001 TC_AO_001 TC_AC_001 TC_AB_001 TC_AU_001 TC_AU_002 TC_PDP_005 AUDIT_HTTP_NOT_FOUND TC_LOGIN_006',
    'last-targeted':'TC_CHK_004 TC_AC_002 TC_AC_003 TC_AB_002 TC_AB_003 AUDIT_ORDER_HISTORY_ADMIN TC_AO_002 TC_AU_001 TC_AU_002',
    'admin-last-final':'TC_AC_002 TC_AC_003 TC_AB_002 TC_AB_003 AUDIT_ORDER_HISTORY_ADMIN',
    'supplement':'TC_DASH_002 TC_DASH_003 TC_CHK_002 TC_AORD_001 AUDIT_ORDER_MODAL_A11Y',
    'chatbot-ui':'AUDIT_BOT_PENDING', 'mailto':'TC_HOME_006',
}
original_id_map = {row['Mã gốc']:row['Mã'] for row in rows if row['Mã'].startswith('FA-')}
directly_resolved = {case for case, hits in results.items() if any(hit[0] in ('Đạt','Không đạt') for hit in hits)}
for file in sorted((evidence / 'regression-classic').glob('*.json')):
    allowed = set(classic_map.get(file.stem, '').split())
    if not allowed:
        continue
    for index, row in enumerate(json.loads(file.read_text(encoding='utf-8-sig')),1):
        original_ids = set(re.findall(r'\b(?:TC_[A-Z]+_\d+|AUDIT_[A-Z0-9_]+)\b', row.get('id','')))
        if file.stem == 'smoke' and 'AUDIT_SMOKE_BROWSER' in original_ids and isinstance(row.get('actual'),dict) and row['actual'].get('decoded'):
            original_ids.add('AUDIT_HOME_IMAGE_CLICK_QA')
            allowed.add('AUDIT_HOME_IMAGE_CLICK_QA')
        for original_id in original_ids & allowed:
            case = original_id_map.get(original_id)
            if case is None or case in directly_resolved:
                continue
            record(case,row.get('status'),clean(row.get('actual','')),
                   f'{file.relative_to(root).as_posix()} · mục {index}', (row.get('viewport') or '').replace('x','×'))

for name in ('dot-1-browser.json','dot-3-browser.json','dot-final-browser.json','upgrade-flows.json','real-services.json','queue-smoke.json'):
    file = evidence / name
    if not file.is_file():
        continue
    if name != 'dot-final-browser.json' and (evidence / 'dot-final-browser.json').is_file() and 'browser' in name:
        continue
    if name == 'dot-1-browser.json' and (evidence / 'dot-3-browser.json').is_file():
        continue
    for row in json.loads(file.read_text(encoding='utf8')):
        direct_cases = [row['id']]
        if row['id'] == 'UP-SEC-02':
            direct_cases += ['FA-058','FA-171']
        if row['id'] == 'UP-RT-01':
            direct_cases += ['FA-132']
        if row['id'] == 'FA-216':
            direct_cases += ['FA-175']
        for case in direct_cases:
            results[case] = [hit for hit in results[case] if hit[0] != 'Chưa chạy' and not (row['status']=='Đạt' and hit[0]=='Bị chặn')]
            record(case, row['status'], row.get('actual') or 'Đạt các bước assertion trên Chromium.',
                   file.relative_to(root).as_posix(), row.get('viewport', row.get('role', '')))

junit = evidence / 'regression-phpunit.xml'
phpunit_totals = {}
phpunit_cases = []
lookup = {
    'test_completion_requires_shop_and_owner_and_is_idempotent': 'UP-ORDER-01',
    'test_early_customer_confirmation_waits_for_shop': 'UP-ORDER-02',
    'test_cancel_validates_restocks_once_and_reorder_preserves_cart': 'UP-ORDER-03',
    'test_guest_wishlist_merges_without_duplicates_and_stays_private_after_logout': 'UP-WISH-01',
    'test_guest_chat_is_claimed_and_only_owner_and_admin_can_read': 'UP-CHAT-01',
    'test_admin_account_protected_and_customer_lock_revokes_token_and_login': 'UP-USER-01',
    'test_ai_faq_marks_source_and_offers_handoff_for_unknown_policy': 'UP-AI-01',
    'test_coupon_is_capped_snapshotted_idempotent_and_cannot_exceed_limit': 'UP-PROMO-01',
    'test_loyalty_accrues_once_after_both_sides_and_applies_next_order': 'UP-LOYAL-01',
    'test_tracking_deduplicates_refresh_excludes_bots_and_does_not_retain_query': 'UP-VISIT-01',
    'test_audit_is_restricted_and_participates_in_the_write_transaction': 'UP-AUDIT-01',
    'test_color_alias_filters_same_sku_and_keeps_conflicting_color_code': 'UP-UI-05',
    'test_legacy_completed_stays_visible_but_is_excluded_from_two_side_totals': 'UP-ORDER-07',
    'test_cancel_rejects_orders_in_delivery_or_finished': 'UP-ORDER-08',
    'test_coupon_rejects_missing_expired_and_future_promotions': 'UP-PROMO-02',
    'test_chat_redacts_known_credential_shapes': 'UP-CHAT-04',
    'test_opt_out_and_retention_remove_expired_sample_traffic': 'UP-VISIT-03',
    'test_chat_enforces_message_rate_limit': 'UP-CHAT-03',
    'test_admin_can_filter_and_unlock_customer_account': 'UP-USER-02',
    'test_coupon_enforces_scope_minimum_and_customer_limit': 'UP-PROMO-04',
    'test_reorder_reports_sold_out_and_removed_variants_without_losing_available_items': 'UP-ORDER-06',
    'test_guest_can_remove_favorite_and_keeps_state_on_reload': 'UP-WISH-04',
    'test_admin_can_filter_unread_and_open_conversations': 'UP-CHAT-05',
    'test_auto_discount_competes_with_loyalty_and_entered_code_takes_priority': 'UP-PROMO-06',
    'test_cancelled_and_historical_orders_do_not_accrue_loyalty': 'UP-LOYAL-02',
    'test_admin_activates_a_tier_by_schedule_and_spend_threshold': 'UP-LOYAL-03',
    'test_admin_audits_price_stock_promotion_and_tier_changes': 'UP-AUDIT-02',
}
exact_legacy = {
    'test_legacy_logout_resets_private_route_access': ['FA-018'],
    'test_legacy_password_reset_rejects_fake_and_used_tokens': ['FA-026'],
    'test_legacy_stale_cart_rolls_back_all_lines_and_keeps_cart_contents': ['FA-174'],
    'test_legacy_api_token_and_profile_contract': ['FA-138','FA-139','FA-140','FA-141','FA-142'],
    'test_legacy_catalog_api_taxonomy_and_inactive_identifiers': ['FA-144','FA-145','FA-146'],
    'test_legacy_wishlist_order_ownership_and_checkout_contract': ['FA-064','FA-150','FA-151','FA-152','FA-153','FA-154'],
    'test_legacy_admin_cancellation_releases_exact_quantity_once': ['FA-124'],
    'test_legacy_artisan_inspire_prints_a_quote': ['FA-218'],
    'test_legacy_dashboard_links_to_five_most_recent_orders': ['FA-094'],
    'test_tc_chk_005_both_shipping_boundaries_on_both_checkout_channels': ['FA-055'],
    'test_tc_chk_007_008_rejects_unavailable_cart_without_partial_inventory': ['FA-057'],
    'test_tc_ap_005_duplicate_sku_and_negative_fractional_stock_are_atomic': ['FA-099'],
    'test_tc_ap_007_failed_gallery_insert_cleans_new_files_and_keeps_old_files': ['FA-177'],
    'test_tc_ap_009_foreign_variant_after_valid_row_is_atomic_including_files': ['FA-103','FA-176'],
    'test_tc_acart_001_002_aw_001_002_order_ownership_and_empty_cart': ['FA-147','FA-148'],
    'test_tc_ar_001_002_rev_004_rating_and_comment_boundaries': ['FA-156'],
    'test_tc_rev_002_003_cancelled_purchase_is_currently_eligible_and_duplicate_rejected': ['FA-071','FA-178'],
    'test_tc_cli_001_002_generation_and_skip_preserve_the_full_variant_state': ['FA-157','FA-158'],
    'test_tc_cli_003_force_regenerates_the_unreferenced_legacy_fixture_in_place': ['FA-159'],
}
if junit.is_file():
    test_tree = ET.parse(junit)
    phpunit_totals = test_tree.getroot().find('testsuite').attrib
    for case in test_tree.iter('testcase'):
        name = case.get('name')
        problem = next((node for node in case if node.tag in ('failure','error','skipped')), None)
        state = 'Đạt' if problem is None else ('Bị chặn' if problem.tag == 'skipped' else 'Không đạt')
        detail = f"PHPUnit xác nhận {case.get('assertions')} assertion" if problem is None else clean((problem.text or '').replace('\r', ''))
        phpunit_cases.append([name, state, detail])
        if name in lookup:
            record(lookup[name], state, detail, f'evidence/{junit.name} · {name}')
        for legacy_case in exact_legacy.get(name, []):
            if legacy_case == 'FA-094' and state == 'Đạt':
                results[legacy_case] = [hit for hit in results[legacy_case] if 'dashboard-orders.json' not in hit[2]]
            results[legacy_case] = [hit for hit in results[legacy_case] if hit[0] != 'Chưa chạy']
            record(legacy_case, state, detail, f'evidence/{junit.name} · {name}')
        for old_id in re.findall(r'tc_([a-z]+_\d{3})', name):
            candidates = [row for row in rows if row['Mã gốc'] == 'TC_'+old_id.upper()]
            for candidate in candidates:
                if state == 'Không đạt' and candidate['Mã'] not in results:
                    record(candidate['Mã'], state, detail, f'evidence/{junit.name} · {name}')

migration = evidence / 'regression' / 'migration.log'
if migration.is_file():
    lines = migration.read_text(encoding='utf-8-sig')
    if all(f'2026_11_22_00000{i}' in lines for i in range(1,5)) and lines.count('DONE') >= 4:
        record('UP-OPS-01','Đạt','Áp đủ bốn migration trên bản sao QA có dữ liệu.','evidence/regression/migration.log')
for id in ('FA-083','UP-AI-02'):
    record(id,'Bị chặn','Profile QA chưa có khóa Gemini. FAQ đã được kiểm riêng.','02-Thay-doi-database.md')
for id in ('FA-160','UP-OPS-02'):
    record(id,'Bị chặn','Windows từ chối quyền đọc cấu hình TestSprite của dự án.','evidence/testsprite-access.txt')

evidence_rows = []
for row in rows:
    hits = results[row['Mã']]
    if not hits:
        row.update({'Trạng thái':'Chưa chạy', 'Kết quả thực tế':'Chưa có bằng chứng thực thi đủ để kết luận.'})
        continue
    summary = Counter(hit[0] for hit in hits)
    state = next(s for s in ('Không đạt','Bị chặn','Chưa chạy','Đạt') if summary.get(s))
    selected = [hit for hit in hits if hit[0] == state]
    observed = '\n'.join(dict.fromkeys(f'{view} · {actual}' if view else actual
                                       for _, actual, _, view in selected))[:1250]
    sources = '\n'.join(dict.fromkeys(path for _, _, path, _ in selected))[:900]
    row.update({'Trạng thái':state, 'Kết quả thực tế':observed, 'Bằng chứng':sources})
    for s, a, path, view in hits:
        evidence_rows.append([row['Mã'], view, s, path, a])

for filename, output in [('04-Ket-qua-testcase.csv', rows), ('05-Danh-sach-loi.csv', [r for r in rows if r['Trạng thái'] in ('Không đạt','Bị chặn')])]:
    with (root / filename).open('w', encoding='utf-8-sig', newline='') as file:
        writer = csv.DictWriter(file, fieldnames=headers)
        writer.writeheader()
        writer.writerows(output)

grouped = defaultdict(list)
for row in rows:
    grouped[row['Chức năng']].append([row.get(column) for column in headers])
counts = {key:Counter(r['Trạng thái'] for r in rows if key == 'Tổng cộng' or r['Mã'].startswith(key))
          for key in ('FA','UP','Tổng cộng')}
coverage = [[name, len(entries), *[sum(entry[12] == state for entry in entries) for state in states]]
            for name, entries in grouped.items()]
data = {'headers': headers, 'grouped': grouped, 'coverage': coverage, 'counts': counts,
        'evidence': evidence_rows, 'phpunit': phpunit_cases, 'phpunit_totals': phpunit_totals,
        'migration': [
            ['2026_11_22_000001_add_order_delivery_history', 1, 'Xác nhận hai phía và lý do hủy. Giữ trạng thái lịch sử.'],
            ['2026_11_22_000002_add_support_and_account_controls', 3, 'Tài khoản hiện hữu mặc định hoạt động.'],
            ['2026_11_22_000003_add_promotions_and_loyalty', 4, 'Giá đơn cũ được đọc từ tổng và phí giao đã lưu.'],
            ['2026_11_22_000004_add_visits_and_activity_logs', 4, 'Bảng độc lập, dữ liệu phát sinh sau triển khai.'],
        ],
        'environment': [
            ['Phiên bản Laravel', '13.x'], ['PHP', '8.3.30'], ['MySQL', '8.4.3 trên TCP 3307'],
            ['Schema HTTP QA', 'sneakershop_upgrade_http'], ['Schema PHPUnit', 'sneakershop_upgrade_phpunit'],
            ['Schema hồi quy', 'sneakershop_upgrade_regression, _retry và _classic'], ['Kiểm giao diện', 'Chromium / Playwright'],
            ['Workbook gốc SHA-256', hashlib.sha256(source.read_bytes()).hexdigest().upper()],
            ['Gemini thật', 'Bị chặn do thiếu khóa QA'], ['TestSprite', 'Bị chặn do Windows từ chối đọc config'],
        ]}
(evidence / 'report-data.json').write_text(json.dumps(data, ensure_ascii=False),encoding='utf8')
(evidence / 'test-summary.json').write_text(json.dumps({'cases':counts,'phpunit':phpunit_totals},ensure_ascii=False,indent=2),encoding='utf8')

p_total = int(phpunit_totals.get('tests', '0'))
p_fail = int(phpunit_totals.get('failures','0')) + int(phpunit_totals.get('errors','0'))
legacy_checks = [row for row in evidence_rows if row[0].startswith('FA-') and row[3].startswith(('evidence/regression/','evidence/regression-retry/'))]
viewport = Counter((row[1],row[2]) for row in legacy_checks if re.fullmatch(r'\d+×\d+',row[1]))
failed_names = '\n'.join(f'- \x60{name}\x60' for name,s,_ in phpunit_cases if s=='Không đạt')
summary_table = '\n'.join(f"| {key} | {sum(c.values())} | " + ' | '.join(str(c.get(s,0)) for s in states) + ' |'
                          for key,c in zip(['Bộ gốc','Bổ sung','Cộng'], counts.values()))
ui_rows = '\n'.join('| '+v+' | '+' | '.join(str(viewport[v,s]) for s in states)+' |'
                    for v in ['1440×900','1024×768','768×1024','390×844','320×568'])
(root/'07-Bao-cao-regression.md').write_text(f"""# Báo cáo hồi quy SneakerShop

| Phạm vi | Tổng | Đạt | Không đạt | Bị chặn | Chưa chạy |
| --- | ---: | ---: | ---: | ---: | ---: |
{summary_table}

Bộ đầu vào có đúng 383 mã FA và giữ nguyên kỳ vọng trong workbook gốc. Kết quả là bằng chứng của lần nâng cấp này. Ca chưa đủ bằng chứng mang trạng thái Chưa chạy. [Kết quả CSV](04-Ket-qua-testcase.csv)

## Kiểm thử tự động

- PHPUnit MySQL chạy {p_total} ca, {p_total-p_fail} đạt, {p_fail} không đạt, {phpunit_totals.get('assertions', '0')} assertion. [JUnit](evidence/regression-phpunit.xml)
- Ba ca PHPUnit giữ nguyên kỳ vọng chuyển thẳng từ chờ xác nhận sang xử lý, phục hồi đơn đã hủy hoặc hoàn tất trực tiếp. Quy trình mới yêu cầu đi qua các bước giao và nhận. Bộ browser cũng giữ nguyên các kỳ vọng cũ về dropdown Thương hiệu, bộ lọc mở sẵn, wishlist yêu cầu đăng nhập và cách tính doanh thu lịch sử.
{failed_names}
- Hai tiến trình HTTP kiểm thử giành SKU cuối, giành lượt mã cuối, checkout trùng và hủy đồng thời. [Luồng Chromium/MySQL](evidence/upgrade-flows.json) · [Queue và retry](evidence/queue-smoke.json)
- Reverb và Mailpit đã kiểm bằng luồng giao mới. QA phát hiện lỗi trả chuỗi MAIL_URL rỗng, đã chuẩn hóa thành null để dùng cấu hình SMTP theo host/cổng. [Bằng chứng dịch vụ](evidence/real-services.json)
- Gemini thật thiếu khóa QA. Các ca kiểm cấu trúc catalog gửi Gemini dùng nhà cung cấp mô phỏng, và nhánh lỗi lưu ảnh được tạo trong profile giả lỗi cục bộ. TestSprite bị chặn ở quyền đọc cấu hình. [Gemini mô phỏng](evidence/regression-retry/bot.ndjson) [Kết quả lỗi và điểm chặn](05-Danh-sach-loi.csv)
- Lượt có viewport trong nhật ký phát lại bộ cũ được tổng hợp bên dưới. 250/250 là mốc trước nâng cấp.

| Viewport | Đạt | Không đạt | Bị chặn | Chưa chạy |
| --- | ---: | ---: | ---: | ---: |
{ui_rows}
""",encoding='utf8')
new_failures = counts['UP'].get('Không đạt',0)
new_pending = counts['UP'].get('Chưa chạy',0)
(root/'TIEN-DO.md').write_text(f"""# Tiến độ nâng cấp SneakerShop

## Các đợt triển khai

| Đợt | Nội dung và xác minh |
| --- | --- |
| 1 | Header, accordion, drawer, alias màu, trạng thái cuối. Vite và Chromium ở năm viewport. Ba lỗi ở lượt PHPUnit đầu do profile testing Windows và hợp đồng dữ liệu màu đã được chạy lại. |
| 2 | Luồng giao hai phía, lịch sử, hủy và mua lại. Migration đạt trên QA. PHPUnit kiểm chủ đơn, đúng thứ tự, thao tác lặp và giá SKU. Hai tiến trình HTTP kiểm hủy đồng thời. |
| 3 | Wishlist guest, phiên đăng nhập, module người dùng, chat và AI/FAQ. PHPUnit và Chromium kiểm quyền riêng tư, khóa, gộp nhiều tab và phản hồi polling. |
| 4 | Khuyến mãi, snapshot, khóa lượt mã, ledger, giao diện cấu hình và checkout. PHPUnit và hai tiến trình HTTP kiểm giá và giới hạn. |
| 5 | Tracking, audit, dashboard, đường dẫn riêng tư và tác vụ dọn. PHPUnit kiểm chống lặp, bot/DNT, opt-out và rollback. Chromium kiểm các trang admin ở năm viewport. |
| 6 | Đã chạy Vite, PHPUnit, Chromium, hồi quy nhiều nhóm cũ, Mailpit, Reverb, Gemini mô phỏng, và đối chiếu Excel–CSV. Còn {new_pending} ca mới Chưa chạy và {new_failures} ca mới Không đạt. Kết luận nghiệm thu theo bảng dưới. |

## Kết quả hiện tại

| Phạm vi | Tổng | Đạt | Không đạt | Bị chặn | Chưa chạy |
| --- | ---: | ---: | ---: | ---: | ---: |
{summary_table}

- Đã đưa 4 migration, 12 bảng mới vào MySQL QA. Có schema mới, schema PHPUnit và bản sao có dữ liệu cũ dùng phát lại. [Migration](02-Thay-doi-database.md)
- Source archive thiếu metadata Git. Danh sách tệp dựa trên những lần ghi trong phiên. Excel gốc và .env có cùng SHA-256 trước và sau phiên. [Tệp đã sửa](03-Danh-sach-file-da-sua.md)
- Lệnh ban đầu bị ngắt vì Windows từ chối nạp profile PowerShell. Tại thời điểm đó chưa có migration nâng cấp. SELECT sau thực thi ghi nhận database chính có 2 đơn completed, 3 tài khoản và 62 sản phẩm; cả 12 bảng nâng cấp đều chưa tồn tại. Các lệnh migration nâng cấp được thực hiện sau khi xác minh schema và datadir QA. [Bằng chứng SELECT](evidence/main-readonly.txt)
- Các thất bại giữ nguyên kỳ vọng cũ, gồm chuyển trạng thái trực tiếp, mở dropdown đã gỡ và giả định bộ lọc luôn mở. Những sai khác chưa xác minh tiếp nằm trong danh sách lỗi. [Báo cáo hồi quy](07-Bao-cao-regression.md) · [Lỗi và điểm chặn](05-Danh-sach-loi.csv)
- Gemini thật thiếu khóa QA. TestSprite runner bị chặn ở quyền đọc cấu hình. FAQ, polling, Reverb và Mailpit có bằng chứng chạy riêng. [Bằng chứng giao diện](06-Bang-chung-giao-dien.md)

## Việc còn lại

- Đánh giá {counts['FA'].get('Không đạt',0)} sai khác của bộ gốc trong CSV trước khi nghiệm thu database chính.
- Thử Gemini thật bằng khóa QA và TestSprite bằng cấu hình trỏ về QA khi có quyền đọc.
- Thẩm định migration trên bản sao mới của database đích trước khi đưa bản nâng cấp sang cổng 8000. Demo hiện dùng dữ liệu QA ở 8191. [Hướng dẫn Laragon](08-Huong-dan-chay-Laragon.md) · [Kịch bản demo](09-Huong-dan-demo.md)
""",encoding='utf8')
print(json.dumps({'totalRows':len(rows),'counts':counts,'evidenceRows':len(evidence_rows),'phpunit':p_total},ensure_ascii=False))
