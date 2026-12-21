<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Auth\Support\PhoneNumber;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Doctors\Actions\RegisterDoctorAction;
use App\Modules\Doctors\Actions\SyncDoctorIndexAction;
use App\Modules\Doctors\Data\RegisterDoctorData;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Data\NewDoctorData;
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

/**
 * Doctors an organization registers itself. Someone who is already on Docora has to accept an invitation instead.
 */
final readonly class OrgDoctorService
{
    public function __construct(
        private RegisterDoctorAction $register,
        private SyncDoctorIndexAction $index,
        private OrganizationDirectory $directory,
        private OrgActivityLogger $activity,
        private OrgPublicPages $pages,
        private SmsService $sms,
    ) {}

    public function add(OrgScope $scope, NewDoctorData $data): OrganizationDoctor
    {
        $organization = $scope->organization;

        if (! $organization->isActive()) {
            throw ValidationException::withMessages(['full_name' => __('organizations::messages.not_approved')]);
        }

        $phone = SmsNumbers::normalize($data->phone);

        if ($phone === null) {
            throw ValidationException::withMessages(['phone' => __('organizations::messages.invalid_phone')]);
        }

        $this->guardNew($data, $phone);

        $password = Str::password(10, symbols: false);

        $membership = DB::transaction(function () use ($scope, $organization, $data, $phone, $password): OrganizationDoctor {
            $user = $this->register->handle(new RegisterDoctorData(
                title: $data->title,
                full_name: $data->full_name,
                email: $data->email,
                phone: $phone,
                gender: $data->gender,
                doctor_type: $data->doctor_type,
                registration_number: trim($data->registration_number),
                password: $password,
            ), sendCode: false);

            $doctor = Doctor::query()->where('user_id', $user->id)->sole();
            $doctor->update(['degrees' => $data->degrees ?? '']);
            $doctor->syncSpecialties(Specialty::idsFor($data->specialties));
            $this->index->handle($doctor);

            $membership = OrganizationDoctor::query()->create([
                'organization_id' => $organization->id,
                'doctor_id' => $doctor->id,
                'status' => MembershipStatus::Active,
                'catalog_enabled' => true,
                'show_on_org_page' => true,
                'appointments_enabled' => true,
                'joined_at' => now(),
            ]);

            OrganizationInvitation::query()->open()
                ->where('organization_id', $organization->id)
                ->whereIn('phone', PhoneNumber::variants($phone))
                ->update(['status' => InvitationStatus::Cancelled->value, 'responded_at' => now()]);

            $this->activity->log($organization->id, $scope->userId, 'doctor.added', $membership, ['doctor_id' => $doctor->id]);

            $this->sms->queue($phone, SmsKind::Invitation, __('organizations::messages.sms_doctor_added', [
                'name' => $organization->name,
                'url' => url('/login'),
                'email' => $data->email,
                'password' => $password,
            ], 'en'));

            OrgDrugFanout::dispatch($organization->id, 'upsert', null, [$doctor->id])->afterCommit();

            return $membership;
        });

        $this->directory->forget($membership->doctor_id);
        $this->pages->forget($organization->id);

        return $membership;
    }

    private function guardNew(NewDoctorData $data, string $phone): void
    {
        $variants = PhoneNumber::variants($phone);
        $errors = [];

        if (User::query()->where('email', $data->email)->exists()) {
            $errors['email'] = __('organizations::messages.doctor_exists');
        }

        if (User::query()->whereIn('phone', $variants)->exists() || Doctor::query()->whereIn('phone', $variants)->exists()) {
            $errors['phone'] = __('organizations::messages.doctor_exists');
        }

        if (Doctor::query()->where('registration_number', trim($data->registration_number))->exists()) {
            $errors['registration_number'] = __('organizations::messages.doctor_exists');
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
