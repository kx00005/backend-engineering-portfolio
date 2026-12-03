<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:120'],
            'status' => ['sometimes', 'in:draft,active,on_hold,completed,cancelled'],
            'customer_id' => ['sometimes', 'integer'],
            'sort' => ['sometimes', 'in:name,code,created_at,due_date'],
            'direction' => ['sometimes', 'in:asc,desc'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = $this->organization($request)->projects()->with('customer:id,name');
        if (isset($filters['search'])) {
            $needle = '%'.mb_strtolower($filters['search']).'%';
            $query->where(fn ($builder) => $builder
                ->whereRaw('LOWER(name) LIKE ?', [$needle])
                ->orWhereRaw('LOWER(code) LIKE ?', [$needle]));
        }
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (isset($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        return response()->json(['data' => $query
            ->orderBy($filters['sort'] ?? 'created_at', $filters['direction'] ?? 'desc')
            ->paginate((int) ($filters['per_page'] ?? 15))]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validatedData($request);
        $project = DB::transaction(function () use ($request, $data): Project {
            $project = $this->organization($request)->projects()->create($data);
            $this->audit($request, 'project.created', $project);

            return $project;
        });

        return response()->json(['data' => $project->load('customer:id,name')], 201);
    }

    public function show(Request $request, int $organization, int $project): JsonResponse
    {
        return response()->json(['data' => $this->findProject($request, $organization, $project)->load('customer:id,name')]);
    }

    public function update(Request $request, int $organization, int $project): JsonResponse
    {
        $data = $this->validatedData($request, true);
        $record = DB::transaction(function () use ($request, $organization, $project, $data): Project {
            $record = $this->findProject($request, $organization, $project);
            $record->update($data);
            $this->audit($request, 'project.updated', $record);

            return $record->refresh();
        });

        return response()->json(['data' => $record->load('customer:id,name')]);
    }

    public function destroy(Request $request, int $organization, int $project): JsonResponse
    {
        abort_unless(in_array($request->attributes->get('current_membership')->role, ['owner', 'admin'], true), 403);
        DB::transaction(function () use ($request, $organization, $project): void {
            $record = $this->findProject($request, $organization, $project);
            $record->delete();
            $this->audit($request, 'project.archived', $record);
        });

        return response()->json([], 204);
    }

    private function validatedData(Request $request, bool $partial = false): array
    {
        $organization = $this->organization($request);
        $required = $partial ? 'sometimes|required' : 'required';

        return $request->validate([
            'name' => [$required, 'string', 'max:180'],
            'code' => [$required, 'string', 'max:40', Rule::unique('projects', 'code')->where('organization_id', $organization->id)->ignore($request->route('project'))],
            'customer_id' => ['sometimes', 'nullable', 'integer', Rule::exists('customers', 'id')->where(fn ($query) => $query->where('organization_id', $organization->id)->whereNull('deleted_at'))],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'status' => ['sometimes', 'in:draft,active,on_hold,completed,cancelled'],
            'start_date' => ['sometimes', 'nullable', 'date'],
            'due_date' => ['sometimes', 'nullable', 'date', 'after_or_equal:start_date'],
        ]);
    }

    private function organization(Request $request): Organization
    {
        return $request->attributes->get('current_organization');
    }

    private function findProject(Request $request, int $organizationId, int $projectId): Project
    {
        $organization = $this->organization($request);
        abort_unless((int) $organization->getKey() === $organizationId, 404);

        return $organization->projects()->findOrFail($projectId);
    }

    private function audit(Request $request, string $action, Project $project): void
    {
        AuditLog::create([
            'organization_id' => $project->organization_id,
            'actor_id' => $request->user()->id,
            'action' => $action,
            'subject_type' => Project::class,
            'subject_id' => $project->id,
            'metadata' => ['status' => $project->status],
            'created_at' => now(),
        ]);
    }
}
