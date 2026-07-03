<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CampaignRecipientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'customer_id' => $this->customer->id,

            'customer_name' => $this->customer->name,

            'customer_email' => $this->customer->email,

            'status' => $this->status,

            'retry_count' => $this->retry_count,

            'sent_at' => $this->sent_at,

            'error_message' => $this->error_message,
        ];
    }
}