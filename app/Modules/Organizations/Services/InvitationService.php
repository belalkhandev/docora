<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Services;

use App\Modules\Auth\Support\PhoneNumber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\InvitationStatus;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Jobs\OrgDrugFanout;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\OrganizationInvitation;
use App\Modules\Organizations\Support\OrgScope;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Services\SmsService;
use App\Modules\Sms\Support\SmsNumbers;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class InvitationService
{
    public const string TOKEN_SESSION_KEY = 'org.invite_token';

    public function __construct(
        private OrganizationDirectory $directory,
        private OrgActivityLogger $activity,
        private SmsService $sms,
        private OrgPublicPages $pages,
        private ManagedChambers $chambers,
    ) {}

    /**
     * Invite a doctor by phone or BMDC registration number.
     */
    public function invite(OrgScope $scope, string $by, string $value): OrganizationInvitation
    {
        $organization = $scope->organization;

        if (! $organization->isActive()) {
            throw ValidationException::withMessages(['value' => __('organizations::messages.not_approved')]);
        }

        $limit = (int) config('b2b.invites_per_day');

        if ($organization->invitations()->where('created_at', '>=', now()->startOfDay())->count() >= $limit) {
            throw ValidationException::withMessages(['value' => __('organizations::messages.invite_limit', ['limit' => $limit])]);
        }

        [$phone, $doctor] = $by === 'bmdc' ? $this->byRegistration($value) : $this->byPhone($value);

        if ($doctor && OrganizationDoctor::query()->where('organization_id', $organization->id)->where('doctor_id', $doctor->id)->where('status', MembershipStatus::Active->value)->exists()) {
            throw ValidationException::withMessages(['value' => __('organizations::messages.already_member')]);
        }

        $alreadyOpen = $organization->invitations()->open()
            ->where(fn ($query) => $query->where('phone', $phone)->when($doctor, fn ($inner) => $inner->orWhere('doctor_id', $doctor->id)))
            ->exists();

        if ($alreadyOpen) {
            throw ValidationException::withMessages(['value' => __('organizations::messages.already_invited')]);
        }

        return DB::transaction(function () use ($scope, $phone, $doctor): OrganizationInvitation {
            $token = Str::random(40);

            $invitation = $scope->organization->invitations()->create([
                'phone' => $phone,
                'doctor_id' => $doctor?->id,
                'invited_by' => $scope->userId,
                'token' => $this->hash($token),
                'expires_at' => now()->addDays((int) config('b2b.invite_days')),
            ]);

            $this->notify($invitation, $token);
            $this->activity->log($scope->organizationId(), $scope->userId, 'invitation.sent', $invitation, ['phone' => $phone, 'doctor_id' => $doctor?->id]);

            return $invitation;
        });
    }

    public function resend(OrgScope $scope, int $id): OrganizationInvitation
    {
        return DB::transaction(function () use ($scope, $id): OrganizationInvitation {
            $invitation = $this->ownedPending($scope, $id);
            $token = Str::random(40);

            $invitation->update(['token' => $this->hash($token), 'expires_at' => now()->addDays((int) config('b2b.invite_days'))]);

            $this->notify($invitation, $token);
            $this->activity->log($scope->organizationId(), $scope->userId, 'invitation.resent', $invitation);

            return $invitation;
        });
    }

    public function cancel(OrgScope $scope, int $id): void
    {
        DB::transaction(function () use ($scope, $id): void {
            $invitation = $this->ownedPending($scope, $id);
            $invitation->update(['status' => InvitationStatus::Cancelled, 'responded_at' => now()]);

            $this->activity->log($scope->organizationId(), $scope->userId, 'invitation.cancelled', $invitation);
        });
    }

    /**
     * Look up an open invitation by the token from the SMS link.
     */
    public function findByToken(string $token): ?OrganizationInvitation
    {
        $invitation = OrganizationInvitation::query()->with('organization')->where('token', $this->hash($token))->first();

        return $invitation?->isOpen() && $invitation->organization->isActive() ? $invitation : null;
    }

    /**
     * Tie an invitation to the doctor who opened its link, even if they signed up with another phone.
     */
    public function claim(Doctor $doctor, string $token): ?OrganizationInvitation
    {
        $invitation = $this->findByToken($token);

        if ($invitation === null || ($invitation->doctor_id !== null && $invitation->doctor_id !== $doctor->id)) {
            return null;
        }

        $invitation->update(['doctor_id' => $doctor->id]);

        return $invitation;
    }

    /**
     * Claim the token a doctor brought in from an invitation link, if any, once they are signed in.
     */
    public function claimFromSession(Doctor $doctor): void
    {
        $token = session()->pull(self::TOKEN_SESSION_KEY);

        if (is_string($token)) {
            $this->claim($doctor, $token);
        }
    }

    /** @param  list<int>  $chamberIds  the doctor's own chambers the organization may take appointments for */
    public function accept(Doctor $doctor, int $id, bool $showOnOrgPage, bool $catalogEnabled, bool $appointmentsEnabled = false, array $chamberIds = []): OrganizationDoctor
    {
        $membership = DB::transaction(function () use ($doctor, $id, $showOnOrgPage, $catalogEnabled, $appointmentsEnabled, $chamberIds): OrganizationDoctor {
            $invitation = $this->openFor($doctor, $id);

            $membership = OrganizationDoctor::query()->updateOrCreate(
                ['organization_id' => $invitation->organization_id, 'doctor_id' => $doctor->id],
                [
                    'status' => MembershipStatus::Active,
                    'subscription_id' => null,
                    'catalog_enabled' => $catalogEnabled,
                    'show_on_org_page' => $showOnOrgPage,
                    'consent_version' => (string) config('b2b.consent_version'),
                    'joined_at' => now(),
                    'ended_at' => null,
                ],
            );

            $this->chambers->share($membership, $appointmentsEnabled, $chamberIds);

            $invitation->update(['status' => InvitationStatus::Accepted, 'doctor_id' => $doctor->id, 'accepted_at' => now(), 'responded_at' => now()]);

            // Other open invitations from the same organization are now moot.
            OrganizationInvitation::query()->open()
                ->where('organization_id', $invitation->organization_id)
                ->whereKeyNot($invitation->id)
                ->where(fn ($query) => $query->where('doctor_id', $doctor->id)->orWhereIn('phone', PhoneNumber::variants((string) $doctor->phone)))
                ->update(['status' => InvitationStatus::Cancelled->value, 'responded_at' => now()]);

            $this->activity->log($invitation->organization_id, $doctor->user_id, 'doctor.joined', $membership, [
                'consent_version' => $membership->consent_version,
                'show_on_org_page' => $showOnOrgPage,
                'catalog_enabled' => $catalogEnabled,
                'appointments_enabled' => $appointmentsEnabled,
            ]);

            if ($catalogEnabled) {
                OrgDrugFanout::dispatch($invitation->organization_id, 'upsert', null, [$doctor->id])->afterCommit();
            }

            return $membership;
        });

        $this->directory->forget($doctor->id);
        $this->pages->forget($membership->organization_id);

        return $membership;
    }

    public function decline(Doctor $doctor, int $id): void
    {
        DB::transaction(function () use ($doctor, $id): void {
            $invitation = $this->openFor($doctor, $id);
            $invitation->update(['status' => InvitationStatus::Declined, 'doctor_id' => $doctor->id, 'responded_at' => now()]);

            $this->activity->log($invitation->organization_id, $doctor->user_id, 'invitation.declined', $invitation);
        });
    }

    /** @return array{0: string, 1: ?Doctor} */
    private function byPhone(string $value): array
    {
        $phone = SmsNumbers::normalize($value);

        if ($phone === null) {
            throw ValidationException::withMessages(['value' => __('organizations::messages.invalid_phone')]);
        }

        $variants = PhoneNumber::variants($phone);
        $doctor = Doctor::query()
            ->whereIn('phone', $variants)
            ->orWhereHas('user', fn ($query) => $query->whereIn('phone', $variants))
            ->first();

        return [$phone, $doctor];
    }

    /** @return array{0: string, 1: Doctor} */
    private function byRegistration(string $value): array
    {
        $doctor = Doctor::query()->where('registration_number', trim($value))->first();
        $phone = $doctor ? SmsNumbers::normalize((string) ($doctor->phone ?: $doctor->user?->phone)) : null;

        if ($doctor === null) {
            throw ValidationException::withMessages(['value' => __('organizations::messages.doctor_not_found')]);
        }

        if ($phone === null) {
            throw ValidationException::withMessages(['value' => __('organizations::messages.doctor_no_phone')]);
        }

        return [$phone, $doctor];
    }

    private function notify(OrganizationInvitation $invitation, string $token): void
    {
        $name = $invitation->organization->name;
        $url = url("/join/org/{$token}");

        // shortcut: invite SMS go through the platform balance until organizations get their own wallet with seats in phase 4.
        $this->sms->queue($invitation->phone, SmsKind::Invitation, __(
            $invitation->doctor_id ? 'organizations::messages.sms_invite_known' : 'organizations::messages.sms_invite_new',
            ['name' => $name, 'url' => $url],
            'en',
        ));
    }

    private function ownedPending(OrgScope $scope, int $id): OrganizationInvitation
    {
        $invitation = $scope->organization->invitations()->lockForUpdate()->findOrFail($id);

        if ($invitation->status !== InvitationStatus::Pending) {
            throw ValidationException::withMessages(['invitation' => __('organizations::messages.invite_gone')]);
        }

        return $invitation;
    }

    private function openFor(Doctor $doctor, int $id): OrganizationInvitation
    {
        $invitation = $this->directory->openInvitationsFor($doctor)->with('organization')->lockForUpdate()->find($id);

        if ($invitation === null) {
            throw ValidationException::withMessages(['invitation' => __('organizations::messages.invite_gone')]);
        }

        return $invitation;
    }

    private function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
