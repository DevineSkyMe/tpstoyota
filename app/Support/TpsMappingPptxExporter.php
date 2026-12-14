<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

/**
 * Generates a native, editable Microsoft PowerPoint (.pptx) presentation
 * modeled directly after Toyota's "Maping TPS KP Utilization All Shop.pptx":
 * - Official gray top header banner ("MAPPING OF TPS KEY PERSON") + TOYOTA logo
 * - Slide 1: All-Shop Executive Summary (stacked bar chart across shops + KPI summary table)
 * - Detail Slides: One slide per Shop (grouped into PowerPoint Sections by Division),
 *   containing the native editable Stacked Column Chart (Total / Lv. 3 / Lv. 4) with
 *   synced embedded Excel worksheet + formatted 10-column Utilization table
 *   (NO, NOREG, NAMA, SHOP, USIA, PENSIUN, TPS Lv, HITOZUKURI, MONOZUKURI, DETAIL EXPLANATION).
 */
class TpsMappingPptxExporter
{
    private const NS_A = 'http://schemas.openxmlformats.org/drawingml/2006/main';

    private const NS_P = 'http://schemas.openxmlformats.org/presentationml/2006/main';

    private const NS_R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    private const NS_C = 'http://schemas.openxmlformats.org/drawingml/2006/chart';

    private const NS_CT = 'http://schemas.openxmlformats.org/package/2006/content-types';

    private const NS_REL = 'http://schemas.openxmlformats.org/package/2006/relationships';

    private const NS_P14 = 'http://schemas.microsoft.com/office/powerpoint/2010/main';

    private const NS_X = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const FIRST_SLIDE_MAX_ROWS = 9;

    private const CONT_SLIDE_MAX_ROWS = 14;

    private const SUMMARY_MAX_ROWS = 11;

    /**
     * Build a temporary .pptx file from the TpsMappingBuilder dataset and return its path.
     *
     * @param  array<string, mixed>  $mapping
     */
    public function generate(array $mapping): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP extension ext-zip (ZipArchive) diperlukan untuk export PowerPoint (.pptx).');
        }

        $templatePath = resource_path('templates/tps_mapping_template.pptx');
        if (! is_file($templatePath)) {
            throw new RuntimeException('Template PowerPoint tidak ditemukan: '.$templatePath);
        }

        $tmpDir = storage_path('app/private/tmp');
        if (! is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $outputPath = $tmpDir.DIRECTORY_SEPARATOR.'tps-mapping-'.bin2hex(random_bytes(8)).'.pptx';
        if (! copy($templatePath, $outputPath)) {
            throw new RuntimeException('Gagal menyiapkan file sementara PowerPoint.');
        }

        $zip = new ZipArchive;
        if ($zip->open($outputPath) !== true) {
            @unlink($outputPath);
            throw new RuntimeException('Gagal membuka arsip template PowerPoint.');
        }

        try {
            $baseSlideXml = (string) $zip->getFromName('ppt/slides/slide1.xml');
            $baseChartXml = (string) $zip->getFromName('ppt/charts/chart1.xml');
            $presXml = (string) $zip->getFromName('ppt/presentation.xml');
            $presRelsXml = (string) $zip->getFromName('ppt/_rels/presentation.xml.rels');
            $contentTypesXml = (string) $zip->getFromName('[Content_Types].xml');

            // Remove the single blueprint slide/chart/embedding; we write clean numbered parts 1..N.
            foreach ([
                'ppt/slides/slide1.xml',
                'ppt/slides/_rels/slide1.xml.rels',
                'ppt/charts/chart1.xml',
                'ppt/charts/_rels/chart1.xml.rels',
                'ppt/embeddings/Microsoft_Excel_Worksheet1.xlsx',
            ] as $oldPart) {
                $zip->deleteName($oldPart);
            }

            /** @var array<int, array<string, mixed>> $shops */
            $shops = $mapping['shops'] ?? [];
            /** @var array<string, mixed> $summary */
            $summary = $mapping['summary'] ?? [];

            $slideIndex = 0;
            $chartIndex = 0;
            $slideEntries = []; // [['slide_num' => int, 'slide_id' => int, 'rel_id' => string, 'section' => string]]
            $chartParts = [];   // ['/ppt/charts/chart{k}.xml', ...]

            // 1. Executive Summary Slide(s) when multiple shops are included.
            if (count($shops) > 1) {
                $shopChunks = array_chunk($shops, self::SUMMARY_MAX_ROWS);
                $chunkTotal = count($shopChunks);

                foreach ($shopChunks as $cIdx => $chunk) {
                    $slideIndex++;
                    $isFirstSummary = $cIdx === 0;
                    $chartNum = null;

                    if ($isFirstSummary) {
                        $chartIndex++;
                        $chartNum = $chartIndex;
                        $chartXml = $this->buildAllShopSummaryChartXml($shops);
                        $xlsxBin = $this->buildMultiShopXlsx($shops);
                        $this->writeChartAndEmbedding($zip, $chartNum, $chartXml, $xlsxBin);
                        $chartParts[] = "/ppt/charts/chart{$chartNum}.xml";
                    }

                    $title = $chunkTotal > 1
                        ? sprintf('ALL SHOP SUMMARY (%d/%d)', $cIdx + 1, $chunkTotal)
                        : 'ALL SHOP SUMMARY';

                    $slideXml = $this->buildSummarySlideXml(
                        $baseSlideXml,
                        $title,
                        $chunk,
                        $summary,
                        $cIdx * self::SUMMARY_MAX_ROWS,
                        $isFirstSummary,
                        $cIdx === $chunkTotal - 1
                    );

                    $this->writeSlideAndRels($zip, $slideIndex, $slideXml, $chartNum);
                    $slideEntries[] = [
                        'slide_num' => $slideIndex,
                        'slide_id' => 255 + $slideIndex,
                        'rel_id' => 'rId'.(100 + $slideIndex),
                        'section' => 'SUMMARY',
                    ];
                }
            }

            // 2. Detail Slides per Shop (matching Toyota's exact slide2.xml blueprint).
            foreach ($shops as $shop) {
                $rows = $shop['rows'] ?? [];
                $firstRows = array_slice($rows, 0, self::FIRST_SLIDE_MAX_ROWS);
                $remaining = array_slice($rows, self::FIRST_SLIDE_MAX_ROWS);
                $contChunks = $remaining !== [] ? array_chunk($remaining, self::CONT_SLIDE_MAX_ROWS) : [];
                $totalPages = 1 + count($contChunks);

                // First slide for this shop (with native Waterfall Stacked Column Chart).
                $slideIndex++;
                $chartIndex++;
                $chartNum = $chartIndex;

                $chartXml = $this->buildShopChartXml($baseChartXml, (int) $shop['lv3'], (int) $shop['lv4']);
                $xlsxBin = $this->buildShopXlsx((string) $shop['title'], (int) $shop['lv3'], (int) $shop['lv4']);
                $this->writeChartAndEmbedding($zip, $chartNum, $chartXml, $xlsxBin);
                $chartParts[] = "/ppt/charts/chart{$chartNum}.xml";

                $pageTitle = $totalPages > 1
                    ? sprintf('%s (1/%d)', $shop['title'], $totalPages)
                    : (string) $shop['title'];

                $slideXml = $this->buildShopSlideXml($baseSlideXml, $pageTitle, $shop, $firstRows, true);
                $this->writeSlideAndRels($zip, $slideIndex, $slideXml, $chartNum);
                $slideEntries[] = [
                    'slide_num' => $slideIndex,
                    'slide_id' => 255 + $slideIndex,
                    'rel_id' => 'rId'.(100 + $slideIndex),
                    'section' => (string) ($shop['division'] ?: 'ALL SHOP'),
                ];

                // Continuation slides if a shop has more than FIRST_SLIDE_MAX_ROWS personnel.
                foreach ($contChunks as $pIdx => $chunkRows) {
                    $slideIndex++;
                    $contTitle = sprintf('%s (%d/%d)', $shop['title'], $pIdx + 2, $totalPages);
                    $contXml = $this->buildShopSlideXml($baseSlideXml, $contTitle, $shop, $chunkRows, false);
                    $this->writeSlideAndRels($zip, $slideIndex, $contXml, null);
                    $slideEntries[] = [
                        'slide_num' => $slideIndex,
                        'slide_id' => 255 + $slideIndex,
                        'rel_id' => 'rId'.(100 + $slideIndex),
                        'section' => (string) ($shop['division'] ?: 'ALL SHOP'),
                    ];
                }
            }

            // Fallback slide if current filters returned zero rows.
            if ($slideEntries === []) {
                $slideIndex = 1;
                $emptyShop = [
                    'title' => 'TIDAK ADA DATA SESUAI FILTER',
                    'division' => 'ALL SHOP',
                    'lv3' => 0,
                    'lv4' => 0,
                    'total' => 0,
                    'ongoing_kp3' => 0,
                    'hito_ok' => 0,
                    'mono_ok' => 0,
                    'total_with_ongoing' => 0,
                    'utilization_pct' => 0,
                ];
                $slideXml = $this->buildShopSlideXml($baseSlideXml, $emptyShop['title'], $emptyShop, [], false);
                $this->writeSlideAndRels($zip, 1, $slideXml, null);
                $slideEntries[] = [
                    'slide_num' => 1,
                    'slide_id' => 256,
                    'rel_id' => 'rId101',
                    'section' => 'MAPPING',
                ];
            }

            // 3. Rewrite presentation.xml, presentation.xml.rels, [Content_Types].xml, and docProps/app.xml.
            $zip->addFromString('ppt/presentation.xml', $this->buildPresentationXml($presXml, $slideEntries));
            $zip->addFromString('ppt/_rels/presentation.xml.rels', $this->buildPresentationRelsXml($presRelsXml, $slideEntries));
            $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml($contentTypesXml, $slideEntries, $chartParts));
            $zip->addFromString('docProps/app.xml', $this->buildAppPropsXml(count($slideEntries)));
            $zip->addFromString('docProps/core.xml', $this->buildCorePropsXml());

            $zip->close();

            return $outputPath;
        } catch (\Throwable $e) {
            $zip->close();
            @unlink($outputPath);
            throw $e;
        }
    }

    /**
     * Write a slide XML and its corresponding .rels file.
     */
    private function writeSlideAndRels(ZipArchive $zip, int $slideNum, string $slideXml, ?int $chartNum): void
    {
        $zip->addFromString("ppt/slides/slide{$slideNum}.xml", $slideXml);

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="'.self::NS_REL.'">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/slideLayout" Target="../slideLayouts/slideLayout1.xml"/>'
            .'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/image1.png"/>';

        if ($chartNum !== null) {
            $rels .= '<Relationship Id="rId4" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/chart" Target="../charts/chart'.$chartNum.'.xml"/>';
        }

        $rels .= '</Relationships>';

        $zip->addFromString("ppt/slides/_rels/slide{$slideNum}.xml.rels", $rels);
    }

    /**
     * Write a chart XML, its .rels file, and its dedicated embedded .xlsx file.
     */
    private function writeChartAndEmbedding(ZipArchive $zip, int $chartNum, string $chartXml, string $xlsxBin): void
    {
        $zip->addFromString("ppt/charts/chart{$chartNum}.xml", $chartXml);
        $zip->addFromString("ppt/embeddings/chart_data_{$chartNum}.xlsx", $xlsxBin);

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="'.self::NS_REL.'">'
            .'<Relationship Id="rId1" Type="http://schemas.microsoft.com/office/2011/relationships/chartStyle" Target="style1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.microsoft.com/office/2011/relationships/chartColorStyle" Target="colors1.xml"/>'
            .'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/package" Target="../embeddings/chart_data_'.$chartNum.'.xlsx"/>'
            .'</Relationships>';

        $zip->addFromString("ppt/charts/_rels/chart{$chartNum}.xml.rels", $rels);
    }

    /**
     * Build one Shop detail slide XML from the clean Toyota blueprint slide.
     *
     * @param  array<string, mixed>  $shop
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function buildShopSlideXml(string $baseSlideXml, string $title, array $shop, array $rows, bool $includeChart): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->loadXML($baseSlideXml);
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('a', self::NS_A);
        $xp->registerNamespace('p', self::NS_P);
        $xp->registerNamespace('c', self::NS_C);

        // 1. Update shop title placeholder.
        foreach ($xp->query('//p:sp//a:t') as $t) {
            if (trim($t->textContent) === '{{SHOP_TITLE}}') {
                $t->textContent = $this->cleanXmlText($title);
            }
        }

        // Add subtle KPI badge text on the right side of the Shop Title row (Division, Hito OK, Mono OK).
        $spTree = $xp->query('//p:spTree')->item(0);
        if ($spTree instanceof DOMElement) {
            $metaText = sprintf(
                'DIVISI: %s   |   KP 3: %d   |   KP 4: %d   |   ON GOING: %d   |   HITO OK: %d/%d   |   MONO OK: %d/%d (%d%%)',
                $shop['division'] ?? '-',
                (int) ($shop['lv3'] ?? 0),
                (int) ($shop['lv4'] ?? 0),
                (int) ($shop['ongoing_kp3'] ?? 0),
                (int) ($shop['hito_ok'] ?? 0),
                (int) ($shop['total_with_ongoing'] ?? 0),
                (int) ($shop['mono_ok'] ?? 0),
                (int) ($shop['total_with_ongoing'] ?? 0),
                (int) ($shop['utilization_pct'] ?? 0)
            );
            $spTree->appendChild($this->createMetaTextBox($dom, $metaText));
        }

        // 2. Remove chart frame on continuation slides and move table up cleanly.
        if (! $includeChart) {
            foreach ($xp->query('//p:graphicFrame[.//c:chart]') as $chartFrame) {
                $chartFrame->parentNode?->removeChild($chartFrame);
            }

            $tblXfrm = $xp->query('//p:graphicFrame[.//a:tbl]/p:xfrm')->item(0);
            if ($tblXfrm instanceof DOMElement) {
                $off = $xp->query('./a:off', $tblXfrm)->item(0);
                $ext = $xp->query('./a:ext', $tblXfrm)->item(0);
                if ($off instanceof DOMElement) {
                    $off->setAttribute('y', '980000');
                }
                if ($ext instanceof DOMElement) {
                    $ext->setAttribute('cy', '5680000');
                }
            }
        }

        // 3. Populate data rows into the 10-column Toyota table.
        $tbl = $xp->query('//a:tbl')->item(0);
        if ($tbl instanceof DOMElement) {
            $rowCount = count($rows);
            $availHeight = $includeChart ? 3050000 : 5080000;
            $rowHeight = $rowCount > 0 ? min(540000, max(285000, (int) floor($availHeight / $rowCount))) : 420000;
            $fontSize = $rowCount >= 8 ? 950 : 1050; // 9.5pt or 10.5pt Arial

            if ($rows === []) {
                $tbl->appendChild($this->createEmptyNoticeRow($dom, 10, 'Belum ada data Key Person pada shop / filter ini.'));
            } else {
                foreach ($rows as $row) {
                    $tbl->appendChild($this->createShopDataRow($dom, $row, $rowHeight, $fontSize));
                }
            }
        }

        return (string) $dom->saveXML();
    }

    /**
     * Build the Executive All-Shop Summary Slide XML (Slide 1).
     *
     * @param  array<int, array<string, mixed>>  $shopChunk
     * @param  array<string, mixed>  $summary
     */
    private function buildSummarySlideXml(
        string $baseSlideXml,
        string $title,
        array $shopChunk,
        array $summary,
        int $startOffset,
        bool $includeChart,
        bool $includeTotalRow
    ): string {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->loadXML($baseSlideXml);
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('a', self::NS_A);
        $xp->registerNamespace('p', self::NS_P);
        $xp->registerNamespace('c', self::NS_C);

        foreach ($xp->query('//p:sp//a:t') as $t) {
            if (trim($t->textContent) === '{{SHOP_TITLE}}') {
                $t->textContent = $this->cleanXmlText($title);
            }
        }

        $spTree = $xp->query('//p:spTree')->item(0);
        if ($spTree instanceof DOMElement) {
            $metaText = sprintf(
                'TOTAL SHOP: %d   |   CERTIFIED KP: %d (KP 3: %d, KP 4: %d)   |   ON GOING KP3: %d   |   UTILIZATION: %d%%   |   UPDATED: %s',
                (int) ($summary['shops_count'] ?? 0),
                (int) ($summary['total_kp'] ?? 0),
                (int) ($summary['lv3'] ?? 0),
                (int) ($summary['lv4'] ?? 0),
                (int) ($summary['ongoing_kp3'] ?? 0),
                (int) ($summary['utilization_pct'] ?? 0),
                (string) ($summary['generated_at'] ?? now()->format('d M Y'))
            );
            $spTree->appendChild($this->createMetaTextBox($dom, $metaText));
        }

        if (! $includeChart) {
            foreach ($xp->query('//p:graphicFrame[.//c:chart]') as $chartFrame) {
                $chartFrame->parentNode?->removeChild($chartFrame);
            }
        }

        $tblFrame = $xp->query('//p:graphicFrame[.//a:tbl]')->item(0);
        if ($tblFrame instanceof DOMElement) {
            $xfrm = $xp->query('./p:xfrm', $tblFrame)->item(0);
            if ($xfrm instanceof DOMElement && ! $includeChart) {
                $off = $xp->query('./a:off', $xfrm)->item(0);
                $ext = $xp->query('./a:ext', $xfrm)->item(0);
                if ($off instanceof DOMElement) {
                    $off->setAttribute('y', '980000');
                }
                if ($ext instanceof DOMElement) {
                    $ext->setAttribute('cy', '5680000');
                }
            }
        }

        $tbl = $xp->query('//a:tbl')->item(0);
        if ($tbl instanceof DOMElement) {
            // Rebuild table grid & headers specifically for the All-Shop Summary table (10 columns).
            foreach (iterator_to_array($tbl->childNodes) as $child) {
                if ($child instanceof DOMElement && in_array($child->localName, ['tblGrid', 'tr'], true)) {
                    $tbl->removeChild($child);
                }
            }

            $colWidths = [460000, 1100000, 3150000, 880000, 880000, 1020000, 1120000, 1120000, 1120000, 1254338];
            $grid = $dom->createElementNS(self::NS_A, 'a:tblGrid');
            foreach ($colWidths as $w) {
                $col = $dom->createElementNS(self::NS_A, 'a:gridCol');
                $col->setAttribute('w', (string) $w);
                $grid->appendChild($col);
            }
            $tbl->appendChild($grid);

            $headers = ['NO', 'DIVISI', 'SHOP / DEPARTMENT', 'KP 3', 'KP 4', 'TOTAL KP', 'ON GOING', 'HITO OK', 'MONO OK', 'UTILIZATION'];
            $hdrRow = $dom->createElementNS(self::NS_A, 'a:tr');
            $hdrRow->setAttribute('h', '330000');
            foreach ($headers as $hText) {
                $hdrRow->appendChild($this->createTableCell($dom, [$hText], 'ctr', true, 1000, '44546A', 'FFFFFF'));
            }
            $tbl->appendChild($hdrRow);

            $totalLines = count($shopChunk) + ($includeTotalRow ? 1 : 0);
            $availH = $includeChart ? 3200000 : 5150000;
            $rowH = $totalLines > 0 ? min(320000, max(235000, (int) floor($availH / $totalLines))) : 300000;

            foreach ($shopChunk as $idx => $shop) {
                $tr = $dom->createElementNS(self::NS_A, 'a:tr');
                $tr->setAttribute('h', (string) $rowH);
                $bg = $idx % 2 === 1 ? 'F8FAFC' : 'FFFFFF';
                $utilPct = (int) ($shop['utilization_pct'] ?? 0);
                $utilBg = $utilPct >= 75 ? 'DCFCE7' : ($utilPct >= 40 ? 'FEF3C7' : 'FEE2E2');
                $utilColor = $utilPct >= 75 ? '166534' : ($utilPct >= 40 ? '92400E' : '991B1B');

                $tr->appendChild($this->createTableCell($dom, [(string) ($startOffset + $idx + 1)], 'ctr', false, 950, $bg, '0F172A'));
                $tr->appendChild($this->createTableCell($dom, [(string) $shop['division']], 'ctr', true, 950, $bg, '334155'));
                $tr->appendChild($this->createTableCell($dom, [(string) $shop['title']], 'l', true, 950, $bg, '0F172A'));
                $tr->appendChild($this->createTableCell($dom, [(string) $shop['lv3']], 'ctr', false, 950, $bg, '1D4ED8'));
                $tr->appendChild($this->createTableCell($dom, [(string) $shop['lv4']], 'ctr', false, 950, $bg, 'C2410C'));
                $tr->appendChild($this->createTableCell($dom, [(string) $shop['total']], 'ctr', true, 1000, $bg, '0F172A'));
                $tr->appendChild($this->createTableCell($dom, [(string) $shop['ongoing_kp3']], 'ctr', false, 950, (int) $shop['ongoing_kp3'] > 0 ? 'FFF2CC' : $bg, '92400E'));
                $tr->appendChild($this->createTableCell($dom, [$shop['hito_ok'].'/'.$shop['total_with_ongoing']], 'ctr', false, 950, $bg, '15803D'));
                $tr->appendChild($this->createTableCell($dom, [$shop['mono_ok'].'/'.$shop['total_with_ongoing']], 'ctr', false, 950, $bg, '15803D'));
                $tr->appendChild($this->createTableCell($dom, [$utilPct.'%'], 'ctr', true, 950, $utilBg, $utilColor));
                $tbl->appendChild($tr);
            }

            if ($includeTotalRow) {
                $tot = $dom->createElementNS(self::NS_A, 'a:tr');
                $tot->setAttribute('h', (string) max(290000, $rowH));
                $totBg = 'E2E8F0';
                $tot->appendChild($this->createTableCell($dom, [''], 'ctr', true, 1000, $totBg, '0F172A'));
                $tot->appendChild($this->createTableCell($dom, ['TOTAL'], 'ctr', true, 1000, $totBg, '0F172A'));
                $tot->appendChild($this->createTableCell($dom, [($summary['shops_count'] ?? 0).' SHOP'], 'l', true, 1000, $totBg, '0F172A'));
                $tot->appendChild($this->createTableCell($dom, [(string) ($summary['lv3'] ?? 0)], 'ctr', true, 1000, $totBg, '1D4ED8'));
                $tot->appendChild($this->createTableCell($dom, [(string) ($summary['lv4'] ?? 0)], 'ctr', true, 1000, $totBg, 'C2410C'));
                $tot->appendChild($this->createTableCell($dom, [(string) ($summary['total_kp'] ?? 0)], 'ctr', true, 1050, $totBg, '0F172A'));
                $tot->appendChild($this->createTableCell($dom, [(string) ($summary['ongoing_kp3'] ?? 0)], 'ctr', true, 1000, 'FFF2CC', '92400E'));
                $tot->appendChild($this->createTableCell($dom, [($summary['hito_ok'] ?? 0).'/'.($summary['total_members'] ?? 0)], 'ctr', true, 1000, $totBg, '15803D'));
                $tot->appendChild($this->createTableCell($dom, [($summary['mono_ok'] ?? 0).'/'.($summary['total_members'] ?? 0)], 'ctr', true, 1000, $totBg, '15803D'));
                $tot->appendChild($this->createTableCell($dom, [($summary['utilization_pct'] ?? 0).'%'], 'ctr', true, 1050, 'DBEAFE', '1E40AF'));
                $tbl->appendChild($tot);
            }
        }

        return (string) $dom->saveXML();
    }

    /**
     * Build one data row for a Shop Detail slide matching Toyota's exact 10 columns.
     *
     * @param  array<string, mixed>  $row
     */
    private function createShopDataRow(DOMDocument $dom, array $row, int $height, int $fontSize): DOMElement
    {
        $tr = $dom->createElementNS(self::NS_A, 'a:tr');
        $tr->setAttribute('h', (string) $height);

        $isOngoing = ($row['level_code'] ?? '') === 'ONGOING_KP3';
        $rowBg = $isOngoing ? 'FFF2CC' : 'FFFFFF';

        $hitoOk = ! empty($row['hito_ok']);
        $monoOk = ! empty($row['mono_ok']);

        $hitoBg = $hitoOk ? ($isOngoing ? 'E7F6D5' : 'DCFCE7') : $rowBg;
        $monoBg = $monoOk ? ($isOngoing ? 'E7F6D5' : 'DCFCE7') : $rowBg;

        $detailLines = $row['detail_lines'] ?? [];
        if ($detailLines === []) {
            $detailLines = ['-'];
        }

        $tr->appendChild($this->createTableCell($dom, [(string) ($row['no'] ?? '')], 'ctr', false, $fontSize, $rowBg, '000000'));
        $tr->appendChild($this->createTableCell($dom, [(string) ($row['noreg'] ?? '')], 'ctr', false, $fontSize, $rowBg, '000000'));
        $tr->appendChild($this->createTableCell($dom, [(string) ($row['name'] ?? '')], 'l', true, $fontSize, $rowBg, '000000'));
        $tr->appendChild($this->createTableCell($dom, [(string) ($row['shop_short'] ?? '')], 'ctr', false, $fontSize, $rowBg, '000000'));
        $tr->appendChild($this->createTableCell($dom, [$row['age'] !== null ? (string) $row['age'] : ''], 'ctr', false, $fontSize, $rowBg, '000000'));
        $tr->appendChild($this->createTableCell($dom, [$row['retirement_year'] !== null ? (string) $row['retirement_year'] : ''], 'ctr', false, $fontSize, $rowBg, ! empty($row['is_retiring_soon']) ? 'B91C1C' : '000000'));
        $tr->appendChild($this->createTableCell($dom, [(string) ($row['level_label'] ?? '')], 'ctr', $row['level_code'] === 'KP4', $fontSize, $rowBg, $row['level_code'] === 'KP4' ? 'C2410C' : '000000'));
        $tr->appendChild($this->createTableCell($dom, [$hitoOk ? 'OK' : '-'], 'ctr', $hitoOk, $fontSize, $hitoBg, $hitoOk ? '15803D' : '94A3B8'));
        $tr->appendChild($this->createTableCell($dom, [$monoOk ? 'OK' : '-'], 'ctr', $monoOk, $fontSize, $monoBg, $monoOk ? '15803D' : '94A3B8'));
        $tr->appendChild($this->createTableCell($dom, $detailLines, 'l', false, max(850, $fontSize - 100), $rowBg, '000000'));

        return $tr;
    }

    /**
     * Create a single formatted table cell with explicit thin borders and multi-line text support.
     *
     * @param  array<int, string>  $lines
     */
    private function createTableCell(
        DOMDocument $dom,
        array $lines,
        string $align,
        bool $bold,
        int $fontSize,
        string $bgHex,
        string $textHex
    ): DOMElement {
        $tc = $dom->createElementNS(self::NS_A, 'a:tc');

        $txBody = $dom->createElementNS(self::NS_A, 'a:txBody');
        $bodyPr = $dom->createElementNS(self::NS_A, 'a:bodyPr');
        $txBody->appendChild($bodyPr);
        $txBody->appendChild($dom->createElementNS(self::NS_A, 'a:lstStyle'));

        if ($lines === []) {
            $lines = [''];
        }

        foreach ($lines as $line) {
            $p = $dom->createElementNS(self::NS_A, 'a:p');
            $pPr = $dom->createElementNS(self::NS_A, 'a:pPr');
            $pPr->setAttribute('algn', $align);
            $pPr->setAttribute('fontAlgn', 'ctr');
            $pPr->appendChild($dom->createElementNS(self::NS_A, 'a:buNone'));
            $p->appendChild($pPr);

            $clean = $this->cleanXmlText($line);
            if ($clean !== '') {
                $r = $dom->createElementNS(self::NS_A, 'a:r');
                $rPr = $this->createRunProps($dom, $fontSize, $bold, $textHex);
                $r->appendChild($rPr);
                $t = $dom->createElementNS(self::NS_A, 'a:t');
                $t->appendChild($dom->createTextNode($clean));
                $r->appendChild($t);
                $p->appendChild($r);
            } else {
                $endRPr = $dom->createElementNS(self::NS_A, 'a:endParaRPr');
                $endRPr->setAttribute('lang', 'en-ID');
                $endRPr->setAttribute('sz', (string) $fontSize);
                $p->appendChild($endRPr);
            }

            $txBody->appendChild($p);
        }

        $tc->appendChild($txBody);

        $tcPr = $dom->createElementNS(self::NS_A, 'a:tcPr');
        $tcPr->setAttribute('marL', '45720');
        $tcPr->setAttribute('marR', '45720');
        $tcPr->setAttribute('marT', '22860');
        $tcPr->setAttribute('marB', '22860');
        $tcPr->setAttribute('anchor', 'ctr');

        foreach (['lnL', 'lnR', 'lnT', 'lnB'] as $borderTag) {
            $ln = $dom->createElementNS(self::NS_A, 'a:'.$borderTag);
            $ln->setAttribute('w', '6350');
            $lnFill = $dom->createElementNS(self::NS_A, 'a:solidFill');
            $lnClr = $dom->createElementNS(self::NS_A, 'a:srgbClr');
            $lnClr->setAttribute('val', 'CBD5E1');
            $lnFill->appendChild($lnClr);
            $ln->appendChild($lnFill);
            $tcPr->appendChild($ln);
        }

        $solidFill = $dom->createElementNS(self::NS_A, 'a:solidFill');
        $srgb = $dom->createElementNS(self::NS_A, 'a:srgbClr');
        $srgb->setAttribute('val', $bgHex);
        $solidFill->appendChild($srgb);
        $tcPr->appendChild($solidFill);

        $tc->appendChild($tcPr);

        return $tc;
    }

    private function createRunProps(DOMDocument $dom, int $fontSize, bool $bold, string $textHex): DOMElement
    {
        $rPr = $dom->createElementNS(self::NS_A, 'a:rPr');
        $rPr->setAttribute('lang', 'en-ID');
        $rPr->setAttribute('sz', (string) $fontSize);
        $rPr->setAttribute('b', $bold ? '1' : '0');
        $rPr->setAttribute('dirty', '0');

        $fill = $dom->createElementNS(self::NS_A, 'a:solidFill');
        $clr = $dom->createElementNS(self::NS_A, 'a:srgbClr');
        $clr->setAttribute('val', $textHex);
        $fill->appendChild($clr);
        $rPr->appendChild($fill);

        $latin = $dom->createElementNS(self::NS_A, 'a:latin');
        $latin->setAttribute('typeface', 'Arial');
        $rPr->appendChild($latin);

        return $rPr;
    }

    /**
     * Create a right-aligned subtitle/KPI metadata box beside the Shop title.
     */
    private function createMetaTextBox(DOMDocument $dom, string $text): DOMElement
    {
        $sp = $dom->createElementNS(self::NS_P, 'p:sp');

        $nvSpPr = $dom->createElementNS(self::NS_P, 'p:nvSpPr');
        $cNvPr = $dom->createElementNS(self::NS_P, 'p:cNvPr');
        $cNvPr->setAttribute('id', '99');
        $cNvPr->setAttribute('name', 'ShopMetaBadge');
        $nvSpPr->appendChild($cNvPr);
        $nvSpPr->appendChild($dom->createElementNS(self::NS_P, 'p:cNvSpPr'));
        $nvSpPr->appendChild($dom->createElementNS(self::NS_P, 'p:nvPr'));
        $sp->appendChild($nvSpPr);

        $spPr = $dom->createElementNS(self::NS_P, 'p:spPr');
        $xfrm = $dom->createElementNS(self::NS_A, 'a:xfrm');
        $off = $dom->createElementNS(self::NS_A, 'a:off');
        $off->setAttribute('x', '5400000');
        $off->setAttribute('y', '520000');
        $ext = $dom->createElementNS(self::NS_A, 'a:ext');
        $ext->setAttribute('cx', '6710000');
        $ext->setAttribute('cy', '300000');
        $xfrm->appendChild($off);
        $xfrm->appendChild($ext);
        $spPr->appendChild($xfrm);
        $prstGeom = $dom->createElementNS(self::NS_A, 'a:prstGeom');
        $prstGeom->setAttribute('prst', 'rect');
        $prstGeom->appendChild($dom->createElementNS(self::NS_A, 'a:avLst'));
        $spPr->appendChild($prstGeom);
        $spPr->appendChild($dom->createElementNS(self::NS_A, 'a:noFill'));
        $sp->appendChild($spPr);

        $txBody = $dom->createElementNS(self::NS_P, 'p:txBody');
        $bodyPr = $dom->createElementNS(self::NS_A, 'a:bodyPr');
        $bodyPr->setAttribute('anchor', 'ctr');
        $txBody->appendChild($bodyPr);
        $txBody->appendChild($dom->createElementNS(self::NS_A, 'a:lstStyle'));

        $p = $dom->createElementNS(self::NS_A, 'a:p');
        $pPr = $dom->createElementNS(self::NS_A, 'a:pPr');
        $pPr->setAttribute('algn', 'r');
        $p->appendChild($pPr);

        $r = $dom->createElementNS(self::NS_A, 'a:r');
        $r->appendChild($this->createRunProps($dom, 1000, true, '475569'));
        $t = $dom->createElementNS(self::NS_A, 'a:t');
        $t->appendChild($dom->createTextNode($this->cleanXmlText($text)));
        $r->appendChild($t);
        $p->appendChild($r);
        $txBody->appendChild($p);

        $sp->appendChild($txBody);

        return $sp;
    }

    private function createEmptyNoticeRow(DOMDocument $dom, int $cols, string $message): DOMElement
    {
        $tr = $dom->createElementNS(self::NS_A, 'a:tr');
        $tr->setAttribute('h', '500000');

        $first = $this->createTableCell($dom, [$message], 'ctr', false, 1100, 'F8FAFC', '64748B');
        $first->setAttribute('gridSpan', (string) $cols);
        $tr->appendChild($first);

        for ($i = 1; $i < $cols; $i++) {
            $m = $dom->createElementNS(self::NS_A, 'a:tc');
            $m->setAttribute('hMerge', '1');
            $m->appendChild($dom->createElementNS(self::NS_A, 'a:tcPr'));
            $tr->appendChild($m);
        }

        return $tr;
    }

    /**
     * Update Toyota's cloned waterfall stacked column chart XML (Total / Lv. 3 / Lv. 4)
     * with live shop counts.
     */
    private function buildShopChartXml(string $baseChartXml, int $lv3, int $lv4): string
    {
        $total = $lv3 + $lv4;
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->loadXML($baseChartXml);
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('c', self::NS_C);
        $xp->registerNamespace('a', self::NS_A);

        $series = $xp->query('//c:barChart/c:ser');
        if ($series->length >= 2) {
            // Series 0 (Lv. 3 blue): [Total=0 (hidden), Lv.3=$lv3, Lv.4=$lv3 (transparent step-up)]
            $this->replaceNumCacheValues($dom, $xp, $series->item(0), [0, $lv3, $lv3]);
            // Series 1 (Lv. 4 orange): [Total=$total, Lv.3=0 (transparent), Lv.4=$lv4]
            $this->replaceNumCacheValues($dom, $xp, $series->item(1), [$total, 0, $lv4]);
        }

        // Adjust Y-axis majorUnit dynamically so tall bars don't clutter ticks.
        $majorUnit = $total <= 10 ? 1 : ($total <= 25 ? 5 : ($total <= 60 ? 10 : 20));
        $unitNode = $xp->query('//c:valAx/c:majorUnit')->item(0);
        if ($unitNode instanceof DOMElement) {
            $unitNode->setAttribute('val', (string) $majorUnit);
        }

        return (string) $dom->saveXML();
    }

    /**
     * Build a clean stacked bar chart XML for Slide 1 comparing Lv. 3 + Lv. 4 across all Shops.
     *
     * @param  array<int, array<string, mixed>>  $shops
     */
    private function buildAllShopSummaryChartXml(array $shops): string
    {
        $chartShops = array_slice($shops, 0, 18);
        $count = count($chartShops);
        $maxVal = 0;

        $catPts = '';
        $lv3Pts = '';
        $lv4Pts = '';

        foreach ($chartShops as $i => $s) {
            $label = htmlspecialchars($this->cleanXmlText((string) ($s['short'] ?? $s['title'])), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $v3 = (int) ($s['lv3'] ?? 0);
            $v4 = (int) ($s['lv4'] ?? 0);
            $maxVal = max($maxVal, $v3 + $v4);

            $catPts .= "<c:pt idx=\"{$i}\"><c:v>{$label}</c:v></c:pt>";
            $lv3Pts .= "<c:pt idx=\"{$i}\"><c:v>{$v3}</c:v></c:pt>";
            $lv4Pts .= "<c:pt idx=\"{$i}\"><c:v>{$v4}</c:v></c:pt>";
        }

        $lastRow = $count + 1;
        $majorUnit = $maxVal <= 10 ? 2 : ($maxVal <= 30 ? 5 : 10);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<c:chartSpace xmlns:c="'.self::NS_C.'" xmlns:a="'.self::NS_A.'" xmlns:r="'.self::NS_R.'">'
            .'<c:lang val="id-ID"/><c:roundedCorners val="0"/>'
            .'<c:chart><c:autoTitleDeleted val="1"/><c:plotArea><c:layout/>'
            .'<c:barChart><c:barDir val="col"/><c:grouping val="stacked"/><c:varyColors val="0"/>'
            // Series 0: Lv. 3 (Blue #4472C4)
            .'<c:ser><c:idx val="0"/><c:order val="0"/>'
            .'<c:tx><c:strRef><c:f>Sheet1!$B$1</c:f><c:strCache><c:ptCount val="1"/><c:pt idx="0"><c:v>Lv. 3</c:v></c:pt></c:strCache></c:strRef></c:tx>'
            .'<c:spPr><a:solidFill><a:srgbClr val="4472C4"/></a:solidFill><a:ln><a:noFill/></a:ln></c:spPr>'
            .'<c:dLbls><c:txPr><a:bodyPr/><a:lstStyle/><a:p><a:pPr><a:defRPr sz="900" b="1"><a:solidFill><a:srgbClr val="FFFFFF"/></a:solidFill></a:defRPr></a:pPr></a:p></c:txPr><c:dLblPos val="ctr"/><c:showLegendKey val="0"/><c:showVal val="1"/><c:showCatName val="0"/><c:showSerName val="0"/><c:showPercent val="0"/></c:dLbls>'
            .'<c:cat><c:strRef><c:f>Sheet1!$A$2:$A$'.$lastRow.'</c:f><c:strCache><c:ptCount val="'.$count.'"/>'.$catPts.'</c:strCache></c:strRef></c:cat>'
            .'<c:val><c:numRef><c:f>Sheet1!$B$2:$B$'.$lastRow.'</c:f><c:numCache><c:formatCode>General</c:formatCode><c:ptCount val="'.$count.'"/>'.$lv3Pts.'</c:numCache></c:numRef></c:val>'
            .'</c:ser>'
            // Series 1: Lv. 4 (Orange #ED7D31)
            .'<c:ser><c:idx val="1"/><c:order val="1"/>'
            .'<c:tx><c:strRef><c:f>Sheet1!$C$1</c:f><c:strCache><c:ptCount val="1"/><c:pt idx="0"><c:v>Lv. 4</c:v></c:pt></c:strCache></c:strRef></c:tx>'
            .'<c:spPr><a:solidFill><a:srgbClr val="ED7D31"/></a:solidFill><a:ln><a:noFill/></a:ln></c:spPr>'
            .'<c:dLbls><c:txPr><a:bodyPr/><a:lstStyle/><a:p><a:pPr><a:defRPr sz="900" b="1"><a:solidFill><a:srgbClr val="FFFFFF"/></a:solidFill></a:defRPr></a:pPr></a:p></c:txPr><c:dLblPos val="ctr"/><c:showLegendKey val="0"/><c:showVal val="1"/><c:showCatName val="0"/><c:showSerName val="0"/><c:showPercent val="0"/></c:dLbls>'
            .'<c:cat><c:strRef><c:f>Sheet1!$A$2:$A$'.$lastRow.'</c:f><c:strCache><c:ptCount val="'.$count.'"/>'.$catPts.'</c:strCache></c:strRef></c:cat>'
            .'<c:val><c:numRef><c:f>Sheet1!$C$2:$C$'.$lastRow.'</c:f><c:numCache><c:formatCode>General</c:formatCode><c:ptCount val="'.$count.'"/>'.$lv4Pts.'</c:numCache></c:numRef></c:val>'
            .'</c:ser>'
            .'<c:gapWidth val="80"/><c:overlap val="100"/><c:axId val="1060122912"/><c:axId val="1688881328"/></c:barChart>'
            .'<c:catAx><c:axId val="1060122912"/><c:scaling><c:orientation val="minMax"/></c:scaling><c:delete val="0"/><c:axPos val="b"/><c:majorTickMark val="none"/><c:minorTickMark val="none"/><c:tickLblPos val="nextTo"/><c:txPr><a:bodyPr rot="0" wrap="square"/><a:lstStyle/><a:p><a:pPr><a:defRPr sz="900"><a:solidFill><a:srgbClr val="334155"/></a:solidFill><a:latin typeface="Arial"/></a:defRPr></a:pPr></a:p></c:txPr><c:crossAx val="1688881328"/><c:crosses val="autoZero"/><c:auto val="1"/><c:lblAlgn val="ctr"/><c:lblOffset val="100"/></c:catAx>'
            .'<c:valAx><c:axId val="1688881328"/><c:scaling><c:orientation val="minMax"/></c:scaling><c:delete val="0"/><c:axPos val="l"/><c:majorGridlines><c:spPr><a:ln w="6350"><a:solidFill><a:srgbClr val="E2E8F0"/></a:solidFill></a:ln></c:spPr></c:majorGridlines><c:majorTickMark val="none"/><c:minorTickMark val="none"/><c:tickLblPos val="nextTo"/><c:txPr><a:bodyPr/><a:lstStyle/><a:p><a:pPr><a:defRPr sz="900"><a:solidFill><a:srgbClr val="475569"/></a:solidFill><a:latin typeface="Arial"/></a:defRPr></a:pPr></a:p></c:txPr><c:crossAx val="1060122912"/><c:crosses val="autoZero"/><c:crossBetween val="between"/><c:majorUnit val="'.$majorUnit.'"/></c:valAx>'
            .'</c:plotArea>'
            .'<c:legend><c:legendPos val="t"/><c:overlay val="0"/><c:txPr><a:bodyPr/><a:lstStyle/><a:p><a:pPr><a:defRPr sz="1000" b="1"><a:solidFill><a:srgbClr val="334155"/></a:solidFill><a:latin typeface="Arial"/></a:defRPr></a:pPr></a:p></c:txPr></c:legend>'
            .'<c:plotVisOnly val="1"/><c:dispBlanksAs val="gap"/></c:chart>'
            .'<c:externalData r:id="rId3"><c:autoUpdate val="0"/></c:externalData>'
            .'</c:chartSpace>';
    }

    /**
     * Replace numeric points inside a chart series' <c:numCache>.
     *
     * @param  array<int, int>  $values
     */
    private function replaceNumCacheValues(DOMDocument $dom, DOMXPath $xp, \DOMNode $serNode, array $values): void
    {
        $cache = $xp->query('./c:val/c:numRef/c:numCache', $serNode)->item(0);
        if (! ($cache instanceof DOMElement)) {
            return;
        }

        foreach (iterator_to_array($cache->childNodes) as $child) {
            if ($child instanceof DOMElement && in_array($child->localName, ['ptCount', 'pt'], true)) {
                $cache->removeChild($child);
            }
        }

        $ptCount = $dom->createElementNS(self::NS_C, 'c:ptCount');
        $ptCount->setAttribute('val', (string) count($values));
        $cache->appendChild($ptCount);

        foreach ($values as $idx => $val) {
            $pt = $dom->createElementNS(self::NS_C, 'c:pt');
            $pt->setAttribute('idx', (string) $idx);
            $v = $dom->createElementNS(self::NS_C, 'c:v', (string) $val);
            $pt->appendChild($v);
            $cache->appendChild($pt);
        }
    }

    /**
     * Build a clean, self-contained embedded Excel workbook for a Shop waterfall chart.
     */
    private function buildShopXlsx(string $shopTitle, int $lv3, int $lv4): string
    {
        $total = $lv3 + $lv4;

        return $this->buildMinimalXlsx([
            [$shopTitle, 'Lv. 3', 'Lv. 4'],
            ['Total', 0, $total],
            ['Lv. 3', $lv3, 0],
            ['Lv. 4', $lv3, $lv4],
        ]);
    }

    /**
     * Build a clean, self-contained embedded Excel workbook for Slide 1's All-Shop Stacked Chart.
     *
     * @param  array<int, array<string, mixed>>  $shops
     */
    private function buildMultiShopXlsx(array $shops): string
    {
        $rows = [['Shop', 'Lv. 3', 'Lv. 4']];
        foreach (array_slice($shops, 0, 18) as $s) {
            $rows[] = [
                (string) ($s['short'] ?? $s['title']),
                (int) ($s['lv3'] ?? 0),
                (int) ($s['lv4'] ?? 0),
            ];
        }

        return $this->buildMinimalXlsx($rows);
    }

    /**
     * Build a spotless OOXML .xlsx binary (zero dangling tableParts or stale sharedStrings).
     *
     * @param  array<int, array<int, int|string>>  $rows
     */
    private function buildMinimalXlsx(array $rows): string
    {
        $tmpXlsx = tempnam(sys_get_temp_dir(), 'tpsxlsx_');
        if ($tmpXlsx === false) {
            throw new RuntimeException('Gagal membuat file Excel sementara untuk chart.');
        }

        $cols = ['A', 'B', 'C', 'D', 'E', 'F'];
        $rowsXml = '';
        foreach ($rows as $rIdx => $cells) {
            $rNum = $rIdx + 1;
            $rowsXml .= "<row r=\"{$rNum}\">";
            foreach ($cells as $cIdx => $val) {
                $ref = ($cols[$cIdx] ?? 'A').$rNum;
                if (is_int($val) || is_float($val)) {
                    $rowsXml .= "<c r=\"{$ref}\"><v>{$val}</v></c>";
                } else {
                    $safe = htmlspecialchars($this->cleanXmlText((string) $val), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $rowsXml .= "<c r=\"{$ref}\" t=\"inlineStr\"><is><t>{$safe}</t></is></c>";
                }
            }
            $rowsXml .= '</row>';
        }

        $lastRow = max(1, count($rows));
        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="'.self::NS_X.'">'
            .'<dimension ref="A1:C'.$lastRow.'"/>'
            .'<sheetData>'.$rowsXml.'</sheetData>'
            .'</worksheet>';

        $xlsx = new ZipArchive;
        if ($xlsx->open($tmpXlsx, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpXlsx);
            throw new RuntimeException('Gagal mengemas embedded Excel chart.');
        }

        $xlsx->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="'.self::NS_CT.'">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>');

        $xlsx->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="'.self::NS_REL.'">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');

        $xlsx->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="'.self::NS_X.'" xmlns:r="'.self::NS_R.'">'
            .'<sheets><sheet name="Sheet1" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>');

        $xlsx->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="'.self::NS_REL.'">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'</Relationships>');

        $xlsx->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $xlsx->close();

        $binary = (string) file_get_contents($tmpXlsx);
        @unlink($tmpXlsx);

        return $binary;
    }

    /**
     * Rewrite ppt/presentation.xml with all generated slide IDs and PowerPoint Division Sections.
     *
     * @param  array<int, array{slide_num: int, slide_id: int, rel_id: string, section: string}>  $slideEntries
     */
    private function buildPresentationXml(string $presXml, array $slideEntries): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->loadXML($presXml);
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('p', self::NS_P);

        $sldIdLst = $xp->query('//p:sldIdLst')->item(0);
        if ($sldIdLst instanceof DOMElement) {
            while ($sldIdLst->firstChild) {
                $sldIdLst->removeChild($sldIdLst->firstChild);
            }
            foreach ($slideEntries as $entry) {
                $el = $dom->createElementNS(self::NS_P, 'p:sldId');
                $el->setAttribute('id', (string) $entry['slide_id']);
                $el->setAttributeNS(self::NS_R, 'r:id', $entry['rel_id']);
                $sldIdLst->appendChild($el);
            }
        }

        // Group slides into clean PowerPoint Sections per Division (preserving order).
        $sections = [];
        foreach ($slideEntries as $entry) {
            $sec = $entry['section'];
            $sections[$sec][] = $entry['slide_id'];
        }

        foreach ($xp->query('//p:extLst') as $oldExt) {
            $oldExt->parentNode?->removeChild($oldExt);
        }

        $extLst = $dom->createElementNS(self::NS_P, 'p:extLst');
        $ext = $dom->createElementNS(self::NS_P, 'p:ext');
        $ext->setAttribute('uri', '{521415D9-36F7-43E2-AB2F-B90AF26B5E84}');
        $sectionLst = $dom->createElementNS(self::NS_P14, 'p14:sectionLst');

        foreach ($sections as $secName => $ids) {
            $sectionEl = $dom->createElementNS(self::NS_P14, 'p14:section');
            $sectionEl->setAttribute('name', $this->cleanXmlText($secName));
            $sectionEl->setAttribute('id', $this->guid());

            $listEl = $dom->createElementNS(self::NS_P14, 'p14:sldIdLst');
            foreach ($ids as $sid) {
                $idEl = $dom->createElementNS(self::NS_P14, 'p14:sldId');
                $idEl->setAttribute('id', (string) $sid);
                $listEl->appendChild($idEl);
            }
            $sectionEl->appendChild($listEl);
            $sectionLst->appendChild($sectionEl);
        }

        $ext->appendChild($sectionLst);
        $extLst->appendChild($ext);
        $dom->documentElement?->appendChild($extLst);

        return (string) $dom->saveXML();
    }

    /**
     * Rewrite ppt/_rels/presentation.xml.rels keeping static master/theme rels and adding slide1..N.
     *
     * @param  array<int, array{slide_num: int, slide_id: int, rel_id: string, section: string}>  $slideEntries
     */
    private function buildPresentationRelsXml(string $presRelsXml, array $slideEntries): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->loadXML($presRelsXml);
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('rel', self::NS_REL);

        foreach ($xp->query('//rel:Relationship') as $rel) {
            if ($rel instanceof DOMElement && str_ends_with($rel->getAttribute('Type'), '/slide')) {
                $rel->parentNode?->removeChild($rel);
            }
        }

        foreach ($slideEntries as $entry) {
            $rel = $dom->createElementNS(self::NS_REL, 'Relationship');
            $rel->setAttribute('Id', $entry['rel_id']);
            $rel->setAttribute('Type', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/slide');
            $rel->setAttribute('Target', "slides/slide{$entry['slide_num']}.xml");
            $dom->documentElement?->appendChild($rel);
        }

        return (string) $dom->saveXML();
    }

    /**
     * Rewrite [Content_Types].xml with exact overrides for all generated slides and charts.
     *
     * @param  array<int, array{slide_num: int, slide_id: int, rel_id: string, section: string}>  $slideEntries
     * @param  array<int, string>  $chartParts
     */
    private function buildContentTypesXml(string $contentTypesXml, array $slideEntries, array $chartParts): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->loadXML($contentTypesXml);
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('ct', self::NS_CT);

        foreach ($xp->query('//ct:Override') as $ov) {
            if (! ($ov instanceof DOMElement)) {
                continue;
            }
            $part = $ov->getAttribute('PartName');
            if (preg_match('#^/ppt/slides/slide\d+\.xml$#', $part) === 1 || preg_match('#^/ppt/charts/chart\d+\.xml$#', $part) === 1) {
                $ov->parentNode?->removeChild($ov);
            }
        }

        foreach ($slideEntries as $entry) {
            $ov = $dom->createElementNS(self::NS_CT, 'Override');
            $ov->setAttribute('PartName', "/ppt/slides/slide{$entry['slide_num']}.xml");
            $ov->setAttribute('ContentType', 'application/vnd.openxmlformats-officedocument.presentationml.slide+xml');
            $dom->documentElement?->appendChild($ov);
        }

        foreach ($chartParts as $part) {
            $ov = $dom->createElementNS(self::NS_CT, 'Override');
            $ov->setAttribute('PartName', $part);
            $ov->setAttribute('ContentType', 'application/vnd.openxmlformats-officedocument.drawingml.chart+xml');
            $dom->documentElement?->appendChild($ov);
        }

        return (string) $dom->saveXML();
    }

    private function buildAppPropsXml(int $slideCount): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties">'
            .'<Application>TPS-G Portal</Application>'
            .'<PresentationFormat>Widescreen</PresentationFormat>'
            .'<Slides>'.$slideCount.'</Slides>'
            .'<Notes>0</Notes><HiddenSlides>0</HiddenSlides>'
            .'</Properties>';
    }

    private function buildCorePropsXml(): string
    {
        $nowIso = now()->utc()->format('Y-m-d\TH:i:s\Z');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties"'
            .' xmlns:dc="http://purl.org/dc/elements/1.1/"'
            .' xmlns:dcterms="http://purl.org/dc/terms/"'
            .' xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            .'<dc:title>Mapping of TPS Key Person Utilization (All Shop)</dc:title>'
            .'<dc:creator>TPS-G Portal — OMDD</dc:creator>'
            .'<dcterms:created xsi:type="dcterms:W3CDTF">'.$nowIso.'</dcterms:created>'
            .'<dcterms:modified xsi:type="dcterms:W3CDTF">'.$nowIso.'</dcterms:modified>'
            .'</cp:coreProperties>';
    }

    /**
     * Strip XML 1.0 illegal control characters so PowerPoint never shows a repair prompt.
     */
    private function cleanXmlText(string $text): string
    {
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text);

        return trim($cleaned ?? $text);
    }

    private function guid(): string
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0F) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3F) | 0x80);

        return strtoupper(vsprintf('{%s%s-%s-%s-%s-%s%s%s}', str_split(bin2hex($b), 4)));
    }
}
