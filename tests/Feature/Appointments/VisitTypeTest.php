<?php

declare(strict_types=1);

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Services\QueueService;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Sms\Models\SmsLog;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->user = User::factory()->create();
    $this->doctor = Doctor::factory()->create(['user_id' => $this->user->id]);
    $this->chamber = Chamber::factory()->create(['doctor_id' => $this->doctor->id]);
});

function takeVisit($test, string $phone, ?string $type, array $overrides = []): Appointment
{
    $test->actingAs($test->user)->post('/dashboard/appointments', [
        'chamber_id' => $test->chamber->id, 'date' => today()->toDateString(), 'patient_name' => 'Rahela Khatun', 'patient_phone' => $phone,
        'patient_gender' => 'female', 'patient_age' => 40, 'status' => 'confirmed', ...($type === null ? [] : ['visit_type' => $type]), ...$overrides,
    ])->assertSessionHasNoErrors();

    return Appointment::query()->latest('id')->firstOrFail();
}

it('counts regular visits and reports in two series that both start at 1', function (): void {
    $labels = collect([
        takeVisit($this, '01700000001', null),
        takeVisit($this, '01700000002', 'new'),
        takeVisit($this, '01700000003', 'report'),
        takeVisit($this, '01700000004', 'follow_up'),
        takeVisit($this, '01700000005', 'new'),
    ])->map->serialLabel()->all();

    expect($labels)->toBe([1, 2, 'R-1', 'R-2', 3]);
});

it('books a same-day follow-up for the same patient and links it to the first visit', function (): void {
    $first = takeVisit($this, '01700000001', 'new');
    $followUp = takeVisit($this, '01700000001', 'report', ['follow_up_of_id' => $first->id]);

    expect($followUp->follow_up_of_id)->toBe($first->id)
        ->and($followUp->serialLabel())->toBe('R-1')
        ->and($followUp->expected_time)->toBeNull();

    $this->post('/dashboard/appointments', [
        'chamber_id' => $this->chamber->id, 'date' => today()->toDateString(), 'patient_name' => 'Rahela Khatun', 'patient_phone' => '01700000001', 'patient_gender' => 'female', 'visit_type' => 'follow_up',
    ])->assertSessionHasErrors('patient_phone');
});

it('does not link a follow-up to another doctor\'s appointment', function (): void {
    $foreign = Appointment::factory()->create(['doctor_id' => Doctor::factory()->create(['user_id' => User::factory()->create()->id])->id]);

    $this->actingAs($this->user)->post('/dashboard/appointments', [
        'chamber_id' => $this->chamber->id, 'date' => today()->toDateString(), 'patient_name' => 'Rahela', 'patient_phone' => '01700000001', 'patient_gender' => 'female', 'visit_type' => 'report', 'follow_up_of_id' => $foreign->id,
    ])->assertNotFound();
});

it('issues a serial from the other series when the visit type changes', function (): void {
    takeVisit($this, '01700000001', 'report');
    $appointment = takeVisit($this, '01700000002', 'new');

    $this->put("/dashboard/appointments/{$appointment->id}", [
        'chamber_id' => $this->chamber->id, 'date' => today()->toDateString(), 'patient_name' => 'Rahela', 'patient_phone' => '01700000002', 'patient_gender' => 'female', 'status' => 'confirmed', 'visit_type' => 'report',
    ])->assertSessionHasNoErrors();

    expect($appointment->refresh()->serialLabel())->toBe('R-2')
        ->and(SmsLog::query()->where('appointment_id', $appointment->id)->latest('id')->value('body'))->toContain('R-2');
});

it('runs the two series side by side in the live queue', function (): void {
    takeVisit($this, '01700000001', 'new');
    takeVisit($this, '01700000002', 'report');
    $last = takeVisit($this, '01700000003', 'report');
    $queue = app(QueueService::class);
    $url = route('dashboard.appointments.queue.next', $this->chamber->id);

    expect($queue->state($this->chamber))->toMatchArray(['now' => null, 'next' => [1], 'next_reports' => ['R-1', 'R-2'], 'waiting' => 3])
        ->and($queue->patient($last->load('chamber')))->toMatchArray(['serial' => 'R-2', 'ahead' => 1]);

    $this->post($url, ['series' => 'report'])->assertRedirect();
    expect($queue->state($this->chamber))->toMatchArray(['now' => 'R-1', 'next' => [1], 'next_reports' => ['R-2']]);

    $this->post($url)->assertRedirect();
    expect($queue->state($this->chamber)['now'])->toBe(1);

    $this->post($url)->assertRedirect();
    expect($queue->state($this->chamber))->toMatchArray(['now' => 'R-2', 'waiting' => 0]);
});
