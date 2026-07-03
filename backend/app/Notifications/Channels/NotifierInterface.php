<?php
// app/Notifications/Channels/NotifierInterface.php
namespace App\Notifications\Channels;

use App\Models\Campaign;
use App\Models\CampaignRecipient;

interface NotifierInterface
{
    /**
     * Gửi 1 chiến dịch tới 1 recipient.
     * Ném exception nếu thất bại (job sẽ tự catch & retry).
     */
    public function send(Campaign $campaign, CampaignRecipient $recipient): void;

    /**
     * Có phải lỗi tạm thời (nên retry) hay lỗi vĩnh viễn (fail luôn, không retry)?
     */
    public function isRetryable(\Throwable $e): bool;
}