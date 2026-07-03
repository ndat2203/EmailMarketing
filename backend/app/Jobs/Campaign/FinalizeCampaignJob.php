<?php

namespace App\Jobs\Campaign;

use App\Models\Campaign;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class FinalizeCampaignJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 5;
    public int $timeout = 60;

    public function __construct(public int $campaignId) {}

    public function handle(): void
    {
        $campaign = Campaign::find($this->campaignId);

        if (! $campaign) {
            return;
        }

        // Nếu còn recipient đang chờ retry (pending/processing), tự dispatch lại sau 2 phút
        $hasPending = $campaign->recipients()
            ->whereIn('status', ['pending', 'processing'])
            ->exists();

        if ($hasPending) {
            self::dispatch($this->campaignId)
                ->delay(now()->addMinutes(2))
                ->onQueue('campaign-finalize');
            return;
        }

        // Tất cả đã xử lý xong — tổng kết
        $counts = $campaign->recipients()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $campaign->update([
            'success_count' => (int) ($counts['sent']   ?? 0),
            'failed_count'  => (int) ($counts['failed'] ?? 0),
            'pending_count' => 0,
            'status'        => 'completed',
            'completed_at'  => now(),
        ]);
    }
}
