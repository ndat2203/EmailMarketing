<?php

namespace App\Notifications\Channels;

use App\Enums\CampaignChannel;

class NotifierFactory
{
    /**
     * Resolve notifier tương ứng với channel của campaign.
     * Thêm kênh mới chỉ cần thêm case ở đây + tạo class implement NotifierInterface.
     * Job, Controller, và logic queue KHÔNG cần sửa.
     */
    public static function make(CampaignChannel $channel): NotifierInterface
    {
        return match ($channel) {
            CampaignChannel::EMAIL => app(EmailNotifier::class),
            CampaignChannel::SMS   => app(SmsNotifier::class),
            CampaignChannel::ZALO  => app(ZaloNotifier::class),
            CampaignChannel::PUSH  => app(PushNotifier::class),
        };
    }
}
