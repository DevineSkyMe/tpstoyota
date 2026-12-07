<?php

namespace App\Support;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Tiny, dependency-free, security-hardened reader for .xlsx workbooks.
 *
 * Defends against XXE / XML entity expansion (Billion Laughs), ZIP bombs,
 * Zip-Slip / external relationship traversal, and sparse-column OOM attacks.
 */
class XlsxReader
{
    private const MAX_ENTRY_BYTES = 26214400; // 25 MB

    private const MAX_TOTAL_BYTES = 52428800; // 50 MB

    private const MAX_COLUMNS = 100;

    private const MAX_ROWS_PER_SHEET = 20000;

    private const MAX_SHARED_STRINGS = 100000;

    private ZipArchive|ZipReader|null $archive = null;

    private int $totalBytesRead = 0;

    /**
     * @param  bool  $preferNative  Force the pure-PHP reader when false.
     */
    public function __construct(private bool $preferNative = true) {}

    /**
     * @return array<string, array<int, array<int, string>>>
     */
    public function sheets(string $path): array
    {
        $this->totalBytesRead = 0;
        $this->archive = $this->openArchive($path);

        try {
            $shared = $this->sharedStrings();
            $result = [];

            foreach ($this->sheetMap() as $name => $target) {
                $xml = $this->read($target);

                if ($xml === null || $xml === '') {
                    continue;
                }

                $result[$name] = $this->parseSheet($xml, $shared);
            }

            return $result;
        } finally {
            if ($this->archive instanceof ZipArchive) {
                $this->archive->close();
            }

            $this->archive = null;
        }
    }

    private function openArchive(string $path): ZipArchive|ZipReader
    {
        if ($this->preferNative && class_exists(ZipArchive::class)) {
            $zip = new ZipArchive;

            if ($zip->open($path) === true) {
                return $zip;
            }
        }

        return new ZipReader($path);
    }

    private function read(string $name): ?string
    {
        if ($this->archive instanceof ZipArchive) {
            $stat = $this->archive->statName($name);
            if ($stat === false) {
                return null;
            }

            $declaredSize = (int) ($stat['size'] ?? 0);
            if ($declaredSize < 0 || $declaredSize > self::MAX_ENTRY_BYTES) {
                throw new RuntimeException('Ukuran entri XML di dalam file .xlsx melebihi batas aman.');
            }

            $content = $this->archive->getFromName($name, self::MAX_ENTRY_BYTES + 1);
            if ($content === false) {
                return null;
            }

            $actualLen = strlen($content);
            if ($actualLen > self::MAX_ENTRY_BYTES) {
                throw new RuntimeException('Ukuran data XML melebihi batas aman (potensi ZIP bomb).');
            }

            $this->totalBytesRead += $actualLen;
            if ($this->totalBytesRead > self::MAX_TOTAL_BYTES) {
                throw new RuntimeException('Total ukuran isi workbook melebihi batas aman.');
            }

            return $content;
        }

        return $this->archive?->get($name);
    }

    /**
     * @return array<int, string>
     */
    private function sharedStrings(): array
    {
        $xml = $this->read('xl/sharedStrings.xml');

        if ($xml === null || $xml === '') {
            return [];
        }

        $root = $this->loadXml($xml);

        if ($root === null) {
            return [];
        }

        $strings = [];

        foreach ($root->si as $item) {
            if (count($strings) >= self::MAX_SHARED_STRINGS) {
                throw new RuntimeException('Jumlah teks di workbook melebihi batas aman.');
            }

            $strings[] = $this->itemText($item);
        }

        return $strings;
    }

    /**
     * Map every worksheet name to its path inside the archive.
     *
     * @return array<string, string>
     */
    private function sheetMap(): array
    {
        $workbook = $this->read('xl/workbook.xml');
        $rels = $this->read('xl/_rels/workbook.xml.rels');

        if ($workbook === null || $rels === null) {
            throw new RuntimeException('Struktur workbook tidak dikenali. Pastikan file adalah .xlsx yang valid.');
        }

        $workbookXml = $this->loadXml($workbook);
        $relsXml = $this->loadXml($rels);

        if ($workbookXml === null || $relsXml === null) {
            throw new RuntimeException('Struktur workbook tidak dapat dibaca.');
        }

        $targets = [];

        foreach ($relsXml->Relationship as $relationship) {
            // Reject external relationships (SSRF / external file reference).
            if (strtolower((string) ($relationship['TargetMode'] ?? '')) === 'external') {
                continue;
            }

            $targets[(string) $relationship['Id']] = (string) $relationship['Target'];
        }

        $map = [];
        $relationshipNamespace = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

        if (! isset($workbookXml->sheets->sheet)) {
            return $map;
        }

        foreach ($workbookXml->sheets->sheet as $sheet) {
            $relationshipId = (string) $sheet->attributes($relationshipNamespace)['id'];
            $target = $targets[$relationshipId] ?? null;

            if ($target === null || $target === '') {
                continue;
            }

            $target = str_replace('\\', '/', $target);

            // Reject path traversal or scheme-based targets.
            if (str_contains($target, '..') || str_contains($target, "\0") || str_contains($target, '://')) {
                throw new RuntimeException('Target worksheet pada workbook tidak aman.');
            }

            $target = ltrim($target, '/');

            if (! str_starts_with($target, 'xl/')) {
                $target = 'xl/'.$target;
            }

            $map[(string) $sheet['name']] = $target;
        }

        return $map;
    }

    /**
     * @param  array<int, string>  $shared
     * @return array<int, array<int, string>>
     */
    private function parseSheet(string $xml, array $shared): array
    {
        $root = $this->loadXml($xml);

        if ($root === null || ! isset($root->sheetData->row)) {
            return [];
        }

        $rows = [];

        foreach ($root->sheetData->row as $row) {
            if (count($rows) >= self::MAX_ROWS_PER_SHEET) {
                throw new RuntimeException('Jumlah baris pada satu sheet melebihi batas aman (maksimal '.self::MAX_ROWS_PER_SHEET.' baris).');
            }

            $cells = [];

            foreach ($row->c as $cell) {
                $reference = (string) $cell['r'];
                $column = $reference !== '' ? $this->columnIndex($reference) : count($cells);

                // Ignore absurdly wide column references (prevents sparse-array OOM attacks).
                if ($column < 0 || $column >= self::MAX_COLUMNS) {
                    continue;
                }

                $type = (string) $cell['t'];

                $cells[$column] = match ($type) {
                    's' => $shared[(int) $cell->v] ?? '',
                    'inlineStr' => $this->itemText($cell->is),
                    'b' => ((string) $cell->v) === '1' ? 'TRUE' : 'FALSE',
                    default => (string) $cell->v,
                };
            }

            if ($cells === []) {
                continue;
            }

            ksort($cells);
            $max = min(self::MAX_COLUMNS - 1, max(array_keys($cells)));
            $line = [];

            for ($column = 0; $column <= $max; $column++) {
                $line[] = $cells[$column] ?? '';
            }

            $rows[] = $line;
        }

        return $rows;
    }

    private function itemText(?SimpleXMLElement $item): string
    {
        if ($item === null) {
            return '';
        }

        // Plain value: <t>text</t>
        if (isset($item->t)) {
            return (string) $item->t;
        }

        // Rich text runs: <r><t>a</t></r><r><t>b</t></r>
        $text = '';

        if (isset($item->r)) {
            foreach ($item->r as $run) {
                $text .= (string) $run->t;
            }
        }

        return $text;
    }

    private function columnIndex(string $reference): int
    {
        preg_match('/^([A-Za-z]{1,4})/', $reference, $matches);
        $letters = strtoupper($matches[1] ?? 'A');
        $index = 0;

        for ($i = 0, $length = strlen($letters); $i < $length; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }

        return $index - 1;
    }

    private function loadXml(string $xml): ?SimpleXMLElement
    {
        // Reject DOCTYPE / ENTITY declarations to block XXE & Billion Laughs expansion attacks.
        if (preg_match('/<!\s*(DOCTYPE|ENTITY)\b/i', $xml) === 1) {
            throw new RuntimeException('File XML mengandung deklarasi DOCTYPE/ENTITY yang tidak diizinkan (potensi XXE).');
        }

        $previous = libxml_use_internal_errors(true);
        $root = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $root === false ? null : $root;
    }
}
