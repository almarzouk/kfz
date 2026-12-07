<?php

namespace App\Domain\Crm\Imports;

use App\Domain\Crm\Actions\RecordConsent;
use App\Models\Customer;
use App\Models\CustomerImport;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class CustomerImportProcessor
{
    public function __construct(
        private CsvImportReader $reader,
        private ImportDedupeMatcher $matcher,
        private RecordConsent $recordConsent,
    ) {}

    public function process(CustomerImport $import, bool $commit): CustomerImport
    {
        if ($import->mapping === null) {
            throw new RuntimeException('Import mapping is missing.');
        }

        $dataset = $this->reader->read(Storage::disk('local')->path($import->stored_path));
        $rows = $dataset['rows'];

        $import->update([
            'status' => $commit ? CustomerImport::STATUS_PROCESSING : CustomerImport::STATUS_DRY_RUN,
            'total_rows' => count($rows),
            'processed_rows' => 0,
            'started_at' => now(),
            'completed_at' => null,
            'stats' => $this->emptyStats(count($rows)),
            'dedupe_report' => [],
            'error_rows' => [],
        ]);

        $stats = $this->emptyStats(count($rows));
        $dedupeReport = [];
        $errorRows = [];

        foreach ($rows as $index => $rawRow) {
            $rowNumber = $index + 2;
            /** @var array<string, string|null> $mapping */
            $mapping = $import->mapping ?? [];
            $mapped = $this->mapRow($rawRow, $mapping);
            $errors = $this->matcher->validateRow($mapped);

            if ($errors !== []) {
                $errorRows[] = [
                    'row' => $rowNumber,
                    'data' => $mapped,
                    'errors' => $errors,
                ];
                $stats['error_rows']++;
                $this->tickProgress($import, $stats, $dedupeReport, $errorRows, $index + 1);

                continue;
            }

            $match = $this->matcher->matchCustomer($mapped);

            if ($match['reason'] !== null) {
                $dedupeReport[] = [
                    'row' => $rowNumber,
                    'reason' => $match['reason'],
                    'matched_customer_id' => $match['customer']?->id,
                ];
                $stats['duplicate_rows']++;
            }

            if ($commit) {
                try {
                    $this->commitRow($mapped, $match, $stats);
                } catch (Throwable $exception) {
                    $errorRows[] = [
                        'row' => $rowNumber,
                        'data' => $mapped,
                        'errors' => [$exception->getMessage()],
                    ];
                    $stats['error_rows']++;
                }
            } else {
                $this->simulateRow($match, $mapped, $stats);
            }

            $this->tickProgress($import, $stats, $dedupeReport, $errorRows, $index + 1);
        }

        $import->update([
            'status' => CustomerImport::STATUS_COMPLETED,
            'processed_rows' => count($rows),
            'stats' => $stats,
            'dedupe_report' => $dedupeReport,
            'error_rows' => $errorRows,
            'completed_at' => now(),
        ]);

        return $import->fresh() ?? $import;
    }

    /**
     * @param  array<string, string|null>  $rawRow
     * @param  array<string, string|null>  $mapping
     * @return array<string, string|null>
     */
    private function mapRow(array $rawRow, array $mapping): array
    {
        $mapped = [];

        foreach (ImportFieldCatalog::fields() as $field) {
            $header = $mapping[$field] ?? null;
            $mapped[$field] = $header !== null ? ($rawRow[$header] ?? null) : null;
        }

        return $mapped;
    }

    /**
     * @param  array{action: string, customer: Customer|null, reason: string|null}  $match
     * @param  array<string, string|null>  $mapped
     * @param  array<string, int>  $stats
     */
    private function simulateRow(array $match, array $mapped, array &$stats): void
    {
        if ($match['action'] === 'create') {
            $stats['created_customers']++;
        } else {
            $stats['updated_customers']++;
        }

        $vehicle = $this->matcher->vehiclePayload($mapped);

        if ($vehicle === null) {
            return;
        }

        if ($this->matcher->vehicleExists($vehicle['plate'])) {
            $stats['skipped_vehicles']++;

            return;
        }

        $stats['created_vehicles']++;
    }

    /**
     * @param  array{action: string, customer: Customer|null, reason: string|null}  $match
     * @param  array<string, string|null>  $mapped
     * @param  array<string, int>  $stats
     */
    private function commitRow(array $mapped, array $match, array &$stats): void
    {
        DB::transaction(function () use ($mapped, $match, &$stats): void {
            $payload = $this->matcher->customerPayload($mapped);

            if ($match['action'] === 'create') {
                $customer = Customer::query()->create($payload);
                $stats['created_customers']++;
            } else {
                $customer = $match['customer'];
                assert($customer instanceof Customer);
                $customer->update($payload);
                $stats['updated_customers']++;
            }

            $this->applyConsentImport($customer, $mapped);

            $vehiclePayload = $this->matcher->vehiclePayload($mapped);

            if ($vehiclePayload === null) {
                return;
            }

            if ($this->matcher->vehicleExists($vehiclePayload['plate'])) {
                $stats['skipped_vehicles']++;

                return;
            }

            Vehicle::query()->create([
                ...$vehiclePayload,
                'customer_id' => $customer->id,
            ]);
            $stats['created_vehicles']++;
        });
    }

    /** @param array<string, string|null> $mapped */
    private function applyConsentImport(Customer $customer, array $mapped): void
    {
        $raw = $this->matcher->value($mapped, 'consent_sms');

        if ($raw === null) {
            return;
        }

        $normalized = strtolower($raw);
        $granted = in_array($normalized, ['1', 'true', 'yes', 'ja', 'y', 'x'], true);

        $this->recordConsent->executeSystem($customer, [
            'channel' => 'sms',
            'granted' => $granted,
            'source' => 'import',
            'proof' => 'CSV import: consent_sms='.$raw,
        ]);
    }

    /**
     * @param  array<string, int>  $stats
     * @param  list<array<string, mixed>>  $dedupeReport
     * @param  list<array<string, mixed>>  $errorRows
     */
    private function tickProgress(
        CustomerImport $import,
        array $stats,
        array $dedupeReport,
        array $errorRows,
        int $processedRows,
    ): void {
        $tickEvery = ($import->total_rows ?? 0) >= 1000 ? 500 : 50;

        if ($processedRows % $tickEvery !== 0 && $processedRows !== $import->total_rows) {
            return;
        }

        $import->update([
            'processed_rows' => $processedRows,
            'stats' => $stats,
            'dedupe_report' => $dedupeReport,
            'error_rows' => $errorRows,
        ]);
    }

    /** @return array<string, int> */
    private function emptyStats(int $totalRows): array
    {
        return [
            'total_rows' => $totalRows,
            'processed_rows' => 0,
            'created_customers' => 0,
            'updated_customers' => 0,
            'skipped_customers' => 0,
            'created_vehicles' => 0,
            'skipped_vehicles' => 0,
            'error_rows' => 0,
            'duplicate_rows' => 0,
        ];
    }
}
