
import csv
import json
import re
import zipfile
import xml.etree.ElementTree as ET
from collections import Counter
from pathlib import Path

from openpyxl import load_workbook
from PIL import Image

runtime = Path(__file__).resolve().parent
output = runtime.parent
data = json.loads((runtime / "report-data.json").read_text(encoding="utf-8"))
book_path = output / "TESTCASE_SNEAKERSHOP_TESTSPRITE_FINAL.xlsx"
assert zipfile.ZipFile(book_path).testzip() is None
book = load_workbook(book_path, data_only=True)
assert book.sheetnames == data["tabNames"]
records = data["records"]
ids_from_excel = []
row_counts = Counter()
for title in book.sheetnames[1:-1]:
    sheet = book[title]
    assert sheet["A5"].value == "TC ID"
    assert sheet["K5"].value == "Status"
    assert sheet.freeze_panes == "A6"
    assert len(sheet.tables) == 1
    for row in sheet.iter_rows(min_row=6, max_col=15, values_only=True):
        if not row[0]:
            continue
        ids_from_excel.append(row[0])
        row_counts[row[10]] += 1
        assert row[12] is None
        if row[10] == "Bị chặn":
            assert row[13] == "evidence/testsprite-mcp-execution.txt"
assert sorted(ids_from_excel) == sorted(item["id"] for item in records)
assert list(cell.value for cell in book["Tổng quan"][6][:6]) == [568, 0, 0, 5, 562, 1]
assert book["Bug List"]["A6"].value == "ENV-001"
with (output / "02-Ket-qua-TestSprite.csv").open(encoding="utf-8-sig", newline="") as stream:
    matrix = list(csv.DictReader(stream))
assert len(matrix) == 568 and set(ids_from_excel) == {row["ID"] for row in matrix}
assert Counter(row["Status"] for row in matrix) == row_counts
assert len({row["Viewport"] for row in matrix if row["Viewport"]}) == 6
assert len([row for row in matrix if row["Viewport"]]) == 324

documents = sorted(output.glob("[0-9][0-9]-*.md")) + [output / "TIEN-DO.md"]
for document in documents:
    text = document.read_text(encoding="utf-8-sig")
    assert not re.search(r"'\+(countTable|moduleTable|uiRows|screens\.length|backend[12]\.)", text)
    for link in re.findall(r"\]\(([^)]+)\)", text):
        if not link.startswith(("https://", "http://", "#")):
            assert (output / link).is_file(), (document.name, link)

junit = ET.parse(output / "evidence" / "phpunit-retest-junit.xml").getroot()
suite = junit.find("testsuite")
assert suite is not None
assert {key: suite.attrib[key] for key in ("tests", "assertions", "errors", "failures")} == {
    "tests":"116", "assertions":"1371", "errors":"0", "failures":"0"
}

preview_dir = runtime / "workbook-previews"
previews = sorted(preview_dir.glob("[0-9][0-9].png"))
assert len(previews) == 30
for start in (1, 11, 21):
    group = previews[start:start+10]
    grid = Image.new("RGB", (960, 135*len(group)), "#D9E3EB")
    for position, preview in enumerate(group):
        image = Image.open(preview).convert("RGB")
        left = image.crop((0, 0, min(960,image.width), min(132,image.height)))
        grid.paste(left, (0, position*135))
    grid.save(preview_dir / f"group-{start}.png")

print(json.dumps({"sheets":len(book.sheetnames),"rows":len(matrix),
                  "statuses":dict(row_counts),"viewport_rows":324,
                  "phpunit":dict(suite.attrib)}, ensure_ascii=False))
