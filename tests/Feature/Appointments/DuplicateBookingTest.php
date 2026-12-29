<?php

use App\Modules\Appointments\Data\AppointmentInputData;
use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Enums\VisitType;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Services\AppointmentService;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Database\Factories\ChamberFactory;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $doctor = Doctor::factory()->create();
    $this->chamber = Chamber::factory()->create(['doctor_id' => $doctor->id, 'schedule' => ChamberFactory::schedule([], '00:00', '23:59')]);
    $this->scope = new DoctorScope($doctor->id);
    $this->visits = app(AppointmentService::class);
    $this->body = fn (array $changes = []): array => [
        'chamber_id' => $this->chamber->id, 'date' => today()->addDay()->toDateString(), 'patient_name' => 'Karim Uddin',
        'patient_phone' => '01712345678', 'patient_gender' => 'male', 'patient_age' => 40, 'status' => 'confirmed', ...$changes,
    ];
    $this->book = fn (array $changes = []): int => $this->visits->create($this->scope, AppointmentInputData::from(($this->body)($changes)))->id;
    $this->edit = fn (int $id, array $changes = []) => $this->visits->update($this->scope, $id, AppointmentInputData::from(($this->body)($changes)));
    $this->mark = fn (int $id, AppointmentStatus $status) => $this->visits->changeStatus($this->scope, $id, $status);
});

it('saves every way of writing a mobile number the same', function (string $typed, string $saved): void {
    $this->postJson('/api/v1/appointments', ($this->body)(['patient_phone' => $typed]))->assertCreated()->assertJsonPath('data.patient_phone', $saved);
})->with([
    'without the 0' => ['1712345678', '01712345678'],
    'with the country code' => ['+880 1712-345678', '01712345678'],
    'plain' => ['01712345678', '01712345678'],
    'a foreign number stays as typed' => ['+971 50 123 4567', '971501234567'],
]);

it('refuses a second booking when the 0 is left out', function (): void {
    $this->postJson('/api/v1/appointments', ($this->body)())->assertCreated();
    $this->postJson('/api/v1/appointments', ($this->body)(['patient_phone' => '1712345678']))->assertUnprocessable()->assertJsonValidationErrors('patient_phone');
});

it('does not reopen a cancelled visit when the patient has booked again', function (AppointmentStatus $status, bool $withForm): void {
    $old = ($this->book)();
    ($this->mark)($old, AppointmentStatus::Cancelled);
    ($this->book)();

    expect(fn () => $withForm ? ($this->edit)($old, ['status' => $status->value]) : ($this->mark)($old, $status))->toThrow(ValidationException::class)
        ->and(Appointment::query()->findOrFail($old)->status)->toBe(AppointmentStatus::Cancelled);
})->with([AppointmentStatus::Pending, AppointmentStatus::Confirmed, AppointmentStatus::Completed])->with(['status button' => false, 'edit form' => true]);

it('reopens a cancelled visit with the serial it had', function (bool $withForm): void {
    $old = ($this->book)();
    ($this->book)(['patient_phone' => '01812345678']);
    ($this->mark)($old, AppointmentStatus::Cancelled);

    $withForm ? ($this->edit)($old) : ($this->mark)($old, AppointmentStatus::Confirmed);

    expect(Appointment::query()->findOrFail($old))->status->toBe(AppointmentStatus::Confirmed)->serial->toBe(1);
})->with(['status button' => false, 'edit form' => true]);

it('gives a new serial to a visit that was moved to another day while cancelled', function (): void {
    $day = today()->addDays(2)->toDateString();
    ($this->book)(['patient_phone' => '01812345678', 'date' => $day]);
    $old = ($this->book)();
    ($this->mark)($old, AppointmentStatus::Cancelled);

    ($this->edit)($old, ['date' => $day, 'status' => 'cancelled']);
    ($this->mark)($old, AppointmentStatus::Confirmed);

    expect(Appointment::query()->findOrFail($old)->serial)->toBe(2);
});

it('refuses to change the phone to one that is booked already', function (): void {
    ($this->book)();
    $other = ($this->book)(['patient_phone' => '01812345678']);

    expect(fn () => ($this->edit)($other))->toThrow(ValidationException::class)
        ->and(($this->edit)($other, ['patient_phone' => '01912345678'])->patient_phone)->toBe('01912345678');
});

it('still lets a visit be corrected or cancelled, and a report be booked beside it', function (): void {
    $visit = ($this->book)();
    ($this->book)(['visit_type' => VisitType::Report->value]);

    expect(($this->edit)($visit, ['patient_name' => 'Karim Ahmed'])->patient_name)->toBe('Karim Ahmed')
        ->and(($this->mark)($visit, AppointmentStatus::Cancelled)->status)->toBe(AppointmentStatus::Cancelled);
});
