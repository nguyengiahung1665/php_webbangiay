import csv
import hashlib
import json
from collections import Counter
from pathlib import Path

import openpyxl


qa = Path('qa/upgrade')
source = qa.parent / 'final-acceptance-after-fix' / 'TESTCASE_SNEAKERSHOP_SAU_SUA.xlsx'
assert hashlib.sha256(source.read_bytes()).hexdigest() == '3b62d407b89e7ddfe8c26e2640cfe642b3c23a658185377288309464219ac310'
assert hashlib.sha256(Path('.env').read_bytes()).hexdigest() == '05314228e43d6155606170635da54bfac36029b13de4dea3ae3b9f0a83847771'
with (qa/'04-Ket-qua-testcase.csv').open(encoding='utf-8-sig',newline='') as file:
    reader = csv.DictReader(file)
    columns = reader.fieldnames
    index = {row['Mã']:row for row in reader}
original = openpyxl.load_workbook(source, read_only=True)
original_cases = {}
for sheet in original.worksheets[7:-1]:
    for row in sheet.values:
        if isinstance(row[11],str) and row[11].startswith('FA-'):
            original_cases[row[11]] = (row[0],row[6])
assert len(original_cases) == 383
for case, (original_id, expected) in original_cases.items():
    assert (index[case]['Mã gốc'],index[case]['Kết quả mong đợi']) == (original_id or '',expected or ''),case
original.close()
book = openpyxl.load_workbook(qa/'TESTCASE_SNEAKERSHOP_UPGRADE.xlsx',read_only=True,data_only=True)
collected = {}
for sheet in book.worksheets[7:]:
    for line in sheet.iter_rows(min_row=5,values_only=True):
        assert line[0] not in collected,line[0]
        collected[line[0]] = dict(zip(columns,(str(value) if value is not None else '' for value in line)))
assert set(collected) == set(index)
for case,actual in collected.items():
    assert actual == index[case], case
actual = Counter(row['Trạng thái'] for row in collected.values())
stages = ['Đạt','Không đạt','Bị chặn','Chưa chạy']
summary = list(book['Tổng hợp'].values)[6]
assert list(summary[1:6]) == [len(index),*[actual[s] for s in stages]]
with (qa/'05-Danh-sach-loi.csv').open(encoding='utf-8-sig',newline='') as file:
    excluded = {row['Mã'] for row in csv.DictReader(file)}
assert excluded == {r['Mã'] for r in index.values() if r['Trạng thái'] in ('Không đạt','Bị chặn')}
book.close()
print(json.dumps({'workbook_csv_matched':len(index),'preserved_origin':len(original_cases),'status':actual,'issues':len(excluded)},ensure_ascii=False))
