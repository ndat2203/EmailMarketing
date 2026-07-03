<?php

namespace App\Jobs\Campaign;

use App\Models\Campaign;
use Illuminate\Bus\Batch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;

class DispatchCampaignJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 300;

    private const BATCH_SIZE = 300; // số recipient mỗi SendCampaignBatchJob
    private const MAX_JOBS_PER_BATCH = 100; // tối đa 100 job/Bus::batch() để tránh memory

    public function __construct(public Campaign $campaign) {}

    public function handle(): void
    {
        $this->campaign->update([
            'status'     => 'sending',
            'started_at' => now(),
        ]);

        // Chia recipient thành các nhóm BATCH_SIZE, gom lại thành chunk MAX_JOBS_PER_BATCH
        // rồi dispatch Bus::batch() nhiều lần để tránh build array khổng lồ trong memory
        $jobs        = [];
        $batchCount  = 0;
        $totalBatches = 0;

        $this->campaign->recipients()
            ->where('status', 'pending')
            ->select('id')
            ->orderBy('id')
            ->chunk(self::BATCH_SIZE, function ($recipients) use (&$jobs, &$batchCount, &$totalBatches) {
                $jobs[] = new SendCampaignBatchJob(
                    $this->campaign->id,
                    $recipients->pluck('id')->toArray()
                );
                $batchCount++;

                // Khi đủ MAX_JOBS_PER_BATCH, dispatch một Bus::batch() ngay
                // rồi giải phóng $jobs để tiết kiệm memory
                if ($batchCount >= self::MAX_JOBS_PER_BATCH) {
                    $this->dispatchBatch($jobs);
                    $jobs       = [];
                    $batchCount = 0;
                    $totalBatches++;
                }
            });

        // Dispatch phần còn lại (nếu có)
        if (!empty($jobs)) {
            $this->dispatchBatch($jobs);
            $totalBatches++;
        }

        // Nếu không có recipient nào → finalize ngay
        if ($totalBatches === 0) {
            FinalizeCampaignJob::dispatch($this->campaign->id);
        }
    }

    private function dispatchBatch(array $jobs): void
    {
        $campaignId = $this->campaign->id;

        Bus::batch($jobs)
            ->name("campaign-{$campaignId}")
            ->allowFailures()
            ->finally(function (Batch $batch) use ($campaignId) {
                // Mỗi Bus::batch() xong đều check finalize.
                // FinalizeCampaignJob tự kiểm tra còn pending không trước khi complete.
                FinalizeCampaignJob::dispatch($campaignId)->onQueue('campaign-finalize');
            })
            ->onQueue('campaign-sending')
            ->dispatch();
    }
}
