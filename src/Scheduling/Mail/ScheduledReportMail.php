<?php

declare(strict_types=1);

namespace AliDev\AiReports\Scheduling\Mail;

use AliDev\AiReports\Models\AiReport;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ScheduledReportMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public AiReport $report,
        public array $payload,
        public string $attachmentPath,
        public string $downloadUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->report->title ?? 'Scheduled AI Report');
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'ai-reports::emails.scheduled-report',
            with: [
                'report' => $this->report,
                'payload' => $this->payload,
                'downloadUrl' => $this->downloadUrl,
                'unsubscribeUrl' => url('/api/ai-reports/schedules/unsubscribe?report='.$this->report->uuid),
                'topRows' => array_slice($this->payload['rows'] ?? [], 0, 5),
            ],
        );
    }

    public function attachments(): array
    {
        $limit = (int) config('ai-reports.schedules.attachment_size_limit_bytes', 5_242_880);
        if (! is_file($this->attachmentPath) || filesize($this->attachmentPath) > $limit) {
            return [];
        }

        return [Attachment::fromPath($this->attachmentPath)->as(basename($this->attachmentPath))];
    }
}
