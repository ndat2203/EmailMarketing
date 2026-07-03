<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CampaignDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'subject' => $this->subject,
            'content' => $this->content,

            'channel' => $this->channel,
            'status' => $this->status,

            'total_recipients' => $this->total_recipients,
            'success_count' => $this->success_count,
            'failed_count' => $this->failed_count,
            'pending_count' => $this->pending_count,

            'started_at' => $this->started_at,
            'created_at' => $this->created_at,
            'completed_at' => $this->completed_at,
        ];
    }
}