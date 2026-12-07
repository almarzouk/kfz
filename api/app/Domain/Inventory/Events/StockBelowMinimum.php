<?php

namespace App\Domain\Inventory\Events;

use App\Models\Part;
use Illuminate\Foundation\Events\Dispatchable;

final class StockBelowMinimum
{
    use Dispatchable;

    public function __construct(public readonly Part $part) {}
}
