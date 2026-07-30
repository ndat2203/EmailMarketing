<?php

namespace App\Mail;

use App\Models\Campaign;
use App\Models\CampaignRecipient;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CampaignMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Campaign $campaign,
        public readonly CampaignRecipient $recipient,
    ) {}

    // định nghĩa thông tin của email(metadata or header)
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->campaign->subject ?? $this->campaign->name,
        );
    }

    // định nghĩa nội dung email
    public function content(): Content
    {
        return new Content(
            view: 'emails.campaign',
            with: [
                'campaign'  => $this->campaign,
                'recipient' => $this->recipient,
            ],
        );
    }
}
