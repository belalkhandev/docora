<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Organizations\Data\OrganizationInputData;
use App\Modules\Organizations\Enums\OrganizationStatus;
use App\Modules\Organizations\Enums\OrganizationType;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Services\OrganizationAdminService;
use App\Support\Http\Paginate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class OrganizationController extends Controller
{
    public function __construct(private readonly OrganizationAdminService $organizations) {}

    public function index(Request $request): Response
    {
        $filters = [
            'search' => is_string($search = $request->query('search')) ? $search : null,
            'status' => is_string($status = $request->query('status')) ? $status : null,
            'type' => is_string($type = $request->query('type')) ? $type : null,
        ];

        $page = $this->organizations->paginate($filters['search'], $filters['status'], $filters['type'], max(1, (int) $request->query('page', 1)));
        $page->through($this->summary(...));

        return Inertia::render('Admin/Organizations/Index', [
            'organizations' => Paginate::props($page),
            'filters' => $filters,
            'types' => $this->types(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Organizations/Form', ['types' => $this->types()]);
    }

    public function store(Request $request, OrganizationInputData $data): RedirectResponse
    {
        $this->organizations->create($data, (int) $request->user()->id);

        return redirect()->route('admin.organizations.index')->with('status', 'Organization created.');
    }

    public function status(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate(['status' => ['required', Rule::enum(OrganizationStatus::class)]]);

        $this->organizations->setStatus($id, OrganizationStatus::from($validated['status']), (int) $request->user()->id);

        return back()->with('status', 'Organization updated.');
    }

    /** @return list<array{value: string, label: string}> */
    private function types(): array
    {
        return array_map(fn (OrganizationType $type): array => ['value' => $type->value, 'label' => $type->label()], OrganizationType::cases());
    }

    /** @return array<string, mixed> */
    private function summary(Organization $organization): array
    {
        $owner = $organization->members->first()?->user;

        return [
            'id' => $organization->id,
            'name' => $organization->name,
            'type' => $organization->type->value,
            'type_label' => $organization->type->label(),
            'status' => $organization->status->value,
            'phone' => $organization->phone,
            'verified_at' => $organization->verified_at?->toIso8601String(),
            'created_at' => $organization->created_at?->toIso8601String(),
            'owner' => $owner ? ['id' => $owner->id, 'name' => $owner->name, 'email' => $owner->email, 'phone' => $owner->phone] : null,
        ];
    }
}
