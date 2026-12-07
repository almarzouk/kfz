<?php

namespace App\Http\Resources\WorkOrders;

use App\Models\WorkOrderMedia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin WorkOrderMedia */
class WorkOrderMediaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'work_order_id' => $this->work_order_id,
            'kind' => $this->kind,
            'caption' => $this->caption,
            'original_filename' => $this->original_filename,
            'mime_type' => $this->mime_type,
            'size_bytes' => $this->size_bytes,
            'share_with_customer' => $this->share_with_customer,
            'taken_by' => $this->taken_by,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
