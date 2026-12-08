import fs from 'node:fs/promises';
import path from 'node:path';
import { FileBlob, SpreadsheetFile } from '@oai/artifact-tool';

const [historical, reportPath, outputPath] = process.argv.slice(2);
const data = JSON.parse(await fs.readFile(reportPath, 'utf8'));
const workbook = await SpreadsheetFile.importXlsx(await FileBlob.load(historical));
const groups = [
    ['Hồ sơ', 'Mới · Hồ sơ VIP'], ['Trợ lý', 'Mới · Trợ lý shop'],
    ['Tìm bằng ảnh', 'Mới · Tìm ảnh'], ['Thanh toán', 'Mới · Thanh toán'],
    ['Hồi quy kỹ thuật', 'Mới · Hồi quy'],
];
const statuses = ['Đạt', 'Không đạt', 'Bị chặn', 'Chưa chạy'];
const colors = {
    'Đạt': ['#DCFCE7', '#166534'], 'Không đạt': ['#FEE2E2', '#9F1239'],
    'Bị chặn': ['#FEF3C7', '#92400E'], 'Chưa chạy': ['#E2E8F0', '#334155'],
};
const summary = workbook.worksheets.add('Mới · Tổng hợp');
const cases = groups.map(([group, name]) => [group, workbook.worksheets.add(name), data.rows.filter(row => row[1] === group)]);
const issues = workbook.worksheets.add('Mới · Danh sách lỗi');
const columnWidths = [118, 130, 225, 300, 220, 295, 300, 116, 155, 305];
const formatHeader = range => {
    range.format.fill = '#182338';
    range.format.font = {name: 'Aptos', bold: true, color: '#FFFFFF', size: 11};
    range.format.rowHeight = 28;
};
function formatCases(sheet, rows) {
    sheet.showGridLines = false;
    sheet.tabColor = '#0B6968';
    sheet.freezePanes.freezeRows(1);
    const last = rows.length + 1;
    sheet.getRange(`A1:J${last}`).values = [data.headers, ...rows];
    sheet.getRange(`A1:J${last}`).format.font = {name: 'Aptos', color: '#203047', size: 10};
    sheet.getRange(`A1:J${last}`).format.wrapText = true;
    sheet.getRange(`A1:J${last}`).format.verticalAlignment = 'center';
    formatHeader(sheet.getRange('A1:J1'));
    columnWidths.forEach((value, index) => {
        const letter = String.fromCharCode(65 + index);
        sheet.getRange(`${letter}:${letter}`).format.columnWidthPx = value;
    });
    rows.forEach((row, index) => {
        const r = index + 2;
        const band = sheet.getRange(`A${r}:J${r}`);
        band.format.fill = index % 2 ? '#F0F5FB' : '#FFFFFF';
        band.format.rowHeight = Math.max(...row.map((value, i) =>
            Math.ceil(String(value).length / Math.max(12, Math.floor((columnWidths[i]-18)/6.2))))) * 13 + 12;
        const state = sheet.getRange(`H${r}`);
        state.format.fill = colors[row[7]][0];
        state.format.font = {name: 'Aptos', bold: true, color: colors[row[7]][1], size: 10};
    });
}
cases.forEach(([, sheet, rows]) => formatCases(sheet, rows));
formatCases(issues, data.issues);
summary.showGridLines = false;
summary.tabColor = '#0B6968';
summary.getRange('A1:F1').merge();
summary.getRange('A1').values = [['SneakerShop | Kết quả kiểm thử 26/11/2026']];
formatHeader(summary.getRange('A1:F1'));
summary.getRange('A2:F2').merge();
summary.getRange('A2').values = [['Bằng chứng nằm trong thư mục lan-chay-20261126. Các sheet cũ ghi kết quả lịch sử.']];
summary.getRange('A2:F2').format.rowHeight = 24;
summary.getRange('A4:F4').values = [['Nhóm', 'Tổng ca', ...statuses]];
formatHeader(summary.getRange('A4:F4'));
[235, 100, 110, 110, 110, 110].forEach((width, i) => {
    const column = String.fromCharCode(65+i);
    summary.getRange(`${column}:${column}`).format.columnWidthPx = width;
});
for (const [i, [group,, rows]] of cases.entries()) {
    const number = 5 + i;
    const tab = groups[i][1];
    summary.getRange(`A${number}`).values = [[group]];
    summary.getRange(`B${number}:F${number}`).formulas = [[
        `=SUM(C${number}:F${number})`,
        ...statuses.map(status => `=COUNTIF('${tab}'!$H$2:$H$${rows.length+1},"${status}")`),
    ]];
    summary.getRange(`A${number}:F${number}`).format.rowHeight = 24;
    summary.getRange(`A${number}:F${number}`).format.fill = i % 2 ? '#F0F5FB' : '#FFFFFF';
}
summary.getRange('A10').values = [['Tổng lượt kiểm']];
summary.getRange('B10:F10').formulas = [[...'BCDEF'].map(col => `=SUM(${col}5:${col}9)`)];
formatHeader(summary.getRange('A10:F10'));
workbook.recalculate();
const expected = statuses.map(status => data.rows.filter(row => row[7] === status).length);
const totals = summary.getRange('B10:F10').values[0];
if (JSON.stringify(totals) !== JSON.stringify([data.rows.length, ...expected])) throw new Error(JSON.stringify(totals));
const preview = await workbook.render({sheetName: 'Mới · Tổng hợp', range: 'A1:F10', format: 'png'});
await fs.writeFile(path.join(path.dirname(reportPath), 'workbook-preview.png'), new Uint8Array(await preview.arrayBuffer()));
const output = await SpreadsheetFile.exportXlsx(workbook);
await output.save(outputPath);
console.log(JSON.stringify({totals, outputPath}));