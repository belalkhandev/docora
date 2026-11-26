<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Models\OrganizationActivity;
use App\Modules\Organizations\Support\OrgScope;
use Carbon\CarbonImmutable;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class OverviewController extends Controller
{
    public function __invoke(OrgScope $scope): Response
    {
        $organization = $scope->organization;

        return Inertia::render('Org/Overview', [
            'organization' => [
                'name' => $organization->name,
                'type' => $organization->type->label(),
                'status' => $organization->status->value,
                'verified' => $organization->verified_at !== null,
                'capabilities' => $organization->type->capabilities(),
            ],
            'role' => $scope->role->value,
            'stats' => [
                'doctors' => $organization->memberships()->where('status', MembershipStatus::Active->value)->count(),
                'invitations' => $organization->invitations()->open()->count(),
                'staff' => $organization->members()->count(),
                'seats' => (int) $organization->subscriptions()->where('ends_at', '>', now())->sum('seats'),
                'seatsUsed' => $organization->memberships()->where('status', MembershipStatus::Active->value)
                    ->whereHas('subscription', fn ($query) => $query->where('ends_at', '>', now()))->count(),
                'nextEnd' => ($next = $organization->subscriptions()->where('ends_at', '>', now())->min('ends_at')) ? CarbonImmutable::parse($next)->toIso8601String() : null,
            ],
            'activity' => OrganizationActivity::query()
                ->where('organization_id', $organization->id)
                ->latest('id')
                ->limit(8)
                ->get(['id', 'action', 'created_at'])
                ->map(fn (OrganizationActivity $entry): array => [
                    'id' => $entry->id,
                    'action' => $entry->action,
                    'at' => $entry->created_at->toIso8601String(),
                ])
                ->all(),
        ]);
    }
}
