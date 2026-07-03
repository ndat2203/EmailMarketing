<?php

namespace App\Jobs\Campaign;

use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Notifications\Channels\NotifierFactory;
use App\Notifications\Channels\NotifierInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RetryCampaignRecipientJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3; // retry tự quản lý bên trong

    public function __construct(
        public int $campaignId,
        public int $recipientId
    ) {}

    public function handle(): void
    {
        $campaign  = Campaign::find($this->campaignId);
        $recipient = CampaignRecipient::find($this->recipientId);

        if (! $campaign || ! $recipient) {
            return;
        }

        // Campaign đã bị huỷ, không gửi nữa
        if ($campaign->status === 'cancelled') {
            $recipient->update([
                'status'        => 'failed',
                'error_message' => 'Campaign đã bị huỷ.',
            ]);
            return;
        }

        $notifier = NotifierFactory::make($campaign->channel);

        try {
            $recipient->update(['status' => 'processing', 'started_at' => now()]);

            $notifier->send($campaign, $recipient);

            $recipient->update([
                'status'  => 'sent',
                'sent_at' => now(),
            ]);
        } catch (\Throwable $e) {
            $retryCount = $recipient->retry_count + 1;
            $maxRetries = $campaign->max_retries ?? 3;
            $canRetry   = $notifier->isRetryable($e) && $retryCount <= $maxRetries;

            $recipient->update(['retry_count' => $retryCount]);

            if ($canRetry) {
                $delay = 30 * $retryCount;

                self::dispatch($this->campaignId, $this->recipientId)
                    ->delay(now()->addSeconds($delay))
                    ->onQueue('campaign-retry');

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
