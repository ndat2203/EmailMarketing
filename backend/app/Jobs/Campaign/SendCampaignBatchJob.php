<?php

namespace App\Jobs\Campaign;

use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Notifications\Channels\NotifierFactory;
use App\Notifications\Channels\NotifierInterface;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendCampaignBatchJob implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Retry do Laravel queue quản lý tắt hết — ta tự quản lý retry per-recipient
     * để có thể kiểm soát backoff delay và lưu lỗi chi tiết từng người.
     */
    public int $tries = 1;

    public function __construct(
        public int $campaignId,
        public array $recipientIds
    ) {}

    public function handle(): void
    {
        // Nếu batch đã bị cancel (ví dụ campaign bị huỷ), không làm gì
        if ($this->batch()?->cancelled()) {
            return;
        }

        $campaign   = Campaign::find($this->campaignId);
        $notifier   = NotifierFactory::make($campaign->channel);
        $recipients = CampaignRecipient::whereIn('id', $this->recipientIds)->get();

        foreach ($recipients as $recipient) {
            $this->processOne($notifier, $campaign, $recipient);
        }
    }

    private function processOne(
        NotifierInterface $notifier,
        Campaign $campaign,
        CampaignRecipient $recipient
    ): void {
        try {
            $recipient->update(['status' => 'processing', 'started_at' => now()]);

            $notifier->send($campaign, $recipient);

            $recipient->update([
                'status'  => 'sent',
                'sent_at' => now(),
            ]);
        } catch (\Throwable $e) {
            $retryCount  = $recipient->retry_count + 1;
            $maxRetries  = $campaign->max_retries ?? 3;
            $canRetry    = $notifier->isRetryable($e) && $retryCount <= $maxRetries;

            $recipient->update(['retry_count' => $retryCount]);

            if ($canRetry) {
                // Backoff delay tăng dần: 30s, 60s, 90s, ...
                $delay = 30 * $retryCount;

                RetryCampaignRecipientJob::dispatch($campaign->id, $recipient->id)
                    ->delay(now()->addSeconds($delay))
                    ->onQueue('campaign-retry');

                // Giữ status = 'pending' để FinalizeCampaignJob biết còn job đang đợi
                $recipient->update(['status' => 'pending']);
            } else {
                $recipient->update([
                    'status'        => 'failed',
                    'error_message' => mb_substr($e->getMessage(), 0, 500),
                ]);
            }
        }
    }
}
