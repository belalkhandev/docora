<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\Services\StaffService;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class StaffController extends Controller
{
    public function __construct(private readonly StaffService $staff) {}

    public function index(OrgScope $scope): Response
    {
        return Inertia::render('Org/Staff/Index', [
            'staff' => $this->staff->list($scope)->map(fn (OrganizationMember $member): array => [
                'id' => $member->id,
                'name' => $member->user->name,
                'email' => $member->user->email,
                'phone' => $member->user->phone,
                'role' => $member->role->value,
                'permissions' => array_column($member->effectivePermissions(), 'value'),
                'is_you' => $member->user_id === $scope->userId,
            ])->values()->all(),
            'roles' => array_map(fn (OrgRole $role): array => [
                'value' => $role->value,
                'label' => $role->label(),
                'fixed' => $role->hasFixedPermissions(),
                'permissions' => array_column($role->permissions(), 'value'),
            ], OrgRole::cases()),
            'permissions' => collect(OrgPermission::cases())
                ->filter(fn (OrgPermission $permission): bool => $permission->capability() === null || $scope->organization->type->can($permission->capability()))
                ->map(fn (OrgPermission $permission): array => ['value' => $permission->value, 'label' => $permission->label(), 'grantable' => $scope->can($permission)])
                ->values()->all(),
            'isOwner' => $scope->role === OrgRole::Owner,
        ]);
    }

    public function store(Request $request, OrgScope $scope): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'regex:/^\+?[0-9]{10,15}$/'],
            ...$this->accessRules(),
        ]);

        $this->staff->add($scope, $data['name'], $data['email'], $data['phone'], OrgRole::from($data['role']), $data['permissions'] ?? null);

        return back()->with('success', __('organizations::messages.staff_added'));
    }

    public function update(Request $request, int $id, OrgScope $scope): RedirectResponse
    {
        $data = $request->validate($this->accessRules());

        $this->staff->update($scope, $id, OrgRole::from($data['role']), $data['permissions'] ?? null);

        return back()->with('success', __('organizations::messages.staff_updated'));
    }

    /** @return array<string, mixed> */
    private function accessRules(): array
    {
        return [
            'role' => ['required', Rule::enum(OrgRole::class)],
            'permissions' => ['nullable', 'array', 'min:1'],
            'permissions.*' => [Rule::enum(OrgPermission::class)],
        ];
    }

    public function destroy(int $id, OrgScope $scope): RedirectResponse
    {
        $this->staff->remove($scope, $id);

        return back()->with('success', __('organizations::messages.staff_removed'));
    }
}
