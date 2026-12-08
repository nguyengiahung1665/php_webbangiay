
def write_csv(filename,header,rows):
    temporary=run/(filename+'.pending')
    with temporary.open('w',encoding='utf-8-sig',newline='') as out:
        writer=csv.writer(out)
        writer.writerow(header)
        writer.writerows(rows)
    shutil.copyfile(temporary,qa/filename)

def compact(rows,key,limit=6500):
    terms=list(dict.fromkeys(x[key] for x in rows if x.get(key)))
    if not terms:return '—'
    value=' | '.join(terms)
    return value if len(value)<=limit else value[:limit-52]+' … Xem nhật ký được liên kết để đọc phần còn lại.'

def result_row(case,id,rollup,status,rows,viewport):
    details=compact(rows,'actual')
    if not rows:
        details='Chưa có log thực thi độc lập cho testcase hoặc viewport này.'
    elif status=='Chưa chạy':
        details='Có kiểm tra một phần, chưa đủ nhánh hoặc viewport để kết luận. '+details
    return [id,case['Mã testcase'],rollup,case['Mã cũ'],case['Mã chức năng'],case['Tên testcase'],case['Vai trò'],
            case['Endpoint'],case['Màn hình'],viewport,case['Fixture và trạng thái'],
            case['Fixture và trạng thái'],compact(rows,'steps',4500),case['Kết quả mong đợi'],details,
            status,compact(rows,'evidence',14000),compact(rows,'tool',1000),sha,
            max((x['at'] for x in rows),default='—')]

global_cases={}
view_rows=[]
csv_rows=[]
for case in plan:
    id=case['Mã testcase']
    verdict,attempts,byvp=pick_case(case)
    global_cases[id]={'case':case,'status':verdict,'runs':attempts}
    csv_rows.append(result_row(case,id,'Testcase',verdict,attempts,case['Viewport']))
    for viewport,(status,rows) in byvp.items():
        key=id+'-'+viewport.replace('×','x')
        view_rows.append((key,id,viewport,status,rows))
        csv_rows.append(result_row(case,key,'Viewport',status,rows,viewport))
write_csv('05-Ket-qua-thuc-thi.csv',
          ['ID','ID kế hoạch','Cấp kết quả','Mã cũ','Chức năng','Tên testcase','Vai trò','Endpoint','Màn hình','Viewport',
           'Điều kiện','Dữ liệu','Bước thực tế','Kết quả mong đợi','Kết quả quan sát','Trạng thái','Bằng chứng','Công cụ test',
           'Phiên bản source SHA-256','Thời điểm UTC'],csv_rows)
counts=Counter(x['status'] for x in global_cases.values())
planned={id:data for id,data in global_cases.items() if data['case']['Nguồn']!='Bổ sung trong lượt chạy'}
original_counts=Counter(x['status'] for x in planned.values())
view_counts=Counter(status for _,_,_,status,_ in view_rows)

def evidence_items(text):
    refs=[]
    for value in text.split(' | '):
        f=value.strip().split(' dòng ')[0].split(' mục ')[0]
        if f.startswith('evidence/') and (qa/f).is_file():
            refs.append(f)
    return refs

def defect(ident,scope,title,risk,affected):
    items=[global_cases[k] for k in affected if k in global_cases and global_cases[k]['status']=='Không đạt']
    if not items:return None
    ids=[x['case']['Mã testcase'] for x in items]
    failures=[r for x in items for r in x['runs'] if r['status']=='Không đạt']
    evs=list(dict.fromkeys(f for r in failures for f in evidence_items(r['evidence'])))
    return [ident,risk,scope,title,', '.join(ids),
            compact(failures,'steps',4500),compact(failures,'actual',5000),', '.join(evs),
            max((r['at'] for r in failures),default='—'),'Không đạt']
known=[
 ('BUG-001','Header và responsive','Menu mobile mở bằng JavaScript nhưng drawer vẫn bị CSS ẩn ở 1024×768','High',['FA-234']),
 ('BUG-002','API danh sách sản phẩm','Query filter không đúng kiểu dẫn tới HTTP 500','High',['FA-196']),
 ('BUG-003','Dữ liệu ảnh ở cổng 8000','Một mẫu giày đang trỏ tới thumbnail của mẫu khác','Medium',['FA-195']),
 ('BUG-004','Quản trị danh mục','Slug trùng chưa được phản hồi theo validation','High',['FA-210']),
 ('BUG-005','Quản trị thương hiệu','Slug trùng chưa được phản hồi theo validation','High',['FA-211']),
 ('BUG-006','Tạo sản phẩm admin','Giá vượt giới hạn lưu trữ trả HTTP 500 thay vì lỗi validation','High',['FA-207']),
 ('BUG-007','Checkout COD','Dữ liệu điện thoại sai vẫn được chấp nhận','High',['FA-382']),
 ('BUG-008','Đánh giá đồng thời','Hai yêu cầu đồng thời lưu trùng đánh giá cho cùng khách và sản phẩm','High',['FA-203']),
 ('BUG-009','Yêu thích','Hai lần toggle song song của cùng khách có thể trả HTTP 500','High',['FA-202']),
 ('BUG-010','Yêu thích','Danh sách yêu thích trả HTTP 500 sau khi sản phẩm đã lưu bị xóa mềm','High',['FA-202']),
 ('BUG-011','Quản trị biến thể','Tổ hợp size và màu trùng trả HTTP 500','High',['FA-208']),
 ('BUG-012','Quản trị đơn hàng','POST cho đổi completed sang pending dù giao diện khóa thao tác','High',['FA-212']),
 ('BUG-013','Quản trị sản phẩm','Hai yêu cầu tạo cùng tên gây HTTP 500 ở một yêu cầu','Medium',['FA-207']),
]
defects=[]
handled=set()
for record in known:
    bug=defect(*record)
    if bug:
        defects.append(bug);handled.update(x for x in record[-1] if global_cases.get(x,{}).get('status')=='Không đạt')
for id,result in global_cases.items():
    if result['status']=='Không đạt' and id not in handled:
        case=result['case']
        bug=defect('CHECK-'+id,case['Mã chức năng'],case['Tên testcase'],
          {'P0':'High','P1':'Medium','P2':'Low'}.get(case['Ưu tiên'],'Medium'),[id])
        if bug:defects.append(bug)
write_csv('06-Danh-sach-loi.csv',
    ['Mã lỗi','Mức độ','Phân hệ','Tiêu đề','Testcase','Bước tái hiện','Kết quả thực tế','Bằng chứng',
     'Thời điểm UTC','Trạng thái'],
    defects)

role_table=[]
for role in ['GUEST','CUSTOMER_A','CUSTOMER_B','ADMIN','OPS_QA','SYSTEM']:
    assigned=[result for result in global_cases.values() if role in result['case']['Vai trò'].split(', ')]
    status=Counter(result['status'] for result in assigned)
    covered={result['case']['Mã chức năng'] for result in assigned if result['status'] in {'Đạt','Không đạt'}}
    main=[entry for entry in view_rows if role in pmap[entry[1]]['Vai trò'].split(', ')]
    view_status=Counter(entry[3] for entry in main)
    role_table.append([role,len(assigned),*(status[s] for s in states),len(covered),len(main),*(view_status[s] for s in states)])
write_csv('08-Coverage-theo-vai-tro.csv',[
    'Vai trò','Testcase giao',*states,'Số chức năng đã kiểm có kết luận','Dòng viewport giao',
    'Viewport Đạt','Viewport Không đạt','Viewport Bị chặn','Viewport Chưa chạy'
],role_table)

def tab(headers,table):
    def cell(x):
        return str(x).replace('|',r'\|').replace('\n',' ')
    return '\n'.join(['| '+' | '.join(map(cell,headers))+' |','| '+' | '.join('---' for _ in headers)+' |'] +
                     ['| '+' | '.join(map(cell,row))+' |' for row in table])
def localref(file):
    return f'[{Path(file).name}]({file})'
journal_files=sorted(ev.glob('*.ndjson'))
jmenu=[]
for p in journal_files:
    rows=read_nd(p)
    if not rows:continue
    current=Counter(r['status'] for r in rows)
    jmenu.append([localref('evidence/'+p.name),len(rows),*(current[s] for s in states),min(x['at'] for x in rows),max(x['at'] for x in rows)])
evidence_doc=[
'# Bằng chứng kiểm thử SneakerShop',
'Bản thực thi chỉ tổng hợp lượt chạy hiện tại. Các lần chạy lại giữ được log theo thời gian. Kết quả từng mã và từng viewport nằm trong [CSV thực thi](05-Ket-qua-thuc-thi.csv).',
'## Nhật ký mới ghi theo ca',
tab(['Nhật ký','Lượt ghi',*states,'Đầu UTC','Cuối UTC'],jmenu),
'## Kiểm tra backend, nguồn và tích hợp',
'- [PHPUnit mới](evidence/phpunit-junit.json), [Vite build](evidence/build.log), [danh sách tiến trình chạy lại harness](evidence/replay/processes.json). Nhật ký PHPUnit công bố tên phương thức, thời gian, assertion và kết quả. Các tệp JUnit/log quá chi tiết ở vùng runtime QA riêng.',
'- [Tranh chấp thật ở hai tiến trình](evidence/replay/concurrency.json). Bằng chứng gồm cổng HTTP, connection ID MySQL đã chồng lấn, tình trạng khóa và before/after.',
'- [Điều chỉnh cách ly kho ảnh](evidence/qa-storage-correction.json). Tệp do QA sinh được đối chiếu với MySQL chính ở chế độ đọc, chuyển về kho QA. Các ca storage được chạy lại với cùng kỳ vọng.',
]
if (ev/'bundle-check.json').is_file():
    evidence_doc.append('- [Hash HTTP của bundle](evidence/bundle-check.json). QA dùng cùng CSS đang phục vụ tại 8000 và bundle JS cấu hình Reverb QA. Vite tạo bản mới trong thư mục tạm. JS bản build mới trùng byte với JS ở 8000, CSS có hash khác.')
if (ev/'seeder-run.json').is_file():
    evidence_doc.append('- [Seeder QA hai lần](evidence/seeder-run.json). Tệp ghi bộ đếm, SKU, kho và hash định danh biến thể.')
for image in ('realtime-admin-bell.png','realtime-customer-order.png','ui-FA-234-1024-GUEST.png','ui-FA-232-1440-GUEST.png','ui-live-1024-hamburger.png'):
    if (ev/image).is_file():
        evidence_doc.append('- '+localref('evidence/'+image))
evidence_doc+=['## Ca Không đạt có bằng chứng',
               tab(['Mã','Phân hệ','Tiêu đề','Testcase','Nhật ký'],[
    (row[0],row[2],row[3],row[4],', '.join(localref(f) for f in row[7].split(', ') if f))
    for row in defects]),
'Khi chạy lại, lựa đúng mã và viewport, giữ context và fixture theo CSV. Không đưa password, token, key, cookie hoặc URL ký vào log chia sẻ.'
]
(qa/'07-Bang-chung-kiem-thu.md').write_text('\n\n'.join(evidence_doc)+'\n',encoding='utf8')

def old_recheck_table():
    source=qa.parent/'acceptance-20261121'/'Ket-qua-theo-ma-ca.csv'
    if not source.is_file():return 'Workspace thiếu bảng kết quả cũ.'
    with source.open(encoding='utf-8-sig',newline='') as handle:
        original=list(csv.DictReader(handle))
    selected={'Không đạt','Bị chặn'}
    table=[]
    for r in original:
        code=r['Mã TC']
        if r['Trạng thái'] not in selected:continue
        refs=[]
        for key,value in global_cases.items():
            if code in {x.strip() for x in value['case']['Mã cũ'].split(',')}:
                refs.append(f"{key} {value['status']}")
        table.append([code,r['Trạng thái'],', '.join(refs) or '—'])
    return tab(['Mã cũ','Kết quả cũ','Các ca liên quan trong lượt cuối'],table)

missing=[(id,v) for id,v in global_cases.items() if v['status']=='Chưa chạy']
blocked=[(id,v) for id,v in global_cases.items() if v['status']=='Bị chặn']
t=datetime.now(timezone.utc).isoformat(timespec='seconds')
summary_doc=[
'# Tổng hợp chạy kiểm thử SneakerShop',
f'Chốt số liệu lúc {t}. Phiên bản SHA-256 {sha} trên {len(scope)} tệp nguồn. '+('Fingerprint trùng kế hoạch Prompt 1.' if sha==oldsha else 'Fingerprint đã khác kế hoạch Prompt 1.'),
f'**{len(planned)} testcase trong kế hoạch**. '+('Có thêm '+str(len(global_cases)-len(planned))+' testcase bổ sung.' if len(global_cases)>len(planned) else 'Kết quả viewport được lưu riêng.'),
tab(['Phạm vi','Tổng',*states],[('Kế hoạch',len(planned),*(original_counts[s] for s in states)),
    ('Tổng gồm ca bổ sung',len(global_cases),*(counts[s] for s in states)),('Dòng theo viewport',len(view_rows),*(view_counts[s] for s in states))]),
'Các lần ở 1440×900, 1024×768, 768×1024, 390×844 và 320×568 có kết quả riêng. Các ca nhiều vai trò có thể xuất hiện ở nhiều hàng coverage.',
'Đo coverage theo 81 cặp method/URI tường minh trong route list, 50 màn hình chính × 5 viewport và số ca theo vai trò đã giao. HEAD tương ứng với route GET được kiểm cùng hợp đồng rõ trong log route. Ma trận là coverage theo phạm vi nghiệm thu, không phải tỷ lệ code line/branch.',
f'**PHPUnit** {php_summary["Đạt"]}/{php_summary["tests"]}, {php_summary["assertions"]} assertions. Vite build vào thư mục QA tạm, giữ bundle đang phục vụ ở 8000. [JUnit rút gọn](evidence/phpunit-junit.json) · [Vite](evidence/build.log)',
'## Phạm vi đã chạy',
'- Playwright tái chạy harness trên QA replay (8111/8113) và chạy các ca mới ở 8096/8097, các lỗi Gemini mock ở 8120. API và ca session dùng cookie/token riêng, thao tác dữ liệu ở MySQL 3307. Cổng 8000 chỉ dùng GET/HEAD công khai.',
'- Phiên này không sửa mã nguồn ứng dụng. Do PHP dev server trên Windows không dùng storage path từ biến môi trường như CLI, một số file thử ban đầu đến đường dẫn mặc định. Đã đối chiếu 6 file public với MySQL chính (0 tham chiếu), chuyển 6 file và 1 file signed thử sang kho QA, cấu hình router QA gọi useStoragePath và chạy lại signed storage/ca ảnh. [Nhật ký điều chỉnh](evidence/qa-storage-correction.json)',
'- Tính Đạt khi lời khẳng định được thực thi có bằng chứng mới. Chi tiết viewport chưa đủ có thể giữ Chưa chạy dù đã quan sát được một phần. Lỗi bộ chạy/fixture không tự được biến thành lỗi ứng dụng.',
'- Build Vite thành công vào thư mục tạm. CSS mới có hash khác bản đang phục vụ; kiểm thử UI dùng CSS đang phục vụ. Lỗi drawer 1024×768 được tái hiện trên cả 8000 và QA. [Đối chiếu bundle](evidence/bundle-check.json)',
'## Lỗi cần xem',
tab(['Mã','Mức','Tiêu đề','Ca'],[(s[0],s[1],s[3],s[4]) for s in defects]) if defects else 'Chưa có testcase Không đạt trong bản tổng hợp hiện tại.',
'## Ca còn Bị chặn',
tab(['ID','Tên','Điều kiện còn thiếu'],[(id,row['case']['Tên testcase'],compact(row['runs'],'actual',500)) for id,row in blocked]) if blocked else 'Không có ca Bị chặn.',
'## Đối chiếu các ca cần kiểm lại từ đợt trước',
'Tra trạng thái cũ trong [CSV nghiệm thu trước](../acceptance-20261121/Ket-qua-theo-ma-ca.csv) và dùng bằng chứng mới cho kết luận ở đây. Reverb đã thực thi trên môi trường QA. Các ca dùng Gemini thật và runner TestSprite vẫn bị chặn.',
old_recheck_table(),
'## Điểm tiếp tục',
(f'Còn {len(missing)} mã Chưa chạy. [CSV kết quả](05-Ket-qua-thuc-thi.csv) giữ log một phần và bước thực tế cho từng mã.' if missing else 'Không còn testcase ở trạng thái Chưa chạy. Hai ca Bị chặn cần khóa Gemini QA và quyền đọc runner TestSprite để thực thi.'),
tab(['ID','Ưu tiên','Tên','Bằng chứng một phần'],[(id,row['case']['Ưu tiên'],row['case']['Tên testcase'],
    'Có' if row['runs'] else '—') for id,row in sorted(missing,key=lambda v:(v[1]['case']['Ưu tiên'],v[0]))]) if missing else 'Các testcase có kết luận hoặc lý do chặn trong CSV.',
]
(qa/'09-Tong-hop-chay-test.md').write_text('\n\n'.join(summary_doc)+'\n',encoding='utf8')
result={'sha':sha,'original':dict(original_counts),'all':dict(counts),'viewports':dict(view_counts),'phpunit':php_summary,
        'defects':len(defects),'missing':[id for id,_ in missing],'blocked':[id for id,_ in blocked],'role':role_table,'families':dict(families)}
(run/'execution-summary.json').write_text(json.dumps(result,ensure_ascii=False,indent=2),encoding='utf8')
print(json.dumps(result,ensure_ascii=False))
