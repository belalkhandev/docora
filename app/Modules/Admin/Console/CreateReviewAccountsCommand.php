<?php

namespace App\Modules\Admin\Console;

use App\Modules\Appointments\Data\AppointmentInputData;
use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Services\AppointmentWriter;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\Area;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Chambers\Enums\Weekday;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Actions\SyncDoctorIndexAction;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Organizations\Data\PatientBillInputData;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Enums\OrganizationStatus;
use App\Modules\Organizations\Enums\OrganizationType;
use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Models\LabTest;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\Models\PatientBill;
use App\Modules\Organizations\Services\PatientBillService;
use App\Modules\Organizations\Support\OrgScope;
use App\Modules\Portal\Models\ClosedPatientAccount;
use App\Modules\Prescriptions\Data\DraftInputData;
use App\Modules\Prescriptions\Data\StartInputData;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Services\PatientService;
use App\Modules\Prescriptions\Services\PrescriptionService;
use App\Modules\Prescriptions\Support\RxDefaults;
use App\Modules\Sms\Support\SmsNumbers;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A doctor, an organization and a patient with invented data, for the people who review the app for an app store. The doctor
 * is not listed and the organization has no page, so visitors never see them. Run it again for a new password, new visits, or
 * after a reviewer deleted the patient's account.
 */
final class CreateReviewAccountsCommand extends Command
{
    public const string DOCTOR = 'review-doctor@docora.com.bd';

    public const string ORGANIZATION = 'review-org@docora.com.bd';

    private const string PATIENT = 'Demo Patient';

    /** Days from today with a visit, so a review some weeks later still finds one. */
    private const array VISITS = [0, 1, 7, 14, 21, 28];

    protected $signature = 'docora:review-accounts';

    protected $description = 'Create or renew the demo accounts for app store reviewers';

    public function __construct(
        private readonly AppointmentWriter $appointments,
        private readonly PatientService $patients,
        private readonly PrescriptionService $prescriptions,
        private readonly PatientBillService $bills,
        private readonly SyncDoctorIndexAction $index,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $phone = SmsNumbers::normalize((string) config('docora.otp.review_phone'));

        if ($phone === null) {
            $this->error('Set OTP_REVIEW_PHONE and OTP_REVIEW_CODE in .env first.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password for the demo doctor and organization (12 characters or more)');

        if (mb_strlen($password) < 12 || $password !== $this->secret('The same password again')) {
            $this->error('The password is too short or not the same twice. Nothing was changed.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($phone, $password): void {
            $owner = $this->user(self::ORGANIZATION, 'Demo Organization Owner', UserRole::Organization, $password);
            $organization = $this->organization($owner);
            $doctor = $this->doctor($this->user(self::DOCTOR, 'Dr. Demo Doctor', UserRole::Doctor, $password));
            $chamber = $this->chamber($doctor, $organization);

            ClosedPatientAccount::query()->where('phone', $phone)->delete();
            $this->visits($chamber, $phone);
            $this->prescription($doctor, $chamber, $phone);
            $this->bill($organization, $owner, $doctor, $phone);
        });

        $this->info('Ready. Doctor: '.self::DOCTOR.'. Organization: '.self::ORGANIZATION.". Patient: {$phone}, with the code in OTP_REVIEW_CODE.");

        return self::SUCCESS;
    }

    private function user(string $email, string $name, UserRole $role, string $password): User
    {
        $user = User::query()->updateOrCreate(['email' => $email], ['name' => $name, 'password' => $password, 'role' => $role, 'is_active' => true]);
        $user->forceFill(['email_verified_at' => now(), 'phone_verified_at' => now()])->save();

        return $user;
    }

    private function organization(User $owner): Organization
    {
        $organization = Organization::query()->updateOrCreate(['slug' => 'review-demo-clinic'], [
            'type' => OrganizationType::Hospital, 'name' => 'Demo Organization', 'status' => OrganizationStatus::Active,
            'phone' => '01000000000', 'address' => 'Demo address, Dhaka', 'verified_at' => now(),
        ]);
        OrganizationMember::query()->updateOrCreate(['organization_id' => $organization->id, 'user_id' => $owner->id], ['role' => OrgRole::Owner]);

        return $organization;
    }

    private function doctor(User $user): Doctor
    {
        // Hidden at first. Afterwards the switch in the admin panel decides.
        $isListed = (bool) Doctor::query()->where('user_id', $user->id)->value('is_listed');
        $doctor = Doctor::query()->updateOrCreate(['user_id' => $user->id], [
            'slug' => 'review-demo-doctor', 'title' => 'Dr.', 'first_name' => 'Demo', 'last_name' => 'Doctor', 'degrees' => 'MBBS',
            'headline' => 'Test account for app reviewers', 'registration_number' => 'DEMO', 'currency' => 'BDT',
            'languages' => ['Bangla', 'English'], 'services' => [], 'education' => [], 'experience' => [],
            'social' => ['facebook' => '', 'youtube' => '', 'website' => '', 'linkedin' => ''],
            'status' => DoctorStatus::Published, 'is_listed' => $isListed, 'published_at' => now(), 'profile_paid_at' => now(),
            'appointments_until' => now()->addYear(), 'prescriptions_until' => now()->addYear(),
        ]);
        $doctor->syncSpecialties([Specialty::query()->orderBy('id')->firstOrFail()->id]);

        return $doctor;
    }

    private function chamber(Doctor $doctor, Organization $organization): Chamber
    {
        $chamber = Chamber::query()->updateOrCreate(['doctor_id' => $doctor->id, 'name' => 'Demo Organization'], [
            'organization_id' => $organization->id, 'area_id' => Area::query()->orderBy('id')->firstOrFail()->id, 'address' => 'Demo address, Dhaka',
            'phone' => '01000000000', 'fee' => 500, 'slot_minutes' => 15, 'daily_limit' => 40, 'advance_days' => 30, 'auto_confirm' => true, 'is_active' => true, 'position' => 0,
            'schedule' => array_map(fn (Weekday $day): array => ['day' => $day->value, 'is_open' => true, 'opens_at' => '09:00', 'closes_at' => '21:00'], Weekday::cases()),
        ]);
        OrganizationDoctor::query()->updateOrCreate(['organization_id' => $organization->id, 'doctor_id' => $doctor->id], [
            'status' => MembershipStatus::Active, 'appointments_enabled' => true, 'show_on_org_page' => false, 'joined_at' => now(),
        ]);
        $this->index->handle($doctor);

        return $chamber;
    }

    /** Written without the usual SMS. */
    private function visits(Chamber $chamber, string $phone): void
    {
        foreach (self::VISITS as $days) {
            $date = today()->addDays($days)->toDateString();
            $booked = Appointment::query()->where('chamber_id', $chamber->id)->where('date', $date)->where('patient_phone', $phone)
                ->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value])->exists();

            if (! $booked) {
                $this->appointments->persist($chamber, new AppointmentInputData(
                    chamber_id: $chamber->id, date: $date, patient_name: self::PATIENT, patient_phone: $phone, patient_gender: 'female', patient_age: 34, session: 0,
                ), AppointmentStatus::Confirmed, 'dashboard');
            }
        }
    }

    private function prescription(Doctor $doctor, Chamber $chamber, string $phone): void
    {
        $scope = new DoctorScope($doctor->id, userId: $doctor->user_id);
        $patient = $this->patients->attach($doctor->id, self::PATIENT, ['phone' => $phone, 'gender' => 'female', 'age' => 34], ['weight' => 60, 'height' => 160]);

        if (Prescription::query()->where('doctor_id', $doctor->id)->where('patient_id', $patient->id)->whereNotNull('finalized_at')->exists()) {
            return;
        }

        $draft = $this->prescriptions->start($scope, new StartInputData(patient_id: $patient->id, chamber_id: $chamber->id));
        $content = [
            ...RxDefaults::content(),
            'complaints' => [['text' => 'Fever', 'duration' => '2 days', 'note' => '']],
            'diagnoses' => [['text' => 'Common cold', 'certainty' => 'provisional']],
            'medicines' => [[
                'name' => 'Tab. Paracetamol 500 mg', 'generic' => 'Paracetamol', 'note' => '', 'custom' => true, 'form' => 'Tablet',
                'steps' => [['frequency' => '1+1+1', 'instruction' => 'After meal', 'duration' => '3 days']],
            ]],
            'advices' => ['Drink plenty of water.'],
        ];
        $saved = $this->prescriptions->saveDraft($scope, $draft->id, new DraftInputData($content, today()->toDateString(), $draft->lock_version, $chamber->id));
        $this->prescriptions->finalize($scope, $saved->id);
    }

    private function bill(Organization $organization, User $owner, Doctor $doctor, string $phone): void
    {
        $test = LabTest::query()->firstOrCreate(['organization_id' => $organization->id, 'name' => 'CBC'], ['price' => 400]);

        if (PatientBill::query()->where('organization_id', $organization->id)->exists()) {
            return;
        }

        $this->bills->create(new OrgScope($organization, OrgRole::Owner, $owner->id), new PatientBillInputData(
            request_key: (string) Str::uuid(), patient_name: self::PATIENT,
            items: [['kind' => 'lab', 'lab_test_id' => $test->id, 'name' => $test->name, 'quantity' => 1, 'unit_price' => 400]],
            doctor_id: $doctor->id, patient_phone: $phone, patient_age: '34', patient_gender: 'female',
        ));
    }
}
