<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\PluginRelease;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class PluginUpdateNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $recipientName,
        public readonly PluginRelease $release,
        public readonly string $portalUrl,
    ) {}

    public function envelope(): Envelope
    {
        $fromAddress = config('mail.from.address');
        $fromName = config('mail.from.name');

        return new Envelope(
            from: !empty($fromAddress) ? new Address((string) $fromAddress, (string) ($fromName ?? config('app.name', 'MultiBasa'))) : null,
            subject: 'Pembaruan Plugin MultiBasa v' . $this->release->version . ' Telah Dirilis',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.plugin-update-notification',
        );
    }
}
