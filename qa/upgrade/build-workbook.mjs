import fs from 'node:fs/promises';
import os from 'node:os';
import path from 'node:path';
import {pathToFileURL} from 'node:url';
import {createRequire} from 'node:module';
import assert from 'node:assert/strict';

const dependencyRoot = process.env.CODEX_ARTIFACT_DEPENDENCIES ||
    path.join(os.homedir(), '.cache/codex-runtimes/codex-primary-runtime/dependencies/node');
const require = createRequire(path.join(dependencyRoot, 'report.cjs'));
const {Workbook, SpreadsheetFile} = await import(pathToFileURL(require.resolve('@oai/artifact-tool')));
const root = path.resolve('qa/upgrade');
const evidence = path.join(root,'evidence');
const data = JSON.parse(await fs.readFile(path.join(evidence,'report-data.json'),'utf8'));
const workbook = Workbook.create();
const summary = workbook.worksheets.add('Tổng hợp');
const bugs = workbook.worksheets.add('Danh sách lỗi');
const coverage = workbook.worksheets.add('Độ bao phủ');
const environment = workbook.worksheets.add('Môi trường');
const proof = workbook.worksheets.add('Bằng chứng');
const implemented = workbook.worksheets.add('Chức năng mới');
const migration = workbook.worksheets.add('Migration và tương thích');
const suites = Object.fromEntries(Object.keys(data.grouped).map(name=>[name,workbook.worksheets.add(name)]));
const palette = {'Đạt':['#DDF3E7','#145534'], 'Không đạt':['#FCE3E7','#9F2443'],
    'Bị chặn':['#FFF1D3','#825106'], 'Chưa chạy':['#E7EBF1','#3F4C60']};
const statuses = Object.keys(palette);
const caseWidths = [108,143,155,245,145,142,75,265,265,345,380,230,115,460,320,130];

function fillSheet(sheet,title,subtitle,headers,rows,widths,statusColumn=null,useTall=false) {
    const cols = headers.length;
    const band = sheet.getRangeByIndexes(0,0,1,cols);
    band.merge();
    band.values = [[title]];
    band.format.fill = '#1A2336';
    band.format.font = {name:'Calibri',bold:true,color:'#FFFFFF',size:17};
    band.format.rowHeight = 38;
    band.format.verticalAlignment = 'center';
    const sub = sheet.getRangeByIndexes(1,0,1,cols);
    sub.merge();
    sub.values = [[subtitle]];
    sub.format.fill = '#F1F3F7';
    sub.format.font = {name:'Calibri',italic:true,color:'#46566F',size:11};
    sub.format.rowHeight = 28;
    sub.format.verticalAlignment = 'center';
    const header = sheet.getRangeByIndexes(3,0,1,cols);
    header.values = [headers];
    header.format.fill = '#344967';
    header.format.font = {name:'Calibri',bold:true,color:'#FFFFFF',size:11};
    header.format.wrapText = true;
    header.format.verticalAlignment = 'center';
    header.format.rowHeight = 28;
    if (rows.length) {
        const body = sheet.getRangeByIndexes(4,0,rows.length,cols);
        body.values = rows.map(row=>row.map(value=>typeof value==='string' && value.startsWith('=') ? "'"+value : value));
        body.format.font = {name:'Calibri',size:11,color:'#20293B'};
        body.format.verticalAlignment = 'top';
        body.format.wrapText = true;
        for (const [i,row] of rows.entries()) {
            const r = sheet.getRangeByIndexes(i+4,0,1,cols);
            r.format.fill = i%2===0 ? '#FFFFFF' : '#F7F9FC';
            r.format.rowHeight = useTall ? Math.min(155,Math.max(48,(String(row[9]||'').split('\n').length+1)*15)) : 36;
            if (statusColumn !== null && palette[row[statusColumn]]) {
                const cell = sheet.getCell(i+4,statusColumn);
                cell.format.fill = palette[row[statusColumn]][0];
                cell.format.font = {name:'Calibri',bold:true,color:palette[row[statusColumn]][1],size:11};
            }
        }
    }
    widths.forEach((width,i)=>sheet.getCell(3,i).format.columnWidthPx = width);
    sheet.showGridLines = false;
    sheet.freezePanes.freezeRows(4);
}

const all = Object.values(data.grouped).flat();
const kinds = ['FA','UP'];
const summaryRows = kinds.map((prefix,i)=> {
    const counts = statuses.map(state=>data.counts[prefix][state]??0);
    return [i===0 ? '383 testcase gốc' : 'Testcase bổ sung', counts.reduce((sum,n)=>sum+n,0), ...counts];
});
summaryRows.push(['Tổng cộng',...Array(5).fill(null)]);
fillSheet(summary,'SneakerShop / Nghiệm thu nâng cấp','Kết quả tổng hợp đồng bộ với CSV và nhật ký. Mốc hồi quy gốc được giữ trong cột cuối.',
    ['Phạm vi','Tổng',...statuses],summaryRows,[220,98,104,110,110,110]);
for (const [name,rows] of Object.entries(data.grouped)) {
    fillSheet(suites[name],name,'Giữ mã và kết quả mong đợi gốc. Cột Trạng thái ghi lần kiểm thử nâng cấp.',
        data.headers,rows,caseWidths,12,true);
}
summary.getRange('B7:F7').formulas = [['B','C','D','E','F'].map(letter=>'=SUM('+letter+'5:'+letter+'6)')];
summary.getRange('A7:F7').format.fill = '#DBE6F4';
summary.getRange('A7:F7').format.font = {name:'Calibri',bold:true,color:'#132849',size:11};
summary.getRange('A9:F9').merge();
summary.getRange('A9').values = [['Chỉ các kết quả có log thực thi được ghi Đạt. Chi tiết các ca gốc nằm trên từng sheet chức năng.']];

const bugRows = all.filter(row=>row[12]==='Không đạt'||row[12]==='Bị chặn');
fillSheet(bugs,'Lỗi và điểm chặn','Danh sách đối chiếu từ kết quả của lần nâng cấp.',data.headers,bugRows,caseWidths,12,true);
fillSheet(coverage,'Độ bao phủ','Tổng hợp theo chức năng tại thời điểm chạy báo cáo.',
    ['Chức năng','Tổng',...statuses],data.coverage,[250,90,105,105,105,105]);
fillSheet(environment,'Môi trường kiểm thử','Dữ liệu thử nghiệm độc lập với database chính.',
    ['Thành phần','Cấu hình ghi nhận'],data.environment,[270,600]);
fillSheet(proof,'Bằng chứng thực thi','Đường dẫn tính từ qa/upgrade. Một ca có thể có nhiều lượt chạy.',
    ['Mã','Viewport / vai trò','Trạng thái','Bằng chứng','Quan sát'],data.evidence,[105,170,110,365,560],2);
fillSheet(implemented,'Chức năng mới','Danh sách mã bổ sung theo từng nghiệm vụ.',
    data.headers,all.filter(row=>row[0].startsWith('UP-')),caseWidths,12,true);
fillSheet(migration,'Migration và tương thích dữ liệu','Chạy kiểm chứng trên MySQL QA cổng 3307. Kế hoạch triển khai ở 02-Thay-doi-database.md.',
    ['Migration','Số bảng','Tương thích'],data.migration,[510,100,520]);
workbook.recalculate();
const final = summary.getRange('B7:F7').values[0];
const expected=[all.length,...statuses.map(state=>data.counts['Tổng cộng'][state]??0)];
assert.deepEqual(final,expected);
const output = await SpreadsheetFile.exportXlsx(workbook);
await output.save(path.join(root,'TESTCASE_SNEAKERSHOP_UPGRADE.xlsx'));
try { await fs.rename(path.join(root,'TESTCASE_SNEAKERSHOP_UPGRADE.xlsx.inspect.ndjson'),path.join(evidence,'workbook-inspect.ndjson')); }
catch (error) { if (error.code !== 'ENOENT') throw error; }
console.log(JSON.stringify({worksheets:workbook.worksheets.items.length,total:final}));
if (!process.argv.includes('--skip-previews')) {
    const previewDir = await fs.mkdtemp(path.join(os.tmpdir(),'sneaker-upgrade-workbook-'));
    let i = 0;
    for (const sheet of [summary,bugs,coverage,environment,proof,implemented,migration,...Object.values(suites)]) {
        const range = [summary,coverage,environment,migration].includes(sheet) ? 'A1:F9' : 'A1:G6';
        const blob = await workbook.render({sheetName:sheet.name,range,scale:.64,format:'png'});
        await fs.writeFile(path.join(previewDir,String(++i).padStart(3,'0')+'.png'),new Uint8Array(await blob.arrayBuffer()));
    }
    console.log('Preview directory: '+previewDir);
}
