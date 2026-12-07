<?php

namespace App\Http\Controllers;

use App\Domain\Crm\Actions\ArchiveCustomer;
use App\Domain\Crm\Actions\MergeCustomers;
use App\Domain\Crm\Support\CustomerSearch;
use App\Domain\Crm\Support\DuplicateCustomerDetector;
use App\Http\Requests\Crm\MergeCustomersRequest;
use App\Http\Requests\Crm\StoreCustomerRequest;
use App\Http\Requests\Crm\UpdateCustomerRequest;
use App\Http\Resources\Crm\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CustomerController extends Controller
{
    public function index(Request $request, CustomerSearch $search): AnonymousResourceCollection
    {
        $this->authorize('customers.view');

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'type' => ['nullable', 'in:private,business'],
            'archived' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Customer::query()
            ->withCount(['vehicles', 'workOrders'])
            ->orderByDesc('updated_at');

        if (array_key_exists('archived', $validated)) {
            if ($validated['archived']) {
                $query->whereNotNull('archived_at');
            } else {
                $query->whereNull('archived_at');
            }
        } else {
            $query->whereNull('archived_at');
        }

        if (! empty($validated['type'])) {
            $query->where('type', $validated['type']);
        }

        $search->apply($query, $validated['q'] ?? null);

        $perPage = $validated['per_page'] ?? 25;

        return CustomerResource::collection(
            $query->paginate($perPage)->withQueryString(),
        );
    }

    public function store(
        StoreCustomerRequest $request,
        DuplicateCustomerDetector $duplicateDetector,
    ): JsonResponse {
        $this->authorize('customers.create');

        $customer = Customer::query()->create($request->validated());
        $duplicates = $duplicateDetector->findByPhone(
            $customer->phone,
            $customer->mobile,
            $customer->id,
        );

        return response()->json([
            'data' => new CustomerResource($customer),
            'meta' => [
                'duplicate_warnings' => CustomerResource::collection($duplicates)->resolve(),
            ],
        ], 201);
    }

    public function show(Customer $customer): CustomerResource
    {
        $this->authorize('customers.view');

        $customer->loadCount(['vehicles', 'workOrders']);

        return new CustomerResource($customer);
    }

    public function update(
        UpdateCustomerRequest $request,
        Customer $customer,
        DuplicateCustomerDetector $duplicateDetector,
    ): JsonResponse {
        $this->authorize('customers.update');

        $customer->update($request->validated());
        $customer->refresh();

        $duplicates = $duplicateDetector->findByPhone(
            $customer->phone,
            $customer->mobile,
            $customer->id,
        );

        return response()->json([
            'data' => new CustomerResource($customer),
            'meta' => [
                'duplicate_warnings' => CustomerResource::collection($duplicates)->resolve(),
            ],
        ]);
    }

    public function destroy(Customer $customer): JsonResponse
    {
        $this->authorize('customers.delete');

        $customer->delete();

        return response()->json(null, 204);
    }

    public function archive(Customer $customer, ArchiveCustomer $archiveCustomer): CustomerResource
    {
        $this->authorize('customers.update');

        return new CustomerResource($archiveCustomer->execute($customer));
    }

    public function merge(MergeCustomersRequest $request, MergeCustomers $mergeCustomers): CustomerResource
    {
        $this->authorize('customers.update');

        /** @var Customer $source */
        $source = Customer::query()->findOrFail($request->validated('source_id'));
        /** @var Customer $target */
        $target = Customer::query()->findOrFail($request->validated('target_id'));

        $merged = $mergeCustomers->execute($source, $target);
        $merged->loadCount(['vehicles', 'workOrders']);

        return new CustomerResource($merged);
    }

    public function duplicateCheck(Request $request, DuplicateCustomerDetector $duplicateDetector): JsonResponse
    {
        $this->authorize('customers.create');

        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:50'],
            'mobile' => ['nullable', 'string', 'max:50'],
            'exclude_id' => ['nullable', 'uuid'],
        ]);

        $duplicates = $duplicateDetector->findByPhone(
            $validated['phone'] ?? null,
            $validated['mobile'] ?? null,
            $validated['exclude_id'] ?? null,
        );

        return response()->json([
            'data' => CustomerResource::collection($duplicates),
        ]);
    }
}
