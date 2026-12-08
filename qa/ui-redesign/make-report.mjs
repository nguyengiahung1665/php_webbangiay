import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';

const dir='qa/ui-redesign';
const read=async file=>fs.readFile(path.join(dir,file),'utf8');
const load=async file=>JSON.parse((await read(file+'.json')).replace(/^\uFEFF/,''));
const [before,after,actions,routes]=await Promise.all(['before','after','actions','routes'].map(load));
const xml=await read('phpunit-final.xml');
const firstSuite=xml.match(/<testsuite\b[^>]*\btests="(\d+)" assertions="(\d+)" errors="(\d+)" failures="(\d+)" skipped="(\d+)"/);
assert.ok(firstSuite,'Thiếu số liệu JUnit');
const [total,assertions,errors,failed,skipped]=firstSuite.slice(1).map(Number);
const viewports=['1440×900','1280×800','1024×768','768×1024','390×844','320×568'];
assert.equal(before.length,414);
assert.equal(after.length,432);
assert.equal(actions.length,14);
const old=new Map(before.map(row=>[row.id+'@'+row.width,row]));
const groupNames={critical:'Điều hướng, form và đơn hàng',store:'Cửa hàng và thanh toán',admin:'Quản trị',support:'Chat và hỗ trợ'};
const labelNames={home:'Trang chủ',catalog:'Danh mục',product:'Chi tiết sản phẩm',cart:'Giỏ hàng',checkout:'Thanh toán',orders:'Lịch sử đơn',dashboard:'Dashboard','admin-products':'Danh sách sản phẩm','admin-product-edit':'Sửa sản phẩm','admin-product-create':'Tạo sản phẩm','admin-product-variant':'Thêm dòng SKU','header-account':'Menu tài khoản','header-menu':'Điều hướng','catalog-filters':'Bộ lọc','product-gallery':'Gallery','chat-admin':'Hội thoại quản trị','chat-customer':'Hội thoại khách','admin-notifications':'Panel thông báo'};
const screenNumbers=new Map([...new Set(after.map(row=>row.id))].map((id,i)=>[id,i+1]));
const headers=['Mã ca','Nhóm','Trang hoặc trạng thái','Route','Vai trò','Viewport','Mức độ','Bước thực hiện','Kỳ vọng','Thực tế','Trạng thái','Trước sửa','Ảnh trước','Ảnh sau'];
const rows=after.map(row=>{
    const viewport=row.width+'×'+row.height;
    const prev=old.get(row.id+'@'+row.width);
    const number=String(screenNumbers.get(row.id)).padStart(3,'0');
    const code='UI-VIEW-'+number+'-'+row.width;
    const severity=row.issues.some(i=>i.includes('HTTP 5')||i.includes('Sai vai trò'))?'Cao':row.issues.length?'Trung bình':'Thấp';
    return [code,groupNames[row.group],labelNames[row.id]??row.id,row.route,row.role,viewport,severity,
        'Mở trang bằng phiên '+row.role+' và viewport '+viewport+'. Mở trạng thái '+row.id+' theo bộ chạy khi có.',
        'Mở đúng route và vai trò. Kiểm phần tử tương tác, tràn ngang, heading, nhãn, ảnh, vùng cuộn và lỗi trình duyệt.',
        row.issues.join(' | ')||'HTTP '+row.http+'. Đạt các kiểm tra DOM, layout và tương tác được định nghĩa.',
        row.status,prev?.issues.join(' | ')||(prev?'Qua bộ kiểm baseline.':'Ca bổ sung sau baseline.'),
        prev?.screenshot||'',row.screenshot||''];
});
const actionRows=actions.map(row=>[row.id,'Thao tác nghiệp vụ',row.title,row.route,row.role,row.width+'×'+row.height,
    'Cao',row.title+' theo actions.mjs và quan sát trạng thái sau thao tác.',row.expected,
    String(row.actual).replace(/\u001b\[[0-9;]*m/g,''),row.status,'','',row.screenshot||'']);
const all=rows.concat(actionRows);
const statuses=['Đạt','Không đạt','Bị chặn','Chưa chạy'];
const count=data=>Object.fromEntries(statuses.map(s=>[s,data.filter(row=>Array.isArray(row)?row[10]===s:row.status===s).length]));
const summary=[['Bộ ảnh trước sửa',before.length,...Object.values(count(before))],
    ['Bộ ảnh sau sửa',rows.length,...Object.values(count(rows))],['Thao tác Chromium',actionRows.length,...Object.values(count(actionRows))],
    ['Tổng kết quả lần chỉnh UI',all.length,...Object.values(count(all))]];
const write=async (file,content)=>fs.writeFile(path.join(dir,file),content);
const csvRow=row=>row.map(value=>'"'+String(value).replaceAll('"','""')+'"').join(',');
await write('04-Ket-qua-test-UI.csv','\uFEFF'+[headers,...all].map(csvRow).join('\r\n')+'\r\n');
const issues=[
['UI-01','Điều hướng và bàn phím','Cao','/, mọi trang storefront','1440, 1024, 390, 320','Tài khoản ẩn dưới 600 px. Drawer chưa giữ Tab trong panel.','Dùng chung quản lý drawer, hiển thị icon tài khoản, tăng vùng bấm và đóng bằng Escape.','layouts/app.blade.php, ui.js, app.css','header-menu-320x568.jpg','header-account-320x568.jpg','UI-MENU-01, UI-MENU-02, UI-MENU-03'],
['UI-02','Form, responsive và khả năng truy cập','Cao','/admin/san-pham/{id}/sua','1440, 390, 320','Ô biến thể và trường ảnh thiếu nhãn. Dòng SKU dày, khó nhập.','Gắn nhãn cho ô hiện có và ô động. Chuyển dòng SKU sang lưới co giãn, giữ trường form.','admin/products/{create,edit}.blade.php, app.css','admin-product-edit-320x568.jpg','admin-product-edit-320x568.jpg','UI-ADMIN-02'],
['UI-03','Bảng và focus','Trung bình','/admin/don-hang, /don-hang, các bảng quản trị','768, 390, 320','Bảng cuộn ngang thiếu điểm focus và tên vùng.','Đặt tabindex và tên vùng. Giữ hàng và cột để đọc dữ liệu đầy đủ.','orders/index.blade.php, các Blade bảng admin','orders-320x568.jpg','orders-320x568.jpg','UI-ORDER-01'],
['UI-04','Trang chủ, hình ảnh và khoảng cách','Trung bình','/','1440, 390, 320','Hero cao. Khu vực giới thiệu và thẻ sản phẩm lặp nhiều.','Thu gọn hero. Dùng ảnh sản phẩm từ kho lưu trữ nếu tìm được. Giảm lặp giữa các nhóm và giữ đường dẫn thật.','home.blade.php, product-card.blade.php, ui.js, app.css','home-1440x900.jpg','home-1440x900.jpg','UI-MENU-01'],
['UI-05','Bộ lọc và tương phản','Trung bình','/san-pham','1440, 768, 320','Các nhóm đã có accordion. Nút áp dụng ở cuối form dài.','Tăng phân tách giữa nhóm, hiển thị CTA rõ trong drawer, giữ URL kết hợp và dữ liệu màu hiện có.','products/index.blade.php, ui.js, app.css','catalog-filters-320x568.jpg','catalog-filters-320x568.jpg','UI-CATALOG-01'],
['UI-06','Ảnh và biến thể','Cao','/san-pham/{slug}','1440, 390, 320','Trạng thái chọn và nhãn cho công nghệ hỗ trợ thiếu. Cảnh báo chọn SKU chỉ hiện toast.','Thêm aria-pressed, thông báo tại cụm lựa chọn, giới hạn ảnh phù hợp và dùng fallback khi lỗi tải.','products/show.blade.php, product-detail.js, app.css','product-390x844.jpg','product-gallery-390x844.jpg','UI-PDP-01'],
['UI-07','Giỏ, checkout và validation','Cao','/gio-hang, /dat-hang','390, 320','Điều chỉnh số lượng nhỏ và nút đặt hàng thiếu phản hồi khi gửi.','Tăng vùng bấm, cải thiện tổng đơn và lỗi tại ô. Khóa gửi lặp trên UI khi đang xử lý.','checkout/index.blade.php, form-validation.js, app.css','checkout-validation-320x568.jpg','checkout-validation-320x568.jpg','UI-CART-01, UI-CHECKOUT-01, UI-CHECKOUT-02'],
['UI-08','Modal hủy đơn và trạng thái','Cao','/don-hang/{id}, /admin/don-hang/{id}','1440, 390, 320','Trạng thái cần dấu hiệu hiện hành và modal hủy thiếu nút đóng riêng.','Dùng tiến trình có aria-current, thêm nút đóng và nhấn mạnh thao tác hủy. Đơn cuối luồng chỉ hiện hành động đã có phép.','orders/{show,cancel}.blade.php, admin/orders/show.blade.php','order-cancel-modal-320x568.jpg','order-cancel-modal-320x568.jpg','UI-ORDER-01'],
['UI-09','Điều hướng, thông báo và dashboard','Cao','/admin','1440, 1024, 390, 320','Thanh dọc dưới 900 px còn icon và chiếm ngang.','Dùng drawer có nhãn trên mobile, thống nhất nhóm KPI và đảm bảo hộp thông báo vừa màn hình.','admin/layouts/admin.blade.php, dashboard.blade.php, admin-notifications.js','admin-navigation-320x568.jpg','admin-navigation-320x568.jpg','UI-ADMIN-01'],
['UI-10','Hỗ trợ và chat','Cao','/ho-tro, /ho-tro/chat, /admin/ho-tro','1440, 390, 320','Widget cố định nổi lên trên nút khác. Hội thoại thiếu phân biệt rõ người gửi.','Tách rõ hai lựa chọn, đưa nút AI vào khu vực hỗ trợ và footer, mở bằng dialog. Có trạng thái gửi và lỗi.','components/chatbot.blade.php, support/*.blade.php, app.css','assistant-320x568.jpg','assistant-320x568.jpg','UI-CHAT-01, UI-CHAT-02, UI-CHAT-03']
];
const actionById=new Map(actionRows.map(r=>[r[0],r[10]]));
const mdRows=issues.map(([code,type,severity,route,vp,previous,correction,files,pre,post,cases])=>{
    const assessed=cases.split(', ').map(test=>actionById.get(test)??'Chưa chạy');
    const remaining=assessed.every(state=>state==='Đạt')?'Đạt trên phép kiểm liên quan.':'Xem trạng thái cụ thể trong CSV.';
    const role = ['UI-02','UI-09'].includes(code) ? 'Admin' : ['UI-06','UI-07','UI-08'].includes(code) ? 'Customer' : ['UI-03','UI-10'].includes(code) ? 'Guest / Customer / Admin' : 'Guest / Customer';
    return '### '+code+' · '+type+'\n\n'+route+' · '+role+' · '+vp+' px · Mức '+severity+'\n\n- Trước sửa. '+previous+'\n- Cách sửa. '+correction+'\n- File. `'+files+'`\n- Sau sửa. '+remaining+' Ca '+cases+'. [Ảnh trước](before/'+pre+') · [Ảnh sau](after/'+post+')\n';
});
const walk=async root=>{
    const files=[];
    for(const entry of await fs.readdir(root,{withFileTypes:true})){
        const target=path.join(root,entry.name);
        if(entry.isDirectory()) files.push(...await walk(target));
        else if(entry.name.endsWith('.blade.php')) files.push(target.replaceAll('\\','/'));
    }
    return files;
};
const views=await walk('resources/views');
const blade=views.map(view=>'- `'+view+'`').join('\n');
const inventory=[...new Map(after.map(row=>[row.id,row])).values()];
const routeTable=inventory.map(row=>'| '+row.id+' | `'+row.route+'` | '+row.role+' | '+groupNames[row.group]+' |').join('\n');
const compare=summary.map(row=>'| '+row.join(' | ')+' |').join('\n');
const countsByWidth=viewports.map(vp=>{
    const b=before.filter(x=>x.width+'×'+x.height===vp),a=after.filter(x=>x.width+'×'+x.height===vp);
    return '| '+[vp,b.length,count(b)['Không đạt'],a.length,count(a)['Đạt'],count(a)['Không đạt']].join(' | ')+' |';
}).join('\n');
const repeat=[...new Set(after.filter(x=>x.status!=='Đạt').flatMap(x=>x.issues))];
await write('01-Danh-sach-loi-giao-dien.md','# Rà soát giao diện SneakerShop\n\nĐã đọc '+views.length+' Blade views và '+routes.length+' route ngoài vendor. Kiểm tra thủ công hình ảnh kết hợp phép đo Playwright. Các vấn đề định lượng ở baseline nằm trong [nhật ký trước sửa](before.json).\n\n'+mdRows.join('\n')+'\n## Màn hình và trạng thái đã kiểm\n\n| Màn hình | Route | Vai trò | Nhóm |\n| --- | --- | --- | --- |\n'+routeTable+'\n\n## Kiểm kê view\n\n'+blade+'\n\nCSS tự viết trong `resources/css/app.css` chạy qua Tailwind CSS v4. Vite đóng gói JavaScript ứng dụng, Chart.js và Laravel Echo. Entry point cung cấp từ `vite.config.js` và manifest trong `public/build/`. Bộ lọc, giá SKU và tồn kho dùng controllers hiện có. Đơn, support, khuyến mãi, khách thân thiết, người dùng và nhật ký đều có route thật. [Route list](routes.json)\n');
const oldFail=['AcceptanceContractsTest::test_tc_ao_003_005_007_and_admin_acl','AcceptanceRegressionTest::test_tc_ao_006_restore_rolls_back_all_lines_and_cancel_is_idempotent','MySqlCompatibilityTest::test_sanctum_token_authenticates_an_api_request_on_mysql'];
await write('05-Ket-qua-regression.md','# Hồi quy SneakerShop\n\nLaravel chạy trên schema MySQL QA. '+total+' test, '+(total-failed-errors-skipped)+' đạt, '+failed+' không đạt, '+assertions+' assertion. Ba lỗi trùng mốc nâng cấp trước và liên quan đến kỳ vọng trạng thái cũ. [JUnit](phpunit-final.xml) · [Mốc nâng cấp](../upgrade/07-Bao-cao-regression.md)\n\n'+oldFail.map(x=>'- `'+x+'`').join('\n')+'\n\n| Phạm vi | Tổng | Đạt | Không đạt | Bị chặn | Chưa chạy |\n| --- | ---: | ---: | ---: | ---: | ---: |\n'+compare+'\n\n- Ưu tiên 1 ghi 144 lượt Chromium. Laravel theo nhóm 37/38 đạt. [Browser](priority-1.json) · [JUnit](phpunit-priority-1.xml)\n- Ưu tiên 2 ghi 83/84 lượt Chromium đạt. Ca tràn lưới thương hiệu 320 px đã đạt khi thử lại. Laravel theo nhóm 33/33 đạt. [Browser](priority-2.json) · [Thử lại](priority-2-retest-home.json) · [JUnit](phpunit-priority-2.xml)\n- Ưu tiên 3 phát hiện một lỗi Blade ở form sửa SKU, cùng sai lệch phiên khi chạy song song hai bộ Chromium với cùng tài khoản. Sửa Blade và chạy lại Chromium tuần tự. [Lượt phát hiện](priority-3.json) · [Kiểm tra cuối](after.json)\n- Cổng 8000 trả đúng asset Vite mới. [Build](vite-final.log) · [Đối chiếu manifest](build-8000.json)\n\nNhóm sau sửa gồm đăng nhập, lọc và tìm kiếm, chọn SKU, wishlist, giỏ, checkout, trạng thái đơn, quản trị và hỗ trợ. Kịch bản chống gửi lặp checkout giữ POST trong Playwright với phản hồi 204 mô phỏng. Hành vi đặt hàng backend được kiểm trong Laravel. Tin nhắn admin và phản hồi FAQ chạy bằng server QA thật. Điểm số toàn bộ 383 ca của đợt trước được giữ trong bản sao workbook. Phiên này kiểm hồi quy các nhóm liên quan UI. Gemini có khóa thật, Reverb dịch vụ ngoài và Mailpit không chạy lại trong đợt UI.\n');
await write('06-Bao-cao-truoc-sau.md','# Ảnh trước và sau\n\nMỗi dòng CSV chỉ đến ảnh của đúng route, vai trò và viewport. Ảnh trạng thái lưu phần đang thao tác, trang bình thường lưu toàn trang. Các vai trò dùng phiên trình duyệt độc lập.\n\n| Viewport | Ảnh trước | Vấn đề trước | Ảnh sau | Đạt sau | Không đạt sau |\n| --- | ---: | ---: | ---: | ---: | ---: |\n'+countsByWidth+'\n\n- [So sánh trang chủ 1440 px trước](before/home-1440x900.jpg) và [sau](after/home-1440x900.jpg).\n- [So sánh bộ lọc 320 px trước](before/catalog-filters-320x568.jpg) và [sau](after/catalog-filters-320x568.jpg).\n- [So sánh SKU 390 px trước](before/admin-product-edit-390x844.jpg) và [sau](after/admin-product-edit-390x844.jpg).\n- [So sánh trợ lý 320 px trước](before/assistant-320x568.jpg) và [sau](after/assistant-320x568.jpg).\n\nBaseline dùng QA cổng 8191. Router QA cũ trả HTML cho đường dẫn ảnh trong junction, làm xuất hiện ảnh dự phòng ở một số ảnh trước. QA cổng 8195 trả đúng nội dung ảnh và có xác nhận ảnh mẫu trên cổng 8000. Sau baseline bổ sung ba trạng thái có dữ liệu QA là dropdown tài khoản, gallery của sản phẩm hiện có và chỉnh một cấp thân thiết QA. Gallery QA dùng tệp ảnh đã có của cùng sản phẩm để kiểm nút chọn thumbnail.\n\nAdmin vẫn dùng bộ lọc trạng thái sẵn có ở danh sách đơn hàng. Không thiết lập ô tìm kiếm riêng vì route hiện tại chỉ xử lý trạng thái. Một số ảnh sản phẩm dùng hình dự phòng do dữ liệu nguồn thiếu file. Axe chưa có trong môi trường, kiểm tra hỗ trợ bàn phím và nhãn thực hiện bằng Chromium.\n'+(repeat.length?'\n## Điểm còn mở\n\n'+repeat.map(x=>'- '+x).join('\n')+'\n':''));
await write('TIEN-DO.md','# Tiến độ UI SneakerShop\n\nĐã rà soát ba nhóm ưu tiên, chụp '+before.length+' ảnh trước và '+after.length+' ảnh sau. Chạy '+actions.length+' ca thao tác. Kết quả cuối '+count(all)['Đạt']+' đạt và '+count(all)['Không đạt']+' không đạt. Laravel '+(total-failed-errors-skipped)+'/'+total+' đạt. [Báo cáo](05-Ket-qua-regression.md) · [CSV](04-Ket-qua-test-UI.csv)\n\n- File thay đổi và phạm vi trong [danh sách](03-Danh-sach-file-da-sua.md).\n- Migration 0. Kiểm thử ghi dữ liệu dùng MySQL QA cổng 3307.\n- Ba lỗi kỳ vọng trạng thái đơn cũ giữ nguyên trong bộ PHPUnit.\n- Khi tiếp tục, xem các mục còn mở trong [đối chiếu ảnh](06-Bao-cao-truoc-sau.md).\n');
await write('report-data.json',JSON.stringify({headers,rows:all,summary,stages:groupNames,expected:all.length},null,2));
console.log(JSON.stringify({before:before.length,after:after.length,actions:actions.length,summary}));
