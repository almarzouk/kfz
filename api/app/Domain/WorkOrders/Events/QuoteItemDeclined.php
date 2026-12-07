<?php

namespace App\Domain\WorkOrders\Events;

use App\Models\WorkOrderItem;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class QuoteItemDeclined
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly WorkOrderItem $item,
        public readonly ?string $comment,
    ) {}
}
