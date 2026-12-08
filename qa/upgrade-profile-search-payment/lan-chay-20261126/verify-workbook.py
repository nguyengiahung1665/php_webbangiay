from collections import Counter
import csv
from pathlib import Path
import openpyxl

root = Path('qa/upgrade-profile-search-payment')
source = openpyxl.load_workbook('qa/ui-redesign/TESTCASE_SNEAKERSHOP_UI.xlsx', read_only=True)
dest_path = root / 'TESTCASE_SNEAKERSHOP_TINH_NANG_MOI.xlsx'
output = openpyxl.load_workbook(dest_path, read_only=True)
assert all(name in output.sheetnames for name in source.sheetnames)
mismatches = []
def cells(sheet):
    return {(i, j): v for i, row in enumerate(sheet.values, 1) for j, v in enumerate(row, 1) if v is not None}
for name in source.sheetnames:
    first, second = cells(source[name]), cells(output[name])
    if first != second:
        changes = sum(first.get(k) != second.get(k) for k in first.keys() | second.keys())
        mismatches.append((name, changes))
print('Sheet lịch sử:', len(source.sheetnames), '| Sai biệt:', mismatches)
tabs = [name for name in output.sheetnames if name.startswith('Mới ·')]
assert len(tabs) == 7, tabs
saved = openpyxl.load_workbook(dest_path, read_only=True,data_only=True)
summary = saved['Mới · Tổng hợp']
assert [summary.cell(10, n).value for n in range(2,7)] == [132,130,0,0,2]
with (root / '05-Ket-qua-test.csv').open(encoding='utf-8-sig', newline='') as f:
    records = list(csv.DictReader(f))
assert Counter(row['Trạng thái'] for row in records) == {'Đạt': 130, 'Chưa chạy': 2}
print('Sheet mới:', tabs, '| Tổng hợp:', [summary.cell(10, n).value for n in range(2,7)])
assert not mismatches, 'Nội dung lịch sử thay đổi.'