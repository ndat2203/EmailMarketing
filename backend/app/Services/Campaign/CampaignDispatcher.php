<?php

namespace App\Services\Campaign;

use App\Models\Campaign;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;

class CampaignDispatcher
{
    private const BATCH_INSERT_SIZE = 1000;

    /**
     * Tạo hàng loạt CampaignRecipient (status=pending) cho toàn bộ customer thuộc target.
     * Dùng insert batch theo chunk để tránh memory leak với 100k record.
     * Trả về tổng số recipient đã tạo.
     */
    public function prepareRecipients(Campaign $campaign): int
    {
        $channel    = $campaign->channel->value;
        $now        = now();
        $totalCount = 0;

        $query = $this->buildCustomerQuery($campaign);

        $query->chunkById(self::BATCH_INSERT_SIZE, function ($customers) use ($campaign, $channel, $now, &$totalCount) {
            $rows = $customers->map(fn ($c) => [
                'campaign_id'  => $campaign->id,
                'customer_id'  => $c->id,
                'receiver'     => $this->resolveReceiver($campaign, $c),
                'channel'      => $channel,
                'status'       => 'pending',
                'retry_count'  => 0,
                'error_message'=> null,
                'queued_at'    => $now,
                'created_at'   => $now,
                'updated_at'   => $now,
            ])->toArray();

            DB::table('campaign_recipients')->insert($rows);
            $totalCount += count($rows);
        });

        // Cập nhật tổng số recipient vào campaign
        $campaign->update([
            'total_recipients' => $totalCount,
            'pending_count'    => $totalCount,
        ]);

        return $totalCount;
    }

    private function buildCustomerQuery(Campaign $campaign)
    {
        if ($campaign->target_type === 'selected') {
            // Lấy danh sách customer_id từ bảng pivot campaign_customer
            $customerIds = $campaign->customers()->pluck('customers.id')->toArray();
            return Customer::query()->whereIn('id', $customerIds);
        }

        // target_type = 'all': lấy toàn bộ customer active
        return Customer::query()->where('is_active', true);
    }

    private function resolveReceiver(Campaign $campaign, Customer $customer): string
    {   
        // ở php 8 thì sử dụng match, phiên bản cũ thì sử dụng switch case
        return match ($campaign->channel) {
            \App\Enums\CampaignChannel::EMAIL => (string) $customer->email,
            \App\Enums\CampaignChannel::SMS   => (string) $customer->phone,
            \App\Enums\CampaignChannel::ZALO  => (string) $customer->zalo_id,
            \App\Enums\CampaignChannel::PUSH  => (string) $customer->device_token,
        };
    }
}
