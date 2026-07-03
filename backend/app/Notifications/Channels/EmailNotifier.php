<?php

namespace App\Notifications\Channels;

use App\Mail\CampaignMail;
use App\Models\Campaign;
use App\Models\CampaignRecipient;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class EmailNotifier implements NotifierInterface
{
    public function send(Campaign $campaign, CampaignRecipient $recipient): void
    {
        // receiver được set khi tạo CampaignRecipient (email của customer)
        Mail::to($recipient->receiver)
            ->send(new CampaignMail($campaign, $recipient));
    }

    public function isRetryable(\Throwable $e): bool
    {
        // Lỗi transport (timeout, connection refused...) => nên retry
        // Các lỗi khác (địa chỉ không hợp lệ, bị block...) => không retry
        return $e instanceof TransportExceptionInterface;
    }
}
