<?php

namespace App\Domain\Crm\Actions;

use App\Models\Customer;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class MergeCustomers
{
    public function execute(Customer $source, Customer $target): Customer
    {
        if ($source->id === $target->id) {
            throw new InvalidArgumentException('Source and target customer must differ.');
        }

        if ($source->company_id !== $target->company_id) {
            throw new InvalidArgumentException('Customers must belong to the same company.');
        }

        return DB::transaction(function () use ($source, $target): Customer {
            Vehicle::query()
                ->where('customer_id', $source->id)
                ->update(['customer_id' => $target->id]);

            WorkOrder::query()
                ->where('customer_id', $source->id)
                ->update(['customer_id' => $target->id]);

            $mergedNotes = collect([$target->notes, $source->notes])
                ->filter(fn (?string $note): bool => filled($note))
                ->implode("\n---\n");

            $mergedTags = array_values(array_unique(array_merge(
                $target->tags ?? [],
                $source->tags ?? [],
            )));

            $target->update([
                'notes' => $mergedNotes !== '' ? $mergedNotes : $target->notes,
                'tags' => $mergedTags,
            ]);

            $source->delete();

            return $target->fresh() ?? $target;
        });
    }
}
