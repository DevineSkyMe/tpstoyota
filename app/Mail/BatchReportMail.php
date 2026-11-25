<?php

namespace App\Mail;

use App\Models\Batch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class BatchReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $portalUrl;

    public function __construct(
        public Batch $batch,
        public Collection $participants,
        public array $summary,
        ?string $portalUrl = null
    ) {
        $this->portalUrl = $portalUrl ?: route('reports.batch', $batch);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Laporan Hasil Evaluasi & Kelulusan Batch {$this->batch->label}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.batch_report',
        );
    }

    /**
     * Generate PDF attachment from the batch report view.
     */
    public function attachments(): array
    {
        $pdf = Pdf::loadView('reports.batch_pdf', [
            'batch' => $this->batch,
            'participants' => $this->participants,
            'summary' => $this->summary,
        ]);

        $pdf->setPaper('A4', 'portrait');

        $slug = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) $this->batch->name);
        $filename = "Laporan_Batch_{$slug}_{$this->batch->year}.pdf";

        return [
            Attachment::fromData(fn () => $pdf->output(), $filename)
                ->withMime('application/pdf'),
        ];
    }
}
