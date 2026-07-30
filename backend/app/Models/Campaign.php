<?php

namespace App\Models;

use App\Enums\CampaignChannel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Campaign extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'subject',
        'design',
        'content',
        'channel',
        'target_type',
        'max_retries',
        'status',
        'total_recipients',
        'success_count',
        'failed_count',
        'pending_count',
        'started_at',
        'completed_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'channel'      => CampaignChannel::class,
        'scheduled_at' => 'datetime',
        'started_at'   => 'datetime',
        'completed_at' => 'datetime',
    ];

    /**
     * Danh sách CampaignRecipient của campaign này
     */
    public function recipients()
    {
        return $this->hasMany(CampaignRecipient::class);
    }

    /**
     * Khách hàng được chọn thủ công (target_type = 'selected')
     */
    public function customers()
    {
        return $this->belongsToMany(Customer::class, 'campaign_customer');
    }
}
