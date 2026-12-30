<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

class SimpleXlsxWriter
{
    private array $sheets = [];   // [name, path, handle, rows]
    private array $names = [];
    private array $tmpFiles = [];

    private function colLetter(int $i): string
    {
        $s = '';
        $n = $i + 1;
        while ($n > 0) {
            $m = ($n - 1) % 26;
            $s = chr(65 + $m) . $s;
            $n = intdiv($n - $m - 1, 26);
        }
        return $s;
    }

    private function esc($s): string
    {
        $s = (string) $s;
        if (!mb_check_encoding($s, 'UTF-8')) {
            $s = mb_convert_encoding($s, 'UTF-8', 'ISO-8859-1');
        }
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);
        return str_replace(['&', '<', '>', '"'], ['&amp;', '&lt;', '&gt;', '&quot;'], $s);
    }

    public function addSheet(string $name): int
    {
        $name = trim(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $name));
        $name = trim($name, "'");
        if ($name === '') {
            $name = 'Sheet';
        }

        $base = mb_substr($name, 0, 31);
        $final = $base;
        $n = 2;
        while (isset($this->names[strtolower($final)])) {
            $suffix = ' (' . $n . ')';
            $final = mb_substr($base, 0, 31 - strlen($suffix)) . $suffix;
            $n++;
        }
        $this->names[strtolower($final)] = true;

        $path = tempnam(sys_get_temp_dir(), 'xls');
        $this->tmpFiles[] = $path;
        $h = fopen($path, 'wb');
        fwrite($h, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>');

        $this->sheets[] = ['name' => $final, 'path' => $path, 'handle' => $h, 'rows' => 0];

        return count($this->sheets) - 1;
    }

    public function addRow(array $values, bool $bold = false, ?int $idx = null): void
    {
        $idx ??= count($this->sheets) - 1;
        $r = ++$this->sheets[$idx]['rows'];
        $style = $bold ? ' s="1"' : '';
        $xml = '<row r="' . $r . '">';

        foreach (array_values($values) as $i => $v) {
            $ref = $this->colLetter($i) . $r;

            if ($v instanceof \DateTimeInterface) {
                $v = $v->format('H:i:s') === '00:00:00' ? $v->format('Y-m-d') : $v->format('Y-m-d H:i:s');
            } elseif (is_bool($v)) {
                $v = $v ? 1 : 0;
            }

            if ($v === null || $v === '') {
                continue;
            }

            if (is_int($v)) {
                $xml .= '<c r="' . $ref . '"' . $style . '><v>' . $v . '</v></c>';
            } elseif (is_float($v)) {
                if (is_nan($v) || is_infinite($v)) {
                    continue;
                }
                $num = str_replace(',', '.', sprintf('%.15G', $v));
                $xml .= '<c r="' . $ref . '"' . $style . '><v>' . $num . '</v></c>';
            } else {
                $xml .= '<c r="' . $ref . '"' . $style . ' t="inlineStr"><is><t xml:space="preserve">'
                    . $this->esc($v) . '</t></is></c>';
            }
        }

        fwrite($this->sheets[$idx]['handle'], $xml . '</row>');
    }

    public function discard(): void
    {
        foreach ($this->sheets as $sheet) {
            if (is_resource($sheet['handle'])) {
                fclose($sheet['handle']);
            }
        }

        foreach ($this->tmpFiles as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        $this->sheets = [];
        $this->tmpFiles = [];
    }

    /** Menyusun file .xlsx dan mengembalikan path-nya (hapus sendiri setelah dikirim). */
    public function save(): string
    {
        if (!$this->sheets) {
            $this->addRow(['Data Tidak Ditemukan'], false, $this->addSheet('Data'));
        }

        foreach ($this->sheets as $k => $sh) {
            fwrite($sh['handle'], '</sheetData></worksheet>');
            fclose($sh['handle']);
            $this->sheets[$k]['handle'] = null;
        }

        $ns  = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $hdr = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';

        $ct = $hdr . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        $wbSheets = '';
        $wbRels = '';

        foreach ($this->sheets as $i => $sh) {
            $n = $i + 1;
            $ct .= '<Override PartName="/xl/worksheets/sheet' . $n . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $wbSheets .= '<sheet name="' . $this->esc($sh['name']) . '" sheetId="' . $n . '" r:id="rId' . $n . '"/>';
            $wbRels .= '<Relationship Id="rId' . $n . '" Type="' . $rel . '/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
        }
        $ct .= '</Types>';
        $wbRels .= '<Relationship Id="rId' . (count($this->sheets) + 1) . '" Type="' . $rel . '/styles" Target="styles.xml"/>';

        $rootRels = $hdr . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="' . $rel . '/officeDocument" Target="xl/workbook.xml"/></Relationships>';
        $workbook = $hdr . '<workbook xmlns="' . $ns . '" xmlns:r="' . $rel . '"><sheets>' . $wbSheets . '</sheets></workbook>';
        $wbRelsXml = $hdr . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $wbRels . '</Relationships>';
        $styles = $hdr . '<styleSheet xmlns="' . $ns . '">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs></styleSheet>';

        $zipPath = tempnam(sys_get_temp_dir(), 'xlz');
        $zip = new ZipArchive();

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat file zip.');
        }

        $zip->addFromString('[Content_Types].xml', $ct);
        $zip->addFromString('_rels/.rels', $rootRels);
        $zip->addFromString('xl/workbook.xml', $workbook);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRelsXml);
        $zip->addFromString('xl/styles.xml', $styles);
        foreach ($this->sheets as $i => $sh) {
            $zip->addFile($sh['path'], 'xl/worksheets/sheet' . ($i + 1) . '.xml');
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $zip->setCompressionIndex($i, ZipArchive::CM_DEFLATE, 1);
        }        
        $zip->close();

        // File sheet sementara baru boleh dihapus setelah zip ditutup
        foreach ($this->tmpFiles as $f) {
            @unlink($f);
        }
        return $zipPath;
    }
}