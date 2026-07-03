<?php

namespace App\Notifications\Channels;

use App\Models\Campaign;
use App\Models\CampaignRecipient;

class PushNotifier implements NotifierInterface
{
    public function send(Campaign $campaign, CampaignRecipient $recipient): void
    {
        // TODO: Tích hợp FCM / APNs
        throw new \RuntimeException('Push Notification channel chưa được triển khai.');
    }

    public function isRetryable(\Throwable $e): bool
    {
        return false;
    }
}
