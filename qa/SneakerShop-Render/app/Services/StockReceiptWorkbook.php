<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;
use SimpleXMLElement;
use ZipArchive;

final class StockReceiptWorkbook
{
    public const HEADER = ['SKU', 'Tên mẫu', 'Màu', 'Size', 'Số lượng thực nhận'];
    public const MAX_ROWS = 200;
    private const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    public function read(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            $this->fail('Không mở được tệp Excel .xlsx.');
        }
        try {
            $sheet = $this->xml($zip, 'xl/worksheets/sheet1.xml');
            $shared = $zip->locateName('xl/sharedStrings.xml') === false ? [] :
                array_map(fn ($node) => $this->richText($node), $this->xml($zip, 'xl/sharedStrings.xml')->xpath('./m:si') ?: []);
            $rows = [];
            $header = null;
            foreach ($sheet->xpath('./m:sheetData/m:row') ?: [] as $row) {
                $row->registerXPathNamespace('m', self::NS);
                $number = (int) $row['r'];
                $values = [];
                $skuNumeric = false;
                foreach ($row->xpath('./m:c') ?: [] as $cell) {
                    $cell->registerXPathNamespace('m', self::NS);
                    if (! preg_match('/^([A-E])([1-9]\d*)$/D', (string) $cell['r'], $address)) {
                        continue;
                    }
                    $column = $address[1];
                    $type = (string) $cell['t'];
                    $raw = (string) ($cell->xpath('./m:v')[0] ?? '');
                    if ($cell->xpath('./m:f')) {
                        $this->fail("Dòng $number, cột $column: hãy nhập giá trị, không dùng công thức.");
                    }
                    $values[$column] = trim(match ($type) {
                        's' => $shared[$raw] ?? '',
                        'inlineStr' => $this->richText($cell),
                        default => $raw,
                    });
                    $skuNumeric = $skuNumeric || ($column === 'A' && ! in_array($type, ['s', 'inlineStr', 'str'], true) && $raw !== '');
                }
                if ($number === 1) {
                    $header = array_map(fn ($k) => $values[$k] ?? '', range('A', 'E'));
                    continue;
                }
                if (! array_filter($values, fn ($value) => $value !== '')) {
                    continue;
                }
                if ($skuNumeric) {
                    $this->fail("Dòng $number, cột A (SKU): dùng ô kiểu văn bản để giữ số 0 đầu mã.");
                }
                $rows[] = ['row' => $number, 'sku' => $values['A'] ?? '', 'quantity' => $values['E'] ?? ''];
                if (count($rows) > self::MAX_ROWS) {
                    $this->fail('Mỗi phiếu chỉ nhận tối đa '.self::MAX_ROWS.' dòng SKU.');
                }
            }
            if ($header !== self::HEADER) {
                $this->fail('Tiêu đề cột không đúng mẫu. Hãy tải mẫu .xlsx từ SneakerShop và giữ dòng tiêu đề.');
            }
            if ($rows === []) {
                $this->fail('Tệp không có dòng hàng để nhập.');
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    private function xml(ZipArchive $zip, string $name): SimpleXMLElement
    {
        $stat = $zip->statName($name);
        if ($stat === false || $stat['size'] > 2_000_000) {
            $this->fail('Tệp Excel không hợp lệ hoặc vượt giới hạn đọc.');
        }
        $raw = $zip->getFromName($name, 2_000_001);
        $xml = is_string($raw) && ! preg_match('/<\s*!\s*(?:DOCTYPE|ENTITY)/i', $raw)
            ? @simplexml_load_string($raw, SimpleXMLElement::class, LIBXML_NONET) : false;
        if ($xml === false || ! in_array(self::NS, $xml->getDocNamespaces(true), true)) {
            $this->fail('Tệp Excel không đúng cấu trúc mẫu.');
        }
        $xml->registerXPathNamespace('m', self::NS);

        return $xml;
    }

    private function richText(SimpleXMLElement $node): string
    {
        $node->registerXPathNamespace('m', self::NS);

        return implode('', array_map('strval', $node->xpath('./m:t | ./m:r/m:t | ./m:is/m:t | ./m:is/m:r/m:t') ?: []));
    }

    public function template(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'sneaker-xlsx-');
        abort_if($path === false, 500);
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            @unlink($path);
            abort(500);
        }
        $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<workbook xmlns="'.self::NS.'" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Nhập kho" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $zip->addFromString('xl/styles.xml', '<styleSheet xmlns="'.self::NS.'"><fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
        $cells = '';
        foreach (self::HEADER as $i => $title) {
            $cells .= '<c r="'.chr(65 + $i).'1" t="inlineStr"><is><t>'.$title.'</t></is></c>';
        }
        $zip->addFromString('xl/worksheets/sheet1.xml', '<worksheet xmlns="'.self::NS.'"><cols><col min="1" max="1" width="26" style="1" customWidth="1"/><col min="2" max="5" width="25" customWidth="1"/></cols><sheetData><row r="1">'.$cells.'</row></sheetData></worksheet>');
        abort_unless($zip->close(), 500);
        clearstatcache(true, $path);

        return $path;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['workbook' => $message]);
    }
}
