<?php

namespace App\Modules\Prescriptions\Services;

use App\Modules\Chambers\Data\ChamberData;
use App\Modules\Chambers\Services\ChamberService;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Services\DoctorSignature;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Organizations\Services\OrganizationDirectory;
use App\Modules\Prescriptions\Data\PrescriptionData;
use App\Modules\Prescriptions\Enums\RxStatus;
use Illuminate\Support\Arr;

/**
 * What a printed prescription shows around its content: the doctor, the chamber and the doctor's layout.
 */
final readonly class PrescriptionPadService
{
    private const array CHAMBER_FIELDS = ['id', 'name', 'address', 'phone', 'area', 'letterhead'];

    public function __construct(
        private PrescriptionService $prescriptions,
        private RxSettingsService $settings,
        private ChamberService $chambers,
        private OrganizationDirectory $organizations,
        private DoctorSignature $signature,
    ) {}

    /**
     * @return array{document: PrescriptionData, settings: array<string, mixed>, chamber: array<string, mixed>|null, doctor: array<string, mixed>}
     */
    public function for(DoctorScope $scope, int $id): array
    {
        $document = $this->prescriptions->find($scope, $id);
        $chambers = array_column($this->chambers($scope), null, 'id');
        $settings = $this->settings->get($scope);

        return [
            'document' => $document,
            'settings' => ['layout' => $settings['layout'], 'print' => $settings['print']],
            'chamber' => isset($chambers[$document->chamber_id]) ? Arr::only($chambers[$document->chamber_id], self::CHAMBER_FIELDS) : null,
            'doctor' => $this->doctor($scope, $document),
        ];
    }

    /**
     * The same page without a prescription, for previewing templates and print settings.
     *
     * @return array{settings: array<string, mixed>, chamber: array<string, mixed>|null, doctor: array<string, mixed>}
     */
    public function blank(DoctorScope $scope): array
    {
        $settings = $this->settings->get($scope);
        $chamber = collect($this->chambers($scope))->first(fn (array $chamber): bool => $scope->allows($chamber['id']));

        return [
            'settings' => ['layout' => $settings['layout'], 'print' => $settings['print']],
            'chamber' => $chamber === null ? null : Arr::only($chamber, self::CHAMBER_FIELDS),
            'doctor' => $this->doctor($scope),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function chambers(DoctorScope $scope): array
    {
        $letterheads = $this->organizations->letterheadsFor($scope->doctorId);

        return array_map(
            fn (ChamberData $chamber): array => [...$chamber->toArray(), 'letterhead' => $letterheads[$chamber->id] ?? null],
            $this->chambers->list($scope->doctorId),
        );
    }

    /**
     * An assistant gets the signature only on a prescription the doctor has finalized.
     *
     * @return array{name: string, degrees: ?string, specialty: string, registrationNumber: string, signature: ?string}
     */
    public function doctor(DoctorScope $scope, ?PrescriptionData $document = null): array
    {
        $doctor = Doctor::query()->with('specialties:id,name')->findOrFail($scope->doctorId);

        return [
            'name' => $doctor->fullName(),
            'degrees' => $doctor->degrees,
            'specialty' => $doctor->specialtyNames(),
            'registrationNumber' => (string) $doctor->registration_number,
            'signature' => $scope->isAssistant() && $document?->status !== RxStatus::Finalized ? null : $this->signature->dataUri($doctor),
        ];
    }
}
