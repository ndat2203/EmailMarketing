<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CampaignResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'subject' => $this->subject,
            'channel' => $this->channel,
            'status' => $this->status,
            'content' => $this->content,
            'total_recipients' => $this->total_recipients,
            'success_count' => $this->success_count,
            'failed_count' => $this->failed_count,
            'pending_count' => $this->pending_count,
            'started_at' => $this->started_at,
            'completed_at' => $this->completed_at,
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'scheduled_at' => $this->scheduled_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
        ];
    }
}