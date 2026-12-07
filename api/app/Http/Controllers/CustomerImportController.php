<?php

namespace App\Http\Controllers;

use App\Domain\Crm\Imports\CsvImportReader;
use App\Domain\Crm\Imports\ImportFieldCatalog;
use App\Http\Resources\Crm\CustomerImportResource;
use App\Jobs\ProcessCustomerImportJob;
use App\Models\CustomerImport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerImportController extends Controller
{
    public function store(Request $request, CsvImportReader $reader): JsonResponse
    {
        $this->authorize('customers.create');

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        /** @var UploadedFile $uploaded */
        $uploaded = $validated['file'];
        $contents = file_get_contents($uploaded->getRealPath());

        if ($contents === false) {
            abort(422, 'Import file could not be read.');
        }

        $hash = hash('sha256', $contents);
        $importId = (string) Str::uuid7();
        $path = 'imports/'.$importId.'.csv';

        Storage::disk('local')->put($path, $contents);

        $preview = $reader->read(Storage::disk('local')->path($path));

        $import = CustomerImport::query()->create([
            'id' => $importId,
            'created_by' => $request->user()?->id,
            'original_filename' => $uploaded->getClientOriginalName(),
            'stored_path' => $path,
            'file_hash' => $hash,
            'status' => CustomerImport::STATUS_UPLOADED,
            'mapping' => ImportFieldCatalog::suggestMapping($preview['headers']),
            'total_rows' => count($preview['rows']),
        ]);

        return response()->json([
            'data' => new CustomerImportResource($import),
            'meta' => [
                'headers' => $preview['headers'],
                'sample_rows' => array_slice($preview['rows'], 0, 5),
                'available_fields' => ImportFieldCatalog::fields(),
            ],
        ], 201);
    }

    public function show(CustomerImport $customerImport): CustomerImportResource
    {
        $this->authorize('customers.view');

        return new CustomerImportResource($customerImport);
    }

    public function updateMapping(Request $request, CustomerImport $customerImport): CustomerImportResource
    {
        $this->authorize('customers.create');

        $validated = $request->validate([
            'mapping' => ['required', 'array'],
        ]);

        /** @var array<string, string|null> $mapping */
        $mapping = $validated['mapping'];

        $customerImport->update([
            'mapping' => $mapping,
            'status' => CustomerImport::STATUS_MAPPED,
        ]);

        return new CustomerImportResource($customerImport->fresh() ?? $customerImport);
    }

    public function dryRun(CustomerImport $customerImport): JsonResponse
    {
        $this->authorize('customers.create');

        ProcessCustomerImportJob::dispatchSync(
            $customerImport->company_id,
            $customerImport->id,
            false,
        );

        return response()->json([
            'data' => new CustomerImportResource($customerImport->fresh() ?? $customerImport),
        ]);
    }

    public function commit(CustomerImport $customerImport): JsonResponse
    {
        $this->authorize('customers.create');

        $customerImport->update([
            'status' => CustomerImport::STATUS_PROCESSING,
            'started_at' => now(),
        ]);

        ProcessCustomerImportJob::dispatch(
            $customerImport->company_id,
            $customerImport->id,
            true,
        );

        return response()->json([
            'data' => new CustomerImportResource($customerImport->fresh() ?? $customerImport),
        ], 202);
    }

    public function errors(CustomerImport $customerImport): StreamedResponse
    {
        $this->authorize('customers.view');

        $filename = 'import-errors-'.$customerImport->id.'.csv';

        return response()->streamDownload(function () use ($customerImport): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['row', 'errors', 'external_id', 'first_name', 'last_name', 'phone', 'vehicle_plate']);

            foreach ($customerImport->error_rows ?? [] as $errorRow) {
                $data = is_array($errorRow['data'] ?? null) ? $errorRow['data'] : [];
                fputcsv($handle, [
                    $errorRow['row'] ?? '',
                    implode('; ', $errorRow['errors'] ?? []),
                    $data['external_id'] ?? '',
                    $data['first_name'] ?? '',
                    $data['last_name'] ?? '',
                    $data['phone'] ?? '',
                    $data['vehicle_plate'] ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
