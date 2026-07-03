<?php

namespace App\Services\Campaign;

use App\Models\Campaign;

class CampaignProgressService
{
    /**
     * Trả về tiến độ gửi của campaign, dùng GROUP BY trên index (campaign_id, status).
     */
    public function getProgress(Campaign $campaign): array
    {
        $counts = $campaign->recipients()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $sent    = (int) ($counts['sent']    ?? 0);
        $failed  = (int) ($counts['failed']  ?? 0);
        $pending = (int) ($counts['pending'] ?? 0) + (int) ($counts['processing'] ?? 0);
        $total   = $sent + $failed + $pending;

        return [
            'status'  => $campaign->status,
            'total'   => $total,
            'sent'    => $sent,
            'failed'  => $failed,
            'pending' => $pending,
        ];
    }
}
