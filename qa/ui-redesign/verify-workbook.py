"""Read past and current workbook values without rewriting either file."""
from collections import Counter
from csv import reader
from pathlib import Path

from openpyxl import load_workbook

directory = Path("qa/ui-redesign")
original = load_workbook("qa/upgrade/TESTCASE_SNEAKERSHOP_UPGRADE.xlsx", read_only=True)
updated = load_workbook(directory / "TESTCASE_SNEAKERSHOP_UI.xlsx", read_only=True)
assert updated.sheetnames[:len(original.sheetnames)] == original.sheetnames
for name in original.sheetnames:
    before = original[name]
    after = updated[name]
    old_values = list(before.values)
    preserved = list(after.values)
    assert old_values == preserved, name
    assert before.max_row == after.max_row and before.max_column == after.max_column, name

new_sheets = updated.sheetnames[len(original.sheetnames):]
excel = {}
for name in new_sheets[1:]:
    for row in updated[name].iter_rows(min_row=5, values_only=True):
        if not row[0]:
            continue
        assert row[0] not in excel, row[0]
        excel[row[0]] = tuple(value if value is not None else "" for value in row)
with (directory / "04-Ket-qua-test-UI.csv").open(encoding="utf-8-sig", newline="") as file:
    lines = reader(file)
    next(lines)
    csv_rows = {row[0]: tuple(row) for row in lines}
assert csv_rows == excel
print(len(original.sheetnames), "sheet gốc giữ nguyên giá trị và công thức")
print(len(excel), "ca UI khớp CSV và workbook", dict(Counter(row[10] for row in excel.values())))
