<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Data\NewDoctorData;
use App\Modules\Organizations\Services\InvitationService;
use App\Modules\Organizations\Services\MembershipService;
use App\Modules\Organizations\Services\OrgBillingService;
use App\Modules\Organizations\Services\OrgDoctorScreens;
use App\Modules\Organizations\Services\OrgDoctorService;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class DoctorController extends Controller
{
    public const array INVITE_RULES = [
        'by' => ['required', 'in:phone,bmdc'],
        'value' => ['required', 'string', 'max:30'],
    ];

    public function __construct(
        private readonly InvitationService $invitations,
        private readonly MembershipService $memberships,
        private readonly OrgBillingService $seats,
    ) {}

    public function index(OrgScope $scope, OrgDoctorScreens $screens): Response
    {
        return Inertia::render('Org/Doctors/Index', $screens->index($scope));
    }

    public function store(NewDoctorData $data, OrgScope $scope, OrgDoctorService $doctors): RedirectResponse
    {
        $doctors->add($scope, $data);

        return back()->with('success', __('organizations::messages.doctor_added'));
    }

    public function invite(Request $request, OrgScope $scope): RedirectResponse
    {
        $data = $request->validate(self::INVITE_RULES);

        $this->invitations->invite($scope, $data['by'], $data['value']);

        return back()->with('success', __('organizations::messages.invite_sent'));
    }

    public function resend(int $id, OrgScope $scope): RedirectResponse
    {
        $this->invitations->resend($scope, $id);

        return back()->with('success', __('organizations::messages.invite_resent'));
    }

    public function cancel(int $id, OrgScope $scope): RedirectResponse
    {
        $this->invitations->cancel($scope, $id);

        return back()->with('success', __('organizations::messages.invite_cancelled'));
    }

    public function seat(Request $request, int $id, OrgScope $scope): RedirectResponse
    {
        $data = $request->validate(['subscription_id' => ['nullable', 'integer']]);
        $this->seats->assign($scope, $id, isset($data['subscription_id']) ? (int) $data['subscription_id'] : null);

        return back()->with('success', isset($data['subscription_id']) ? 'Seat assigned.' : 'Seat freed.');
    }

    public function remove(int $id, OrgScope $scope): RedirectResponse
    {
        $this->memberships->remove($scope, $id);

        return back()->with('success', __('organizations::messages.doctor_removed'));
    }
}
