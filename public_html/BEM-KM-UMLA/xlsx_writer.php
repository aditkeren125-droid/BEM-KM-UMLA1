<?php
// xlsx_writer.php
// Penulis file Excel (.xlsx) sederhana tanpa library tambahan (butuh ekstensi PHP "zip",
// yang aktif di hampir semua hosting). Mendukung banyak sheet, header tebal, lebar kolom,
// freeze header, dan filter otomatis. Semua sel ditulis sebagai teks atau angka,
// jadi isi seperti "=SUM(A1)" TIDAK dieksekusi sebagai rumus (aman dari formula injection).

if (!class_exists('SimpleXlsx')) {
    class SimpleXlsx
    {
        private array $sheets = [];

        // $rows: array of array. Baris pertama dianggap header.
        public function addSheet(string $nama, array $rows, array $lebar = []): void
        {
            // Nama sheet: maks 31 karakter, tanpa karakter terlarang, harus unik
            $nama = preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $nama);
            $nama = self::potong(trim($nama) !== '' ? trim($nama) : 'Sheet', 31);
            $asli = $nama;
            $i    = 2;
            foreach ($this->sheets as $s) {
                if (strtolower($s['nama']) === strtolower($nama)) {
                    $nama = self::potong($asli, 28) . ' ' . $i++;
                }
            }
            $this->sheets[] = ['nama' => $nama, 'rows' => $rows, 'lebar' => $lebar];
        }

        // Potong string UTF-8 maksimal $n karakter (tanpa butuh ekstensi mbstring)
        private static function potong(string $s, int $n): string
        {
            return preg_match('/^.{0,' . $n . '}/us', $s, $m) ? $m[0] : substr($s, 0, $n);
        }

        private static function kolom(int $i): string
        {
            $s = '';
            for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
                $s = chr(65 + ($i - 1) % 26) . $s;
            }
            return $s;
        }

        private static function xml(string $v): string
        {
            // Buang karakter kontrol yang tidak valid di XML, lalu escape
            $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $v) ?? '';
            return htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        }

        private function sheetXml(array $sheet): string
        {
            $rows  = $sheet['rows'];
            $lebar = $sheet['lebar'];
            $maxK  = 0;
            foreach ($rows as $r) {
                $maxK = max($maxK, count($r));
            }

            $x  = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
            $x .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
            $x .= '<sheetViews><sheetView workbookViewId="0">';
            $x .= '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>';
            $x .= '</sheetView></sheetViews>';

            if ($maxK > 0) {
                $x .= '<cols>';
                for ($c = 0; $c < $maxK; $c++) {
                    $w  = $lebar[$c] ?? 18;
                    $x .= '<col min="' . ($c + 1) . '" max="' . ($c + 1) . '" width="' . (float) $w . '" customWidth="1"/>';
                }
                $x .= '</cols>';
            }

            $x .= '<sheetData>';
            foreach ($rows as $ri => $r) {
                $x .= '<row r="' . ($ri + 1) . '">';
                foreach (array_values($r) as $ci => $v) {
                    $ref   = self::kolom($ci) . ($ri + 1);
                    $style = $ri === 0 ? 1 : 2;
                    if ($v === null || $v === '') {
                        $x .= '<c r="' . $ref . '" s="' . $style . '"/>';
                    } elseif ($ri > 0 && (is_int($v) || is_float($v))) {
                        $x .= '<c r="' . $ref . '" s="' . $style . '"><v>' . $v . '</v></c>';
                    } else {
                        $x .= '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">'
                            . self::xml((string) $v) . '</t></is></c>';
                    }
                }
                $x .= '</row>';
            }
            $x .= '</sheetData>';

            if ($maxK > 0 && count($rows) > 0) {
                $x .= '<autoFilter ref="A1:' . self::kolom($maxK - 1) . count($rows) . '"/>';
            }
            $x .= '</worksheet>';

            return $x;
        }

        // Kirim file ke browser sebagai unduhan
        public function download(string $namaFile): void
        {
            if (!class_exists('ZipArchive')) {
                http_response_code(500);
                exit('Ekstensi PHP "zip" belum aktif di server ini, ekspor Excel tidak bisa dibuat.');
            }
            if (empty($this->sheets)) {
                $this->addSheet('Data', [['Tidak ada data']]);
            }

            $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
            $zip = new ZipArchive();
            if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
                http_response_code(500);
                exit('Gagal membuat file Excel.');
            }

            // [Content_Types].xml
            $ct  = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
            $ct .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
            $ct .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
            $ct .= '<Default Extension="xml" ContentType="application/xml"/>';
            $ct .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
            $ct .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
            foreach ($this->sheets as $i => $s) {
                $ct .= '<Override PartName="/xl/worksheets/sheet' . ($i + 1) . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            }
            $ct .= '</Types>';
            $zip->addFromString('[Content_Types].xml', $ct);

            // _rels/.rels
            $zip->addFromString('_rels/.rels',
                '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                . '</Relationships>');

            // xl/workbook.xml + rels
            $wb  = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
            $wb .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
            $rl  = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
            $rl .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            foreach ($this->sheets as $i => $s) {
                $n   = $i + 1;
                $wb .= '<sheet name="' . self::xml($s['nama']) . '" sheetId="' . $n . '" r:id="rId' . $n . '"/>';
                $rl .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
                $zip->addFromString('xl/worksheets/sheet' . $n . '.xml', $this->sheetXml($s));
            }
            $wb .= '</sheets></workbook>';
            $rl .= '<Relationship Id="rId' . (count($this->sheets) + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
            $rl .= '</Relationships>';
            $zip->addFromString('xl/workbook.xml', $wb);
            $zip->addFromString('xl/_rels/workbook.xml.rels', $rl);

            // xl/styles.xml : 0 = normal, 1 = header (tebal + latar), 2 = isi (wrap, rata atas)
            $zip->addFromString('xl/styles.xml',
                '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font>'
                . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
                . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
                . '<fill><patternFill patternType="solid"><fgColor rgb="FF7F5A05"/><bgColor indexed="64"/></patternFill></fill></fills>'
                . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
                . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                . '<cellXfs count="3">'
                . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
                . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
                . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
                . '</cellXfs>'
                . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
                . '</styleSheet>');

            $zip->close();

            $namaFile = preg_replace('/[^A-Za-z0-9._-]/', '_', $namaFile);
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $namaFile . '"');
            header('Content-Length: ' . filesize($tmp));
            header('Cache-Control: private, max-age=0, no-cache');
            readfile($tmp);
            @unlink($tmp);
            exit;
        }
    }
}
