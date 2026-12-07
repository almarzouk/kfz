<?php

namespace App\Domain\Inventory\Actions;

use App\Models\Part;

final class ResolvePartScan
{
    public function byCode(string $code): ?Part
    {
        $code = trim($code);

        if ($code === '') {
            return null;
        }

        return Part::query()
            ->where('active', true)
            ->where(function ($query) use ($code): void {
                $query->where('sku', $code)
                    ->orWhere('ean', $code)
                    ->orWhere('oe_number', $code)
                    ->orWhereKey($code);
            })
            ->first();
    }
}
