<?php

namespace App\Notifications\Channels;

use App\Models\Campaign;
use App\Models\CampaignRecipient;

class ZaloNotifier implements NotifierInterface
{
    public function send(Campaign $campaign, CampaignRecipient $recipient): void
    {
        // TODO: Tích hợp Zalo OA API
        throw new \RuntimeException('Zalo channel chưa được triển khai.');
    }

    public function isRetryable(\Throwable $e): bool
    {
        return false;
    }
}
