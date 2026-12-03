<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:120'],
            'status' => ['sometimes', 'in:active,inactive'],
            'sort' => ['sometimes', 'in:name,created_at,updated_at'],
            'direction' => ['sometimes', 'in:asc,desc'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $organization = $this->organization($request);
        $query = $organization->customers();

        if (isset($filters['search'])) {
            $search = $filters['search'];
            $needle = '%'.mb_strtolower($search).'%';
            $query->where(fn ($builder) => $builder
                ->whereRaw('LOWER(name) LIKE ?', [$needle])
                ->orWhereRaw('LOWER(email) LIKE ?', [$needle]));
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $sort = $filters['sort'] ?? 'created_at';
        $direction = $filters['direction'] ?? 'desc';

        return response()->json([
            'data' => $query->orderBy($sort, $direction)->paginate((int) ($filters['per_page'] ?? 15)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeWrite($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'status' => ['sometimes', 'in:active,inactive'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $customer = DB::transaction(function () use ($request, $data): Customer {
            $organization = $this->organization($request);
            $customer = $organization->customers()->create($data);
            $this->audit($request, 'customer.created', $customer);
            return $customer;
        });

        return response()->json(['data' => $customer], 201);
    }

    public function show(Request $request, int $customer): JsonResponse
    {
        return response()->json(['data' => $this->findCustomer($request, $customer)]);
    }

    public function update(Request $request, int $customer): JsonResponse
    {
        $this->authorizeWrite($request);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'status' => ['sometimes', 'in:active,inactive'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $record = DB::transaction(function () use ($request, $customer, $data): Customer {
            $record = $this->findCustomer($request, $customer);
            $record->update($data);
            $this->audit($request, 'customer.updated', $record);
            return $record->refresh();
        });

        return response()->json(['data' => $record]);
    }

    public function destroy(Request $request, int $customer): JsonResponse
    {
        $this->authorizeWrite($request);
        DB::transaction(function () use ($request, $customer): void {
            $record = $this->findCustomer($request, $customer);
            $record->delete();
            $this->audit($request, 'customer.archived', $record);
        });

        return response()->json([], 204);
    }

    private function organization(Request $request): Organization
    {
        return $request->attributes->get('current_organization');
    }

    private function findCustomer(Request $request, int $id): Customer
    {
        return Customer::query()
            ->where('organization_id', $this->organization($request)->getKey())
            ->findOrFail($id);
    }

    private function authorizeWrite(Request $request): void
    {
        abort_unless(in_array($request->attributes->get('current_membership')->role, ['owner', 'admin'], true), 403);
    }

    private function audit(Request $request, string $action, Customer $customer): void
    {
        AuditLog::create([
            'organization_id' => $customer->organization_id,
            'actor_id' => $request->user()->id,
            'action' => $action,
            'subject_type' => Customer::class,
            'subject_id' => $customer->id,
            'metadata' => ['status' => $customer->status],
            'created_at' => now(),
        ]);
    }
}
