import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import os from 'node:os';
import path from 'node:path';
import {pathToFileURL} from 'node:url';
import {createRequire} from 'node:module';

const dir='qa/ui-redesign';
const dependencies=process.env.CODEX_ARTIFACT_DEPENDENCIES ||
    path.join(os.homedir(),'.cache/codex-runtimes/codex-primary-runtime/dependencies/node');
const resolve=createRequire(path.join(dependencies,'report.cjs')).resolve;
const {FileBlob,SpreadsheetFile}=await import(pathToFileURL(resolve('@oai/artifact-tool')));
const source='qa/upgrade/TESTCASE_SNEAKERSHOP_UPGRADE.xlsx';
const book=await SpreadsheetFile.importXlsx(await FileBlob.load(source));
const data=JSON.parse(await fs.readFile(path.join(dir,'report-data.json'),'utf8'));
assert.equal(book.worksheets.items.length,71);
assert.deepEqual(book.worksheets.getItem('Tổng hợp').getRange('B7:F7').values[0],[431,411,16,4,0]);

const countsByStatus=['Đạt','Không đạt','Bị chặn','Chưa chạy'];
const colors={'Đạt':['#DDF3E7','#145534'],'Không đạt':['#FCE3E7','#9F2443'],
    'Bị chặn':['#FFF1D3','#825106'],'Chưa chạy':['#E7EBF1','#3F4C60']};
const widths=[144,170,188,285,116,104,100,340,335,380,111,320,260,260];
const stages=[
    ['UI Điều hướng và đơn',data.stages.critical],
    ['UI Cửa hàng',data.stages.store],
    ['UI Quản trị',data.stages.admin],
    ['UI Hỗ trợ',data.stages.support],
    ['UI Thao tác','Thao tác nghiệp vụ'],
];
function appendSheet(name,heading,note,columns,rows,columnWidths,statusColumn) {
    const sheet=book.worksheets.add(name);
    const all=sheet.getRangeByIndexes(0,0,rows.length+4,columns.length);
    all.format.font={name:'Calibri',size:11,color:'#25364A'};
    all.format.verticalAlignment='center';
    const band=sheet.getRangeByIndexes(0,0,1,columns.length);
    band.merge();
    band.values=[[heading]];
    band.format.fill='#1A2336';
    band.format.font={name:'Calibri',bold:true,color:'#FFFFFF',size:17};
    band.format.rowHeight=38;
    const context=sheet.getRangeByIndexes(1,0,1,columns.length);
    context.merge();
    context.values=[[note]];
    context.format.fill='#F1F3F7';
    context.format.rowHeight=32;
    context.format.wrapText=true;
    const header=sheet.getRangeByIndexes(3,0,1,columns.length);
    header.values=[columns];
    header.format.fill='#344967';
    header.format.font={name:'Calibri',bold:true,color:'#FFFFFF',size:11};
    header.format.rowHeight=30;
    columnWidths.forEach((width,i)=>{sheet.getRangeByIndexes(0,i,1,1).format.columnWidthPx=width;});
    if (rows.length) {
        const records=sheet.getRangeByIndexes(4,0,rows.length,columns.length);
        records.values=rows;
        records.format.wrapText=true;
        records.format.rowHeight=statusColumn===undefined?26:60;
        if (statusColumn!==undefined) {
            rows.forEach((row,i)=>{
                const cell=sheet.getRangeByIndexes(i+4,statusColumn,1,1);
                const palette=colors[row[statusColumn]];
                cell.format.fill=palette[0];
                cell.format.font={name:'Calibri',bold:true,color:palette[1],size:11};
            });
        }
    }
    sheet.freezePanes.freezeRows(4);
    return sheet;
}
const summary=appendSheet('UI Tổng hợp','SneakerShop / Rà soát giao diện',
    'Lần chỉnh giao diện · Chromium sáu viewport · Kết quả nâng cấp trước nằm ở các sheet gốc.',
    ['Phạm vi','Tổng',...countsByStatus],data.summary,[300,94,98,105,105,105]);
let distributed=0;
for(const [name,group] of stages) {
    const rows=data.rows.filter(row=>row[1]===group);
    distributed+=rows.length;
    appendSheet(name,'SneakerShop / '+group,
        'Ảnh tính từ qa/ui-redesign. Kết quả dựa trên Chromium và vai trò ghi trong từng dòng.',
        data.headers,rows,widths,10);
}
assert.equal(distributed,data.expected);
const file=await SpreadsheetFile.exportXlsx(book);
await file.save(path.join(dir,'TESTCASE_SNEAKERSHOP_UI.xlsx'));

const preview=await book.render({sheetName:summary.name,range:'A1:F8',scale:.9,format:'png'});
await fs.writeFile(path.join(dir,'after','workbook-preview.png'),new Uint8Array(await preview.arrayBuffer()));
console.log(JSON.stringify({sheets:book.worksheets.items.length,original:71,newScreens:distributed}));
