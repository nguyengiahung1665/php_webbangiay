
import fs from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const runtime = path.dirname(fileURLToPath(import.meta.url));
const output = path.dirname(runtime);
const evidence = path.join(output, 'evidence');
const states = ['Đạt', 'Không đạt', 'Bị chặn', 'Chưa chạy', 'Không áp dụng'];
const tabNames = [
    'Tổng quan', 'Guest', 'Authentication', 'Products', 'Image Search', 'Wishlist', 'Cart', 'Checkout', 'COD',
    'Bank Transfer', 'Orders', 'Delivery', 'Cancellation', 'Reorder', 'Reviews', 'Profile', 'VIP Loyalty',
    'AI Chatbot', 'Human Chat', 'Admin Dashboard', 'Admin Products', 'Admin Orders', 'Admin Users', 'Promotions',
    'Audit Log', 'UI Desktop', 'UI Tablet', 'UI Mobile', 'Authorization', 'Bug List',
];
const categories = ['Guest', 'Authentication', 'Products', 'Image Search', 'Wishlist', 'Cart', 'Checkout',
    'Payment', 'Orders', 'Customer', 'Chat', 'AI', 'Admin', 'Security', 'UI/UX', 'Smoke'];
const viewports = [
    ['UI Desktop', '1440×900'], ['UI Desktop', '1280×800'], ['UI Tablet', '1024×768'],
    ['UI Tablet', '768×1024'], ['UI Mobile', '390×844'], ['UI Mobile', '320×568'],
];

const moduleNames = {
    TAX: 'Categories & Brands', PDP: 'Product detail', CAT: 'Product catalog', SRCH: 'Keyword search',
    VIS: 'Visitor tracking', PM: 'Promotion management', CPN: 'Coupon', NET: 'Console & Network',
};
const smokeRoutes = [
    '/', '/san-pham', '/dang-nhap', '/dang-nhap, /admin', '/san-pham/{slug}, /gio-hang',
];
const smokeRoles = ['Guest', 'Guest', 'Customer A', 'Admin', 'Customer A'];
const smokeFixtures = [
    'Chrome 1440×900 và catalog QA', 'Catalog QA đủ filter và phân trang', 'Thông tin fixture Customer A',
    'Thông tin fixture Admin QA', 'Customer A và SKU QA còn hàng',
];

const records = [];
let group;
for (const line of (await fs.readFile(path.join(runtime, 'matrix-spec.txt'), 'utf8')).trim().split(/\r?\n/)) {
    if (!line.trim()) continue;
    const fields = line.split('|');
    if (fields.length === 6) {
        const [prefix, tab, category, role, route, testData] = fields;
        if (!tabNames.includes(tab)) throw new Error('Workbook tab missing for '+tab);
        group = { prefix, tab, category, role, route, testData, number: 0 };
        continue;
    }
    if (fields.length < 3 || fields.length > 4 || !group) throw new Error('Invalid row: '+line);
    const [description, steps, expected, exception] = fields;
    const { prefix, tab, category, number } = group;
    group.number += 1;
    const smoke = prefix === 'SMK';
    const optional = exception === 'NA_DISTRICT';
    records.push({
        id: prefix+'-'+String(group.number).padStart(3, '0'),
        module: smoke ? 'Smoke' : (moduleNames[prefix] ?? tab),
        role: smoke ? smokeRoles[number] : group.role,
        route: smoke ? smokeRoutes[number] : group.route,
        description, steps, expected,
        testData: smoke ? smokeFixtures[number] : group.testData,
        preconditions: (smoke ? number < 2 : group.role === 'Guest')
            ? 'Origin QA xác minh; mở phiên Guest mới.'
            : 'Origin QA xác minh; phiên và fixture cô lập theo vai trò.',
        actual: smoke
            ? 'Runner TestSprite chưa khởi chạy. CLI và lệnh runner MCP bị EPERM.'
            : optional
                ? 'Form và xử lý địa chỉ hiện hành chỉ có tỉnh/thành, phường/xã và địa chỉ chi tiết.'
                : 'Chưa thực thi trên TestSprite.',
        status: smoke ? 'Bị chặn' : optional ? 'Không áp dụng' : 'Chưa chạy',
        tool: optional ? 'Kiểm kê source' : 'TestSprite',
        run: '',
        evidence: smoke ? 'evidence/testsprite-mcp-execution.txt' : optional
            ? 'resources/views/checkout/index.blade.php; app/Http/Controllers/CheckoutController.php' : '',
        notes: smoke ? 'ENV-001. Smoke đầu tiên chưa có bằng chứng trình duyệt.' : '',
        tab, category, viewport: '',
    });
}

const screens = (await fs.readFile(path.join(runtime, 'viewport-spec.txt'), 'utf8')).trim().split(/\r?\n/)
    .map(line => line.split('|'));
for (const [tab, viewport] of viewports) {
    const pixels = viewport.replace('×', '-');
    screens.forEach(([role, route, description, components], index) => {
        const accessibility = index === screens.length - 1;
        records.push({
            id: 'UI-'+pixels+'-'+String(index + 1).padStart(2, '0'),
            module: 'Responsive và UI/UX',
            description, role, route, tab, category: 'UI/UX', viewport,
            preconditions: 'Origin QA đã xác minh; mở đúng phiên và trạng thái fixture.',
            steps: 'Đặt viewport '+viewport+'. Mở màn hình, cuộn và thao tác với '+components
                + (accessibility ? '. Ghi nhận focus và label theo thao tác.' : '. Chụp ảnh khi gặp lỗi.'),
            testData: 'Viewport '+viewport+'; '+(role === 'Guest' ? 'phiên mới.' : 'fixture QA theo màn hình.'),
            expected: accessibility
                ? 'Thao tác bàn phím và ESC phù hợp, focus rõ, label/alt/heading đúng, chữ đủ rõ. Kiểm tra reduced motion khi runner hỗ trợ.'
                : 'Không tràn ngang toàn trang, chồng chữ, cắt nút, che action hoặc ảnh méo. Control nhìn rõ và bấm được; table/drawer/modal co giãn phù hợp.',
            actual: 'Chưa có lượt chạy TestSprite tại viewport này.',
            status: 'Chưa chạy', tool: 'TestSprite', run: '', evidence: '', notes: '',
        });
    });
}

const defects = [{
    id:'ENV-001', type:'Môi trường kiểm thử', module:'TestSprite', role:'QA', route:'Origin QA http://127.0.0.1:8206',
    viewport:'Mọi kích thước', severity:'High',
    steps:'Chạy testsprite.cmd auth status. Thử MCP account, cấu hình origin QA riêng và mở AUDIT_TS_SMOKE bằng lệnh Terminal do MCP trả.',
    expected:'CLI đọc được hồ sơ hoặc runner MCP khởi chạy để tạo tunnel và trả Run ID.',
    actual:'CLI EPERM khi open credentials. MCP xác thực được nhưng bootstrap timeout; Node EPERM khi lstat npm-cache\\_npx trước khi khởi chạy runner.',
    capture:'', run:'', suspect:'Quyền mở hồ sơ CLI và thư mục cache của runner trong phiên.',
    evidence:'evidence/testsprite-auth.txt; evidence/testsprite-mcp-execution.txt',
}];

const counts = Object.fromEntries(states.map(status => [status, records.filter(row => row.status === status).length]));
const categoryCounts = Object.fromEntries(categories.map(category => [
    category, Object.fromEntries(states.map(status => [
        status, records.filter(row => row.category === category && row.status === status).length,
    ])),
]));
const coverageByTab = Object.fromEntries(tabNames.slice(1, -1).map(tab => [
    tab, records.filter(row => row.tab === tab).length,
]));
if (new Set(records.map(row => row.id)).size !== records.length
    || Object.values(counts).reduce((sum, value) => sum + value, 0) !== records.length
    || Object.values(coverageByTab).some(count => count === 0)) {
    throw new Error('Coverage inventory failed validation');
}
const json = async (name) => {
    const bytes = await fs.readFile(path.join(evidence, name));
    const encoding = bytes[0] === 255 && bytes[1] === 254 ? 'utf16le' : 'utf8';
    return JSON.parse(bytes.toString(encoding).replace(/^\uFEFF/, ''));
};
const backend1 = await json('phpunit.log');
const backend2 = await json('phpunit-retest.log');
const build = await json('build-assets.json');
const buildExit = Number((await fs.readFile(path.join(evidence, 'vite-build-exit.txt'), 'utf8')).trim());
if (backend2.tests !== backend2.passed || buildExit !== 0 || !build.entries.every(item => item.http === 200 && item.sameBytes)) {
    throw new Error('Unexpected regression or build result');
}

const csv = (columns, objects) => '\uFEFF'+[
    columns.map(([label]) => label),
    ...objects.map(row => columns.map(([, key]) => row[key] ?? '')),
].map(line => line.map(value => '"'+String(value).replaceAll('"','""')+'"').join(',')).join('\r\n')+'\r\n';
const caseCsv = [['ID','id'],['Module','module'],['Role','role'],['Description','description'],['Expected','expected'],
    ['Actual','actual'],['Status','status'],['Run ID','run'],['Evidence','evidence'],['Route','route'],['Viewport','viewport'],
    ['Preconditions','preconditions'],['Steps','steps'],['Test data','testData'],['Tool','tool'],['Notes','notes'],['Sheet','tab']];
const defectCsv = [['BUG ID','id'],['Loại','type'],['Module','module'],['Role','role'],['Route','route'],['Viewport','viewport'],
    ['Severity','severity'],['Bước tái hiện','steps'],['Expected','expected'],['Actual','actual'],
    ['Screenshot/video','capture'],['TestSprite Run ID','run'],['File/vị trí nghi ngờ','suspect'],['Evidence','evidence']];
await fs.writeFile(path.join(output, '02-Ket-qua-TestSprite.csv'), csv(caseCsv, records), 'utf8');
await fs.writeFile(path.join(output, '03-Danh-sach-bug.csv'), csv(defectCsv, defects), 'utf8');

const md = (name, doc) => fs.writeFile(path.join(output, name), doc.trim()+'\n', 'utf8');
const countTable = '| Trạng thái | Số ca |\n| --- | ---: |\n'
    + states.map(status => '| '+status+' | '+counts[status]+' |').join('\n')
    + '\n| **Tổng** | **'+records.length+'** |';
const moduleTable = '| Phạm vi | Đạt | Không đạt | Bị chặn | Chưa chạy | Không áp dụng |\n| --- | ---: | ---: | ---: | ---: | ---: |\n'
    + categories.map(name => '| '+name+' | '+states.map(status => categoryCounts[name][status]).join(' | ')+' |').join('\n');

await md('01-Tien-kiem.md', `
# Tiền kiểm nghiệm thu SneakerShop

Ngày 30/11/2026, giờ Việt Nam.

| Hạng mục | Quan sát mới |
| --- | --- |
| Workspace | Có artisan, routes, source và các báo cáo QA được nêu. Thiếu .git nên không xác minh được branch, commit hay diff. |
| Laravel và PHP | Laravel 13.20.0, PHP 8.3.30. |
| Website dự kiến | Cổng 8000 đang nghe và GET /up trả 200. Không xác minh được schema của tiến trình sẵn có, nên cổng này chỉ dùng để thăm dò /up. |
| Origin QA | http://127.0.0.1:8206. Laravel trả thành công /up, /, /san-pham và /dang-nhap. Mỗi request nghiệp vụ qua router QA kiểm tra kết nối trước khi vào ứng dụng. |
| MySQL QA E2E | MySQL 8.4.3 tại 127.0.0.1:3307. Query trực tiếp và kết nối Laravel cùng xác nhận sneakershop_upgrade_http tại qa/mysql-data, với 37 bảng. |
| QA backend | sneakershop_upgrade_phpunit trên instance MySQL scratch cổng 3307 trong lượt chạy lại. Instance QA HTTP đã được phục hồi sau hồi quy. |
| Cách ly | Biến môi trường theo tiến trình, bản sao 72 tệp storage public, mailer array, queue sync, Gemini và broadcasting tắt. Không dùng thông tin thanh toán thật. |
| Tài khoản | Đã xác minh bản ghi buyer, cash, member là Customer QA đang mở khóa. staff và staff2 là Admin QA đang mở khóa. Dùng buyer cho khách A, cash cho khách B và member cho khách VIP. Các địa chỉ có miền .test. Chưa kiểm đăng nhập bằng TestSprite. |
| CLI TestSprite | 0.18.0. auth status và project list trả EPERM ở C:\\Users\\ADMIN\\.testsprite\\credentials. PowerShell mở chỉ đọc cũng bị UnauthorizedAccessException (0x80070005). |
| MCP TestSprite | Xác thực thành công, gói Free báo 150 credits tại tiền kiểm. Workspace MCP cũ có cấu hình lịch sử ở cổng 8000, còn danh sách Project ID/environment lưu trên CLI chưa đọc được. |
| Cấu hình MCP QA mới | Đã tạo cấu hình khởi đầu riêng cho 8206. Trang khởi tạo trả 200 nhưng bootstrap hết hạn 300 giây. Lệnh runner dừng trước khởi tạo do EPERM lstat npm-cache\\_npx. |
| Tunnel | Chưa mở được tunnel và chưa có chứng cứ runner truy cập được origin. |
| Build và asset | npm run build thành công, Vite 8.1.5. Manifest chứa 9 file hợp lệ. HTML tham chiếu CSS/JS trong manifest và byte HTTP trùng tệp build. Ảnh mẫu trả 200. Có cảnh báo tùy chọn fontaine. |
| Console và network trình duyệt | Chưa có phiên TestSprite để xác minh. |

- Quyền đọc thất bại ở cả Node và PowerShell **trong cùng phiên bị giới hạn**. Chưa có đối chứng PowerShell thông thường để quy lỗi chắc chắn cho sandbox Codex hay ACL Windows.
- [Kết nối Laravel QA](evidence/laravel-db-http.txt) · [HTTP tiền kiểm](evidence/http-preflight.json) · [Tài khoản QA](evidence/qa-accounts.txt) · [Kết quả build và asset](evidence/build-assets.json)
- [CLI auth](evidence/testsprite-auth.txt) · [Đọc hồ sơ trong PowerShell](evidence/testsprite-profile-read.txt) · [MCP runner](evidence/testsprite-mcp-execution.txt)
`);

await md('04-Bang-chung-TestSprite.md', `
# Bằng chứng TestSprite

| Mục | Lượt hiện tại |
| --- | --- |
| Tổng Run thực thi | 0 |
| Run ID, Result ID và dashboard | Chưa được cấp |
| Screenshot và video | Không có từ TestSprite |
| Console và network trace của runner | Không có từ TestSprite |
| Ca khởi động | MCP nhận cấu hình QA 8206 và trả lệnh cho AUDIT_TS_SMOKE. Node bị EPERM trước khi tải runner. |
| Đặc tả dùng lại | Một test plan read-only từ project cũ để thử khởi chạy mới. Bằng chứng cũ không được tính. |

1. CLI báo EPERM khi đọc hồ sơ cho auth status và project list. [Auth](evidence/testsprite-auth.txt) · [Project list](evidence/testsprite-project-list.txt)
2. MCP đọc được thông tin xác thực. Bootstrap QA 8206 hết hạn 300 giây sau khi dựng trang cấu hình. [Quan sát MCP](evidence/testsprite-mcp-preflight.txt)
3. Runner được gọi với generateCodeAndExecute và thoát mã 1 do EPERM (lstat npm-cache\\_npx). [Log lệnh runner](evidence/testsprite-mcp-execution.txt)

[HTTP server QA](evidence/http-preflight.json) và [asset sau build](evidence/build-assets.json) là bằng chứng tiền kiểm.
`);

const uiRows = viewports.map(([tab, viewport]) => '| '+viewport+' | '+tab+' | '+screens.length+' | Chưa chạy |').join('\n');
await md('05-Bao-cao-giao-dien.md', `
# Giao diện và responsive

| Viewport | Sheet | Màn hình hoặc nhóm kiểm tra | Trạng thái |
| --- | --- | ---: | --- |
${uiRows}

Ma trận có ${screens.length} màn hình, trạng thái màn hình hoặc nhóm kiểm tra tại mỗi viewport. Bao gồm storefront, checkout, chat, các trang quản trị và hồ sơ thường/VIP. Mỗi hàng ghi các thành phần cần thao tác và tiêu chí về tràn ngang, chữ chồng, nút cắt, điều hướng, ảnh, modal, table, drawer và vùng bấm.

Không có ảnh lỗi giao diện hoặc kết quả accessibility trong lượt này. Console JavaScript, network asset và giảm chuyển động vẫn chờ runner trình duyệt. Chưa thực hiện audit WCAG.

[Ma trận responsive và kết quả](02-Ket-qua-TestSprite.csv)
`);

await md('06-Bao-cao-bao-mat-phan-quyen.md', `
# Bảo mật và phân quyền

- Các ca UI/E2E theo vai trò Guest, Customer A, Customer B và Admin chưa thực thi. Ma trận theo dõi truy cập trực tiếp, cách ly đơn hàng/hồ sơ/chat/wishlist/giỏ, quyền xác minh payment và chuyển trạng thái quản trị.
- Các ca kiểm CSRF, validation upload, hiển thị an toàn của dữ liệu nhập và giới hạn tiết lộ của trợ lý chưa có bằng chứng TestSprite.
- Hồi quy Laravel bao phủ các tình huống kiểm quyền có sẵn như sở hữu đơn, chat chỉ người sở hữu/Admin, khóa tài khoản, nhật ký và cấu hình payment. [JUnit hiện tại](evidence/phpunit-retest-junit.xml)
- Chưa có đánh giá XSS hoặc kiểm thử bảo mật trình duyệt của TestSprite trong lượt này.
`);

await md('07-Bao-cao-regression.md', `
# Hồi quy Laravel và build

| Lượt | Tests | Qua | Failure | Error | Assertions |
| --- | ---: | ---: | ---: | ---: | ---: |
| Ban đầu | ${backend1.tests} | ${backend1.passed} | ${backend1.failed} | ${backend1.errors} | ${backend1.assertions} |
| Chạy lại trên MySQL scratch | ${backend2.tests} | ${backend2.passed} | 0 | 0 | ${backend2.assertions} |

Lượt đầu có 5 thất bại và 3 lỗi. Các lỗi đọc ảnh đến từ storage cách ly thiếu ảnh mẫu. Một ca kiểm callback mail thực hiện commit, để lại hai sản phẩm fixture trước nhóm lọc catalog và làm bẩn kết quả. Lượt chạy lại dùng datadir mới, sao chép ảnh QA và đảo thứ tự để ca chủ động commit chạy sau các ca lệ thuộc catalog trống. Đủ 116 ca qua. Cả hai log được lưu.

- Dùng php artisan migrate trên schema scratch mới và kiểm migrate:status. PHPUnit sử dụng bootstrap khả dụng trên schema QA, giữ transaction của test và chặn các lệnh migration phá hủy ngoài phạm vi.
- Suite hiện có bao phủ hoàn tồn một lần, rollback, duplicate review, kiểm tra thanh toán và chống lặp, loyalty, coupon và authorization. Stock/payment race hai kết nối độc lập chưa được chạy lại trong lượt này.
- npm run build thoát mã 0. Manifest có 9 đầu ra tồn tại. QA trả CSS/JS theo đúng manifest và hash HTTP trùng file trên đĩa. Không có public/hot. Cảnh báo fontaine tùy chọn không làm build thất bại.

[Lượt đầu](evidence/phpunit.log) · [Lượt chạy lại](evidence/phpunit-retest.log) · [JUnit](evidence/phpunit-retest-junit.xml) · [Build Vite](evidence/vite-build.log) · [Asset HTTP](evidence/build-assets.json)
`);

await md('08-Danh-sach-chuc-nang-da-test.md', `
# Chức năng đã thực thi

## TestSprite

Số ca thực thi trong runner là 0. SMK-001 đến SMK-005 bị chặn ở bước khởi chạy do ENV-001.

## Hồi quy backend

116 ca Laravel được chạy lại thành công trên MySQL QA scratch. Có các ca đăng nhập, danh mục, catalog filter, ảnh, hồ sơ thành viên, giá, đơn, thanh toán, hỗ trợ, quản trị, phân quyền và audit. Chi tiết từng method test và assertion nằm trong JUnit. [JUnit Laravel](evidence/phpunit-retest-junit.xml)

## Tiền kiểm

Đã xác minh health, kết nối QA, tài khoản QA, HTML của các route chính, một ảnh công khai và tài nguyên Vite sau build. [Tiền kiểm](01-Tien-kiem.md)
`);

await md('09-Danh-sach-chuc-nang-chua-test.md', `
# Chức năng chưa có kết quả TestSprite

${moduleTable}

Bắt đầu lại từ **SMK-001**, sau đó đến **SMK-005** theo thứ tự. Tiếp tục các nhóm còn lại khi có Run ID, kết quả và bằng chứng của nhóm smoke. Dữ liệu chuẩn nằm trong CSV và từng sheet Excel.

CHK-009 được ghi Không áp dụng vì checkout hiện dùng tỉnh/thành và phường/xã, không có trường quận/huyện riêng. Toàn bộ tính năng chính còn lại có điểm vào trong workspace và đang chờ E2E.

Các ca race thật trên MySQL hai phiên, realtime Reverb và Gemini khả dụng cần môi trường tương ứng. Phiên QA hiện cấu hình chạy fallback cho Reverb/Gemini. Không sử dụng thông tin thanh toán hoặc chuyển khoản thật.

[Ma trận testcase](02-Ket-qua-TestSprite.csv)
`);

await md('10-Bao-cao-nghiem-thu.md', `
# Báo cáo nghiệm thu SneakerShop

**CHƯA ĐỦ ĐIỀU KIỆN NGHIỆM THU**

TestSprite chưa khởi chạy được nhóm smoke và không cấp Run ID. ENV-001 chặn tiêu chí nghiệm thu trình duyệt. Toàn bộ hồi quy Laravel và build đã chạy lại trên phạm vi nêu dưới đây.

## Môi trường

Laravel 13.20.0, PHP 8.3.30, MySQL QA 8.4.3 trên 3307. Origin dùng cho QA là http://127.0.0.1:8206 với schema sneakershop_upgrade_http. Cổng 8000 chỉ xác minh /up. TestSprite CLI 0.18.0, MCP xác thực được và tunnel chưa thiết lập. [Tiền kiểm](01-Tien-kiem.md)

## Testcase

${countTable}

## Theo nhóm

${moduleTable}

## Lỗi

| Phạm vi | Critical | High | Medium | Low |
| --- | ---: | ---: | ---: | ---: |
| Lỗi ứng dụng xác nhận trong lượt này | 0 | 0 | 0 | 0 |
| Sự cố môi trường kiểm thử | 0 | 1 | 0 | 0 |

ENV-001 ghi riêng lỗi quyền CLI và runner MCP ảnh hưởng cùng một cổng nghiệm thu. [Danh sách lỗi](03-Danh-sach-bug.csv) · [Bằng chứng TestSprite](04-Bang-chung-TestSprite.md)

## Backend và build

116/116 ca, 1.371 assertions ở lần chạy lại trên MySQL scratch. Vite build thành công và CSS/JS đang phục vụ khớp bản build hiện tại. Các ca đồng thời hai kết nối chưa có chứng cứ mới. [Hồi quy và build](07-Bao-cao-regression.md)

## Điểm tiếp tục

Đối chứng testsprite.cmd auth status và testsprite.cmd project list trong PowerShell Windows thông thường. Nếu CLI truy cập được project, xác nhận environment loopback trỏ đúng cổng QA 8206 trước khi chạy smoke. Nếu vẫn dùng MCP, trước tiên cần runner và cấu hình có thể truy cập từ phiên chạy. [Tiến độ tiếp tục](TIEN-DO.md)
`);

const summary = { date: '30/11/2026', states, counts, total:records.length, categoryCounts, coverageByTab,
    viewports, screens: screens.length, build: 'Vite 8.1.5', backend: { tests:backend2.tests, assertions:backend2.assertions } };
await fs.writeFile(path.join(runtime,'report-data.json'), JSON.stringify({summary, tabNames, records, defects, defectCsv}, null, 2));
console.log(JSON.stringify(summary));
