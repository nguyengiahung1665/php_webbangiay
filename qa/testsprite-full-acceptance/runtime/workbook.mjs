
import fs from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { Workbook, SpreadsheetFile } from '@oai/artifact-tool';

const runtime = path.dirname(fileURLToPath(import.meta.url));
const output = path.dirname(runtime);
const { summary, tabNames, records, defects, defectCsv } = JSON.parse(await fs.readFile(path.join(runtime, 'report-data.json'), 'utf8'));
const workbook = Workbook.create();
const tabs = new Map(tabNames.map(name => [name, workbook.worksheets.add(name)]));
const colors = { navy:'#173659', text:'#192D41', muted:'#485E74', accent:'#DCECF8', stripe:'#F2F7FA', line:'#D5E2EC' };
const statusColors = [
    ['#E2F1E5','#174C28'], ['#F9DBDC','#881B24'], ['#FDE8BD','#744800'], ['#EDF2F8','#3A526B'], ['#E9E8F5','#484377'],
];
for (const tab of tabs.values()) tab.showGridLines = false;

const baseFont = { name:'Arial', size:10, color:colors.text };
const headingFont = { name:'Arial', size:15, bold:true, color:colors.navy };
const columns = [
    ['TC ID','id',126], ['Module','module',152], ['Vai trò','role',152], ['Route','route',228],
    ['Description','description',226], ['Preconditions','preconditions',245], ['Steps','steps',345],
    ['Test data','testData',275], ['Expected result','expected',355], ['Actual result','actual',280],
    ['Status','status',132], ['Tool','tool',105], ['TestSprite Run ID','run',143],
    ['Evidence','evidence',280], ['Notes','notes',260],
];

function title(sheet, name, context, colCount) {
    sheet.getRangeByIndexes(0, 0, 1, colCount).format.rowHeightPx = 12;
    sheet.getRange('A2').values = [[name]];
    sheet.getRange('A2').format.font = headingFont;
    sheet.getRangeByIndexes(1, 0, 1, colCount).format.rowHeightPx = 32;
    sheet.getRange('A3').values = [[context]];
    sheet.getRange('A3').format.font = { ...baseFont, color:colors.muted };
    sheet.getRangeByIndexes(2, 0, 1, colCount).format.rowHeightPx = 23;
    sheet.getRangeByIndexes(2, 0, 1, colCount).format.borders = { bottom:{ color:colors.line, style:'thin' } };
    sheet.getRangeByIndexes(3, 0, 1, colCount).format.rowHeightPx = 10;
}

function tableHeader(range) {
    range.format.fill = colors.navy;
    range.format.font = { ...baseFont, bold:true, color:'#FFFFFF' };
    range.format.verticalAlignment = 'center';
    range.format.horizontalAlignment = 'center';
    range.format.wrapText = true;
    range.format.rowHeightPx = 29;
    range.format.borders = { insideVertical:{ color:'#FFFFFF', style:'thin' } };
}

function tableBody(range, rowHeight) {
    range.format.font = baseFont;
    range.format.verticalAlignment = 'center';
    range.format.wrapText = true;
    range.format.rowHeightPx = rowHeight;
}

const detailTabs = tabNames.slice(1, -1);
for (const [index, name] of detailTabs.entries()) {
    const sheet = tabs.get(name);
    const rows = records.filter(record => record.tab === name);
    const end = rows.length + 5;
    title(sheet, name, rows.length+' ca trong ma trận nghiệm thu', columns.length);
    sheet.getRange('A5:O'+end).values = [columns.map(([label]) => label),
        ...rows.map(row => columns.map(([, key]) => row[key] || null))];
    const table = sheet.tables.add('A5:O'+end, true, 'Cases'+String(index + 1));
    table.style = 'TableStyleMedium2';
    table.showFilterButton = true;
    tableHeader(sheet.getRange('A5:O5'));
    tableBody(sheet.getRange('A6:O'+end), name.startsWith('UI ') ? 70 : 66);
    for (const [colIndex, [, , width]] of columns.entries()) {
        sheet.getRangeByIndexes(0, colIndex, end, 1).format.columnWidthPx = width;
    }
    sheet.getRange('A6:A'+end).format.font = { ...baseFont, bold:true };
    sheet.getRange('K6:M'+end).format.horizontalAlignment = 'center';
    const statusRange = sheet.getRange('K6:K'+end);
    statusRange.dataValidation = { rule:{ type:'list', values:summary.states } };
    summary.states.forEach((state, stateIndex) => {
        const [fill, color] = statusColors[stateIndex];
        statusRange.conditionalFormats.addCustom('$K6="'+state+'"', { fill, font:{ bold:true, color } });
    });
    sheet.freezePanes.freezeRows(5);
}

const overview = tabs.get('Tổng quan');
overview.tabColor = colors.navy;
title(overview, 'Nghiệm thu SneakerShop', '30/11/2026  •  TestSprite UI và E2E  •  QA cổng 8206', 7);
overview.getRange('A5:F5').values = [['Tổng testcase', ...summary.states]];
tableHeader(overview.getRange('A5:F5'));
overview.getRange('A6:F6').format.fill = colors.accent;
overview.getRange('A6:F6').format.font = { ...baseFont, size:15, bold:true };
overview.getRange('A6:F6').format.horizontalAlignment = 'center';
overview.getRange('A6:F6').format.verticalAlignment = 'center';
overview.getRange('A6:F6').format.rowHeightPx = 42;
overview.getRange('A6:F6').setNumberFormat('#,##0');
overview.getRange('A8').values = [['CHƯA ĐỦ ĐIỀU KIỆN NGHIỆM THU']];
overview.getRange('A8').format.font = { ...headingFont, color:'#744800' };
overview.getRange('A8:G8').format.rowHeightPx = 29;
overview.getRange('A9').values = [['ENV-001: CLI và runner MCP bị EPERM. TestSprite chưa cấp Run ID.']];
overview.getRange('A10').values = [['Laravel QA: 116/116 ca, 1.371 assertions. Build Vite 8.1.5 thành công.']];
overview.getRange('A9:G10').format.font = { ...baseFont, color:colors.muted };
overview.getRange('A9:G10').format.rowHeightPx = 22;
overview.getRange('A12:G12').values = [['Sheet', ...summary.states, 'Tổng']];
tableHeader(overview.getRange('A12:G12'));
const overviewStart = 13;
const overviewEnd = overviewStart + detailTabs.length - 1;
overview.getRange('A'+overviewStart+':A'+overviewEnd).values = detailTabs.map(name => [name]);
const sumColumns = ['B','C','D','E','F'];
const rowsBySheet = detailTabs.map((name, index) => {
    const row = overviewStart+index;
    const last = summary.coverageByTab[name] + 15;
    const formulas = sumColumns.map(col => '=COUNTIFS(\''+name+'\'!$K$6:$K$'+last+','+col+'$12)');
    return [...formulas, '=SUM(B'+row+':F'+row+')'];
});
overview.getRange('B'+overviewStart+':G'+overviewEnd).formulas = rowsBySheet;
overview.getRange('A6:F6').formulas = [[
    '=SUM(G'+overviewStart+':G'+overviewEnd+')',
    ...sumColumns.map(col => '=SUM('+col+overviewStart+':'+col+overviewEnd+')'),
]];
overview.getRange('A'+overviewStart+':G'+overviewEnd).format.font = baseFont;
overview.getRange('A'+overviewStart+':G'+overviewEnd).format.rowHeightPx = 23;
overview.getRange('B'+overviewStart+':G'+overviewEnd).setNumberFormat('#,##0');
for (let row = overviewStart; row <= overviewEnd; row += 2) {
    overview.getRange('A'+row+':G'+row).format.fill = colors.stripe;
}
const overviewWidths = [230,95,100,100,108,132,88];
overviewWidths.forEach((width, index) => {
    overview.getRangeByIndexes(0,index,overviewEnd,1).format.columnWidthPx = width;
});

const bug = tabs.get('Bug List');
const bugRows = 5 + defects.length;
title(bug, 'Danh sách lỗi', '0 lỗi ứng dụng xác nhận  •  1 sự cố môi trường High', defectCsv.length);
bug.getRangeByIndexes(4, 0, defects.length + 1, defectCsv.length).values = [
    defectCsv.map(([label]) => label),
    ...defects.map(row => defectCsv.map(([, key]) => row[key] || null)),
];
tableHeader(bug.getRange('A5:N5'));
tableBody(bug.getRange('A6:N'+bugRows), 105);
[120,148,128,98,242,145,110,355,340,360,140,148,250,272].forEach((width,index) => {
    bug.getRangeByIndexes(0,index,bugRows,1).format.columnWidthPx = width;
});
bug.getRange('G6').format.fill = statusColors[2][0];
bug.getRange('G6').format.font = { ...baseFont, bold:true, color:statusColors[2][1] };
bug.freezePanes.freezeRows(5);

workbook.recalculate();
const summaryValues = overview.getRange('A6:F6').values[0];
const expectedValues = [summary.total, ...summary.states.map(state => summary.counts[state])];
if (JSON.stringify(summaryValues) !== JSON.stringify(expectedValues)) {
    throw new Error('Workbook status totals do not reconcile: '+JSON.stringify(summaryValues));
}
const inspected = await workbook.inspect({kind:'table', range:'Tổng quan!A5:F6', include:'values,formulas', tableMaxRows:2, tableMaxCols:6});
console.log(inspected.ndjson);
const errors = await workbook.inspect({
    kind:'match', searchTerm:'#REF!|#DIV/0!|#VALUE!|#NAME\\?|#N/A|#NUM!|#NULL!|#SPILL!|#CALC!',
    options:{useRegex:true,maxResults:300}, summary:'Workbook formula scan',
});
console.log(errors.ndjson);
const file = await SpreadsheetFile.exportXlsx(workbook);
await file.save(path.join(output, 'TESTCASE_SNEAKERSHOP_TESTSPRITE_FINAL.xlsx'));

const previewDir = path.join(runtime, 'workbook-previews');
await fs.mkdir(previewDir, { recursive:true });
for (const [index, sheetName] of tabNames.entries()) {
    const range = index === 0 ? 'A1:G20' : index === tabNames.length - 1 ? 'A1:N6' : 'A1:O7';
    const rendered = await workbook.render({ sheetName, range, scale:index === 0 ? 1 : 0.7, format:'png' });
    await fs.writeFile(path.join(previewDir, String(index).padStart(2,'0')+'.png'), new Uint8Array(await rendered.arrayBuffer()));
}
console.log('Rendered '+tabNames.length+' sheet previews.');
