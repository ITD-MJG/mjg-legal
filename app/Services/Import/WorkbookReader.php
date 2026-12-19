<?php

namespace App\Services\Import;

class WorkbookReader
{
    public function read(string $path, string $originalName): array
    {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($ext === '') {
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        }
        if ($ext === 'csv') {
            return self::readCsvSheets($path);
        }
        if ($ext === 'xlsx') {
            return self::readXlsxSheets($path);
        }

        return [];
    }

    protected static function readCsvSheets(string $filePath): array
    {
        $raw = @file_get_contents($filePath);
        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        $lines = preg_split('/\r\n|\n|\r/', $raw) ?: [];
        $firstNonEmpty = '';
        foreach ($lines as $ln) {
            if (trim($ln) !== '') {
                $firstNonEmpty = $ln;
                break;
            }
        }
        if ($firstNonEmpty === '') {
            return [];
        }
        $delimiter = ',';
        $semiCount = substr_count($firstNonEmpty, ';');
        $commaCount = substr_count($firstNonEmpty, ',');
        $tabCount = substr_count($firstNonEmpty, "\t");
        if ($tabCount > $commaCount && $tabCount >= $semiCount) {
            $delimiter = "\t";
        } elseif ($semiCount > $commaCount) {
            $delimiter = ';';
        }

        $rows = [];
        $handle = @fopen($filePath, 'r');
        if ($handle !== false) {
            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") {
                rewind($handle);
            }
            while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
                $rows[] = array_map(fn ($v) => trim((string) ($v ?? '')), $data);
            }
            fclose($handle);
        }

        return ! empty($rows) ? [['name' => 'CSV', 'rows' => $rows, 'date_cells' => []]] : [];
    }

    protected static function readXlsxSheets(string $filePath): array
    {
        $entries = self::extractZipEntries($filePath);
        if (empty($entries)) {
            return [];
        }

        $sharedStrings = isset($entries['xl/sharedStrings.xml'])
            ? self::parseSharedStrings($entries['xl/sharedStrings.xml'])
            : [];

        $dateStyleIds = isset($entries['xl/styles.xml'])
            ? self::parseDateStyleIndices($entries['xl/styles.xml'])
            : [];

        $sheetTargets = self::resolveWorkbookSheets($entries);
        if (empty($sheetTargets)) {
            foreach ($entries as $path => $xml) {
                if (preg_match('#^xl/worksheets/sheet\d+\.xml$#i', $path)) {
                    $sheetTargets[] = ['name' => basename($path, '.xml'), 'path' => $path];
                }
            }
        }

        $sheets = [];
        foreach ($sheetTargets as $target) {
            $xmlStr = $entries[$target['path']] ?? null;
            if (! is_string($xmlStr) || $xmlStr === '') {
                continue;
            }
            $parsed = self::parseWorksheetXml($xmlStr, $sharedStrings, $dateStyleIds);
            if (! empty($parsed['rows'])) {
                $sheets[] = [
                    'name' => $target['name'],
                    'rows' => $parsed['rows'],
                    'date_cells' => $parsed['date_cells'],
                ];
            }
        }

        return $sheets;
    }

    protected static function extractZipEntries(string $filePath): array
    {
        $entries = [];
        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive;
            if ($zip->open($filePath) === true) {
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $name = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                    $content = $zip->getFromIndex($i);
                    if (is_string($content)) {
                        $entries[$name] = $content;
                    }
                }
                $zip->close();

                return $entries;
            }
        }

        $raw = @file_get_contents($filePath);
        if (! is_string($raw) || strlen($raw) < 22) {
            return [];
        }

        $eocdPos = strrpos($raw, "\x50\x4b\x05\x06");
        if ($eocdPos === false) {
            return [];
        }
        $eocd = @unpack('Vsig/vdisk/vcdDisk/vcdEntries/vtotalEntries/VcdSize/VcdOffset/vcommentLen', substr($raw, $eocdPos, 22));
        if (! is_array($eocd)) {
            return [];
        }

        $pos = (int) $eocd['cdOffset'];
        $total = (int) $eocd['totalEntries'];
        for ($i = 0; $i < $total; $i++) {
            if ($pos + 46 > strlen($raw) || substr($raw, $pos, 4) !== "\x50\x4b\x01\x02") {
                break;
            }
            $hdr = @unpack('Vsig/vverMade/vverNeed/vflag/vmethod/vmtime/vmdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdisk/vintAttr/VextAttr/VlocalOffset', substr($raw, $pos, 46));
            if (! is_array($hdr)) {
                break;
            }
            $name = str_replace('\\', '/', substr($raw, $pos + 46, (int) $hdr['nameLen']));
            $pos += 46 + (int) $hdr['nameLen'] + (int) $hdr['extraLen'] + (int) $hdr['commentLen'];

            $loc = (int) $hdr['localOffset'];
            if ($loc + 30 > strlen($raw) || substr($raw, $loc, 4) !== "\x50\x4b\x03\x04") {
                continue;
            }
            $lh = @unpack('Vsig/vver/vflag/vmethod/vmtime/vmdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen', substr($raw, $loc, 30));
            if (! is_array($lh)) {
                continue;
            }
            $dataStart = $loc + 30 + (int) $lh['nameLen'] + (int) $lh['extraLen'];
            $compSize = (int) $hdr['compSize'];
            if ($dataStart + $compSize > strlen($raw)) {
                continue;
            }
            $payload = substr($raw, $dataStart, $compSize);
            $method = (int) $hdr['method'];
            if ($method === 8 && function_exists('gzinflate')) {
                $decoded = @gzinflate($payload);
                if (is_string($decoded)) {
                    $entries[$name] = $decoded;
                }
            } elseif ($method === 0) {
                $entries[$name] = $payload;
            }
        }

        return $entries;
    }

    protected static function parseSharedStrings(string $xmlStr): array
    {
        $strings = [];
        $sx = @simplexml_load_string($xmlStr, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        if ($sx === false) {
            return [];
        }
        $sx->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $items = $sx->xpath('//s:si') ?: $sx->si ?? [];
        foreach ($items as $si) {
            $dom = dom_import_simplexml($si);
            if ($dom === null) {
                $strings[] = '';

                continue;
            }
            $text = '';
            $tNodes = $dom->getElementsByTagName('t');
            foreach ($tNodes as $tNode) {
                $text .= $tNode->textContent;
            }
            $strings[] = $text;
        }

        return $strings;
    }

    protected static function parseDateStyleIndices(string $xmlStr): array
    {
        $dateIds = [];
        $sx = @simplexml_load_string($xmlStr, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        if ($sx === false) {
            return [];
        }

        $customDateNumFmts = [];
        $sx->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        foreach ($sx->xpath('//s:numFmts/s:numFmt') ?: [] as $nf) {
            $id = (int) ($nf['numFmtId'] ?? 0);
            $code = strtolower((string) ($nf['formatCode'] ?? ''));
            $stripped = preg_replace('/\[[^\]]*\]|"[^"]*"/', '', $code) ?? $code;
            if ($id >= 164 && preg_match('/[ymd]/', $stripped) && ! str_contains($stripped, '@')) {
                $customDateNumFmts[$id] = true;
            }
        }

        $builtInDateIds = [14, 15, 16, 17, 18, 19, 20, 21, 22, 45, 46, 47];
        $idx = 0;
        foreach ($sx->xpath('//s:cellXfs/s:xf') ?: [] as $xf) {
            $nfId = (int) ($xf['numFmtId'] ?? 0);
            if (in_array($nfId, $builtInDateIds, true) || isset($customDateNumFmts[$nfId])) {
                $dateIds[$idx] = true;
            }
            $idx++;
        }

        return $dateIds;
    }

    protected static function resolveWorkbookSheets(array $entries): array
    {
        if (! isset($entries['xl/workbook.xml'])) {
            return [];
        }

        $relTargets = [];
        if (isset($entries['xl/_rels/workbook.xml.rels'])) {
            $rx = @simplexml_load_string($entries['xl/_rels/workbook.xml.rels'], 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            if ($rx !== false) {
                foreach ($rx->children() as $rel) {
                    $id = (string) ($rel['Id'] ?? '');
                    $target = ltrim(str_replace('\\', '/', (string) ($rel['Target'] ?? '')), '/');
                    if ($target !== '' && ! str_starts_with($target, 'xl/')) {
                        $target = 'xl/'.$target;
                    }
                    if ($id !== '' && $target !== '') {
                        $relTargets[$id] = $target;
                    }
                }
            }
        }

        $wb = @simplexml_load_string($entries['xl/workbook.xml'], 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        if ($wb === false) {
            return [];
        }

        $sheets = [];
        $wb->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $wb->registerXPathNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $sheetNodes = $wb->xpath('//s:sheets/s:sheet') ?: [];
        $fallbackIdx = 1;

        foreach ($sheetNodes as $sn) {
            $name = (string) ($sn['name'] ?? ('Sheet'.$fallbackIdx));
            $rAttrs = $sn->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
            $rid = (string) ($rAttrs['id'] ?? $sn['id'] ?? '');
            $path = $relTargets[$rid] ?? ('xl/worksheets/sheet'.$fallbackIdx.'.xml');
            $sheets[] = ['name' => $name, 'path' => $path];
            $fallbackIdx++;
        }

        return $sheets;
    }

    protected static function parseWorksheetXml(string $xmlStr, array $sharedStrings, array $dateStyleIds): array
    {
        $sx = @simplexml_load_string($xmlStr, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        if ($sx === false) {
            return ['rows' => [], 'date_cells' => []];
        }
        $sx->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $rowNodes = $sx->xpath('//s:sheetData/s:row') ?: [];

        $grid = [];
        $dateCells = [];
        $maxCol = 0;

        foreach ($rowNodes as $rIdx => $rowNode) {
            $excelRowNum = (int) ($rowNode['r'] ?? ($rIdx + 1));
            $rowZeroIdx = max(0, $excelRowNum - 1);
            $cells = $rowNode->c ?? [];
            $seqCol = 0;

            foreach ($cells as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colIdx = $ref !== '' ? self::colIndexFromCellRef($ref) : $seqCol;
                $seqCol = $colIdx + 1;
                if ($colIdx > $maxCol) {
                    $maxCol = $colIdx;
                }

                $type = (string) ($cell['t'] ?? '');
                $styleIdx = (int) ($cell['s'] ?? -1);
                $val = '';

                if ($type === 's') {
                    $sIdx = (int) ($cell->v ?? -1);
                    $val = $sharedStrings[$sIdx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $dom = dom_import_simplexml($cell);
                    if ($dom !== null) {
                        foreach ($dom->getElementsByTagName('t') as $tNode) {
                            $val .= $tNode->textContent;
                        }
                    }
                } elseif ($type === 'b') {
                    $val = ((string) ($cell->v ?? '0')) === '1' ? 'TRUE' : 'FALSE';
                } else {
                    $val = (string) ($cell->v ?? '');
                    if ($val !== '' && isset($dateStyleIds[$styleIdx]) && is_numeric($val)) {
                        $dateCells[$rowZeroIdx][$colIdx] = true;
                    }
                }

                $grid[$rowZeroIdx][$colIdx] = trim($val);
            }
        }

        if (empty($grid)) {
            return ['rows' => [], 'date_cells' => []];
        }

        $maxRow = max(array_keys($grid));
        $normalized = [];
        for ($r = 0; $r <= $maxRow; $r++) {
            $rowArr = [];
            for ($c = 0; $c <= $maxCol; $c++) {
                $rowArr[$c] = $grid[$r][$c] ?? '';
            }
            $normalized[$r] = $rowArr;
        }

        return ['rows' => $normalized, 'date_cells' => $dateCells];
    }

    protected static function colIndexFromCellRef(string $ref): int
    {
        $letters = preg_replace('/[^A-Za-z]/', '', $ref) ?? '';
        $letters = strtoupper($letters);
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }

        return max(0, $index - 1);
    }
}
