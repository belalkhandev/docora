<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Enums\OrgRole;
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
        return Inertia::render('Org/Staff/Index', $this->staff->screen($scope));
    }

    public function store(Request $request, OrgScope $scope): RedirectResponse
    {
        $data = $request->validate(self::newRules());

        $this->staff->add($scope, $data['name'], $data['email'], $data['phone'], OrgRole::from($data['role']), $data['permissions'] ?? null);

        return back()->with('success', __('organizations::messages.staff_added'));
    }

    public function update(Request $request, int $id, OrgScope $scope): RedirectResponse
    {
        $data = $request->validate(self::accessRules());

        $this->staff->update($scope, $id, OrgRole::from($data['role']), $data['permissions'] ?? null);

        return back()->with('success', __('organizations::messages.staff_updated'));
    }

    /** @return array<string, mixed> */
    public static function newRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'regex:/^\+?[0-9]{10,15}$/'],
            ...self::accessRules(),
        ];
    }

    /** @return array<string, mixed> */
    public static function accessRules(): array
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
