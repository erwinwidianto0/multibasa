<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SeoPerformanceReportMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    /**
     * @param  array<string, mixed>  $audit
     * @param  array<string, mixed>  $linkTotals
     */
    public function __construct(
        public readonly array $audit,
        public readonly array $linkTotals,
    ) {}

    public function envelope(): Envelope
    {
        $score = (int) ($this->audit['score'] ?? 0);

        return new Envelope(
            subject: "Laporan Kesehatan SEO MultiBasa (Skor {$score}/100)",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.seo-performance-report',
        );
    }
}
