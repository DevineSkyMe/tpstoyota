<?php

namespace App\Http\Controllers;

use App\Support\TpsMappingBuilder;
use App\Support\TpsMappingPptxExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class TpsMappingController extends Controller
{
    public function __construct(
        private readonly TpsMappingBuilder $builder,
        private readonly TpsMappingPptxExporter $pptxExporter,
    ) {}

    /**
     * Live interactive "Mapping of TPS Key Person Utilization (All Shop)" dashboard.
     */
    public function index(Request $request): View
    {
        $mapping = $this->builder->build($this->extractFilters($request));

        return view('reports.tps_mapping', $mapping);
    }

    /**
     * Download native, editable PowerPoint (.pptx) matching Toyota's All-Shop Mapping template.
     */
    public function exportPptx(Request $request): BinaryFileResponse
    {
        $mapping = $this->builder->build($this->extractFilters($request));
        $filePath = $this->pptxExporter->generate($mapping);

        $scopeSlug = $this->filenameSlug($mapping['shops']);
        $filename = sprintf('Mapping_TPS_KP_Utilization_%s_%s.pptx', $scopeSlug, now()->format('Ymd'));

        return response()
            ->download($filePath, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Download 16:9 widescreen PDF slides mirroring the PowerPoint presentation layout.
     */
    public function exportPdf(Request $request): Response
    {
        $mapping = $this->builder->build($this->extractFilters($request));
        $logoPath = public_path('images/toyota-logo.png');
        $logoDataUri = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('reports.tps_mapping_pdf', array_merge($mapping, [
            'logoDataUri' => $logoDataUri,
        ]))
            ->setPaper([0, 0, 960, 540])
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', false);

        $scopeSlug = $this->filenameSlug($mapping['shops']);
        $filename = sprintf('Mapping_TPS_KP_Utilization_%s_%s.pdf', $scopeSlug, now()->format('Ymd'));

        return $pdf->download($filename);
    }

    /**
     * Extract validated query filters shared across web view, PPTX, and PDF exports.
     *
     * @return array<string, mixed>
     */
    private function extractFilters(Request $request): array
    {
        return $request->validate([
            'division_id' => ['nullable', 'integer', 'min:1'],
            'plant_id' => ['nullable', 'integer', 'min:1'],
            'department_id' => ['nullable', 'integer', 'min:1'],
            'level' => ['nullable', 'string', 'in:all,KP3,KP4,ongoing_kp3'],
            'utilization' => ['nullable', 'string', 'in:all,ok_both,ok_any,hito_only,mono_only,not_yet'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
    }

    /**
     * Build a clean filename segment (e.g. "All_Shop" or "PRESS" for a single-shop export).
     *
     * @param  array<int, array<string, mixed>>  $shops
     */
    private function filenameSlug(array $shops): string
    {
        if (count($shops) === 1) {
            return Str::of((string) ($shops[0]['title'] ?? 'Shop'))
                ->replaceMatches('/[^A-Za-z0-9]+/', '_')
                ->trim('_')
                ->limit(40, '')
                ->toString() ?: 'Shop';
        }

        return 'All_Shop';
    }
}
