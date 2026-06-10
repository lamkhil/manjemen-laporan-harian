<?php

namespace App\Support;

use SimpleXMLElement;
use ZipArchive;

/**
 * Penulis & pembaca .xlsx minimal tanpa dependensi eksternal.
 * - build(): rangkai banyak sheet (nama => baris[]) menjadi biner .xlsx (inlineStr, aman untuk teks).
 * - read():  baca sheet pertama sebuah .xlsx menjadi array baris (resolusi sharedStrings/inlineStr).
 *
 * Dipakai untuk impor/ekspor aktivitas. Cukup untuk data tabular sederhana.
 */
class Xlsx
{
    /**
     * @param  array<string, array<int, array<int, scalar|null>>>  $sheets  ['Nama Sheet' => [[sel, sel], ...]]
     */
    public static function build(array $sheets): string
    {
        if (empty($sheets)) {
            $sheets = ['Sheet1' => []];
        }

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;
        $zip->open($tmp, ZipArchive::OVERWRITE);

        $names = array_keys($sheets);
        $count = count($names);

        $overrides = '';
        for ($i = 1; $i <= $count; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        $zip->addFromString('[Content_Types].xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .$overrides
            .'</Types>');

        $zip->addFromString('_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');

        $sheetsXml = '';
        $relsXml = '';
        for ($i = 1; $i <= $count; $i++) {
            $name = self::sanitizeSheetName($names[$i - 1], $i);
            $sheetsXml .= '<sheet name="'.self::esc($name).'" sheetId="'.$i.'" r:id="rId'.$i.'"/>';
            $relsXml .= '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
        }
        $zip->addFromString('xl/workbook.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$sheetsXml.'</sheets></workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$relsXml
            .'</Relationships>');

        $i = 0;
        foreach ($sheets as $rows) {
            $i++;
            $zip->addFromString('xl/worksheets/sheet'.$i.'.xml', self::sheetXml($rows));
        }

        $zip->close();
        $data = (string) file_get_contents($tmp);
        @unlink($tmp);

        return $data;
    }

    /**
     * Baca sheet pertama menjadi array baris (tiap baris array sel string, rapat dari kolom A).
     *
     * @return array<int, array<int, string>>
     */
    public static function read(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return [];
        }

        // Shared strings (dipakai bila t="s").
        $shared = [];
        $ss = $zip->getFromName('xl/sharedStrings.xml');
        if ($ss !== false) {
            $x = @simplexml_load_string($ss);
            if ($x !== false) {
                foreach ($x->si as $si) {
                    $shared[] = self::nodeText($si);
                }
            }
        }

        // Resolusi sheet pertama via urutan workbook + relationship.
        $sheetPath = 'xl/worksheets/sheet1.xml';
        $wb = $zip->getFromName('xl/workbook.xml');
        $relsRaw = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($wb !== false && $relsRaw !== false) {
            $wbx = @simplexml_load_string($wb);
            $relsx = @simplexml_load_string($relsRaw);
            if ($wbx !== false && $relsx !== false && isset($wbx->sheets->sheet[0])) {
                $ns = $wbx->getNamespaces(true);
                $rns = $ns['r'] ?? 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
                $attrs = $wbx->sheets->sheet[0]->attributes($rns);
                $rid = (string) ($attrs['id'] ?? '');
                foreach ($relsx->Relationship as $rel) {
                    if ((string) $rel['Id'] === $rid) {
                        $t = ltrim((string) $rel['Target'], '/');
                        $sheetPath = str_starts_with($t, 'xl/') ? $t : 'xl/'.$t;
                        break;
                    }
                }
            }
        }

        $sheetRaw = $zip->getFromName($sheetPath);
        $zip->close();
        if ($sheetRaw === false) {
            return [];
        }

        $sx = @simplexml_load_string($sheetRaw);
        if ($sx === false || ! isset($sx->sheetData)) {
            return [];
        }

        $rows = [];
        foreach ($sx->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $ref = (string) $c['r'];
                $col = self::colIndex(preg_replace('/[0-9]+/', '', $ref) ?: 'A');
                $t = (string) $c['t'];
                if ($t === 's') {
                    $val = $shared[(int) $c->v] ?? '';
                } elseif ($t === 'inlineStr') {
                    $val = self::nodeText($c->is);
                } else {
                    $val = (string) $c->v;
                }
                $cells[$col - 1] = trim($val);
            }
            if ($cells) {
                $max = max(array_keys($cells));
                $dense = [];
                for ($i = 0; $i <= $max; $i++) {
                    $dense[$i] = $cells[$i] ?? '';
                }
                $rows[] = $dense;
            } else {
                $rows[] = [];
            }
        }

        return $rows;
    }

    /** @param  array<int, array<int, scalar|null>>  $rows */
    protected static function sheetXml(array $rows): string
    {
        $body = '';
        $r = 0;
        foreach ($rows as $row) {
            $r++;
            $cells = '';
            $c = 0;
            foreach ((array) $row as $val) {
                $c++;
                if ($val === null || $val === '') {
                    continue;
                }
                $ref = self::colLetter($c).$r;
                if (is_int($val) || is_float($val)) {
                    $cells .= '<c r="'.$ref.'"><v>'.$val.'</v></c>';
                } else {
                    $cells .= '<c r="'.$ref.'" t="inlineStr"><is><t xml:space="preserve">'.self::esc((string) $val).'</t></is></c>';
                }
            }
            $body .= '<row r="'.$r.'">'.$cells.'</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetData>'.$body.'</sheetData></worksheet>';
    }

    /** Gabungkan teks dari node <si>/<is> (mendukung rich-text runs <r><t>). */
    protected static function nodeText(SimpleXMLElement $node): string
    {
        $out = '';
        if (isset($node->t)) {
            $out .= (string) $node->t;
        }
        if (isset($node->r)) {
            foreach ($node->r as $run) {
                $out .= (string) $run->t;
            }
        }

        return $out;
    }

    protected static function colLetter(int $n): string
    {
        $s = '';
        while ($n > 0) {
            $m = ($n - 1) % 26;
            $s = chr(65 + $m).$s;
            $n = intdiv($n - 1, 26);
        }

        return $s;
    }

    protected static function colIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $n = 0;
        for ($i = 0, $len = strlen($letters); $i < $len; $i++) {
            $n = $n * 26 + (ord($letters[$i]) - 64);
        }

        return max(1, $n);
    }

    protected static function sanitizeSheetName(string $name, int $i): string
    {
        $name = str_replace(['[', ']', ':', '*', '?', '/', '\\'], ' ', $name);
        $name = trim(mb_substr($name, 0, 31));

        return $name !== '' ? $name : 'Sheet'.$i;
    }

    protected static function esc(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
