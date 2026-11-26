<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Support\OrgScope;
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
        ]);
    }
}
