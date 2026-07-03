<?php

namespace App\Notifications\Channels;

use App\Models\Campaign;
use App\Models\CampaignRecipient;

class SmsNotifier implements NotifierInterface
{
    public function send(Campaign $campaign, CampaignRecipient $recipient): void
    {
        // TODO: Tích hợp SMS gateway thực tế (ESMS, Twilio, Vonage...)
        throw new \RuntimeException('SMS channel chưa được triển khai.');
    }

    public function isRetryable(\Throwable $e): bool
    {
        // Sau khi tích hợp gateway thật, kiểm tra exception cụ thể của provider
        return false;
    }
}
