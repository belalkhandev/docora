<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Data\OrganizationSettingsData;
use App\Modules\Organizations\Enums\OrgCapability;
use App\Modules\Organizations\Services\OrgActivityLogger;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class SettingsController extends Controller
{
    public function edit(OrgScope $scope): Response
    {
        $organization = $scope->organization;

        return Inertia::render('Org/Settings', [
            'organization' => [
                'name' => $organization->name,
                'name_bn' => $organization->name_bn,
                'phone' => $organization->phone,
                'email' => $organization->email,
                'address' => $organization->address,
                'type' => $organization->type->label(),
                'trade_license_no' => $organization->trade_license_no,
                'dgda_license_no' => $organization->dgda_license_no,
            ],
            'letterhead' => $organization->type->can(OrgCapability::Letterhead) ? [
                'enabled' => false, 'name' => '', 'subtitle' => '', 'address' => '', 'phone' => '', 'email' => '', 'show_logo' => true,
                ...($organization->settings['letterhead'] ?? []),
            ] : null,
            'hasLogo' => $organization->logo_path !== null,
        ]);
    }

    public function letterhead(Request $request, OrgScope $scope, OrgActivityLogger $activity): RedirectResponse
    {
        $organization = $scope->organization;
        abort_unless($organization->type->can(OrgCapability::Letterhead), 404);

        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'name' => ['nullable', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:160'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:255'],
            'show_logo' => ['required', 'boolean'],
        ]);

        $organization->update(['settings' => [...($organization->settings ?? []), 'letterhead' => $data]]);
        $activity->log($organization->id, $scope->userId, 'organization.letterhead', $organization, ['enabled' => $data['enabled']]);

        return back()->with('success', 'Letterhead saved.');
    }

    public function update(OrganizationSettingsData $data, OrgScope $scope, OrgActivityLogger $activity): RedirectResponse
    {
        $organization = $scope->organization;
        $organization->update($data->toArray());

        if ($organization->wasChanged()) {
            $activity->log($organization->id, $scope->userId, 'organization.updated', $organization, ['fields' => array_keys($organization->getChanges())]);
        }

        return back()->with('success', __('organizations::messages.settings_saved'));
    }
}
