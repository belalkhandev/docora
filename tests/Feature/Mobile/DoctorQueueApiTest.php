<?php

use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Assistants\Models\Assistant;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Database\Factories\ChamberFactory;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use Carbon\CarbonImmutable;

function queueApiDoctor(): array
{
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id]);
    $chamber = Chamber::factory()->create(['doctor_id' => $doctor->id, 'schedule' => ChamberFactory::schedule([], '00:00', '23:59')]);

    return [$user, $doctor, $chamber];
}

function queueApiVisit(Chamber $chamber, int $serial, AppointmentStatus $status = AppointmentStatus::Confirmed): Appointment
{
    return Appointment::factory()->status($status, $serial)->create(['chamber_id' => $chamber->id, 'date' => now()->toDateString()]);
}

function queueApiAssistant(Doctor $doctor, Chamber $chamber, array $permissions): User
{
    $user = User::factory()->role(UserRole::Assistant)->create();
    Assistant::query()->create(['doctor_id' => $doctor->id, 'user_id' => $user->id, 'permissions' => $permissions])->chambers()->sync([$chamber->id]);

    return $user;
}

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->travelTo(CarbonImmutable::today()->setTime(12, 0));
});

it('runs a chamber queue from the app', function (): void {
    [$user, , $chamber] = queueApiDoctor();
    $first = queueApiVisit($chamber, 1);
    $second = queueApiVisit($chamber, 2);
    $this->actingAs($user, 'sanctum');
    $url = "/api/v1/doctor/queue/{$chamber->id}";

    $this->getJson($url)->assertOk()
        ->assertJsonPath('data.date', now()->toDateString())
        ->assertJsonPath('data.state.now', null)
        ->assertJsonPath('data.state.waiting', 2)
        ->assertJsonPath('data.appointments.0.id', $first->id);

    $this->postJson("{$url}/next")->assertOk()->assertJsonPath('data.state.now', 1)->assertJsonPath('data.state.waiting', 1);
    expect($first->refresh()->called_at)->not->toBeNull();

    $this->travel(1)->seconds();
    $this->postJson("{$url}/call/{$second->id}")->assertOk()->assertJsonPath('data.state.now', 2)->assertJsonPath('data.state.waiting', 0);

    $before = $second->refresh()->called_at;
    $this->travel(1)->seconds();
    $this->postJson("{$url}/recall")->assertOk()->assertJsonPath('data.state.now', 2);
    expect($second->refresh()->called_at->gt($before))->toBeTrue();
});

it('refuses to call a cancelled visit', function (): void {
    [$user, , $chamber] = queueApiDoctor();
    $visit = queueApiVisit($chamber, 1, AppointmentStatus::Cancelled);

    $this->actingAs($user, 'sanctum')->postJson("/api/v1/doctor/queue/{$chamber->id}/call/{$visit->id}")
        ->assertUnprocessable()->assertJsonValidationErrors('appointment');
});

it('keeps the queue to the doctor and assistants who may change visits', function (): void {
    [, $doctor, $chamber] = queueApiDoctor();
    [$stranger] = queueApiDoctor();
    $other = Chamber::factory()->create(['doctor_id' => $doctor->id]);
    $visit = queueApiVisit($chamber, 1);
    $url = "/api/v1/doctor/queue/{$chamber->id}";

    $this->getJson($url)->assertUnauthorized();

    $this->actingAs($stranger, 'sanctum')->getJson($url)->assertNotFound();
    $this->postJson("{$url}/next")->assertNotFound();
    $this->postJson("{$url}/call/{$visit->id}")->assertNotFound();

    $this->actingAs(queueApiAssistant($doctor, $chamber, ['appointments.view']), 'sanctum')->postJson("{$url}/next")->assertForbidden();

    $this->actingAs(queueApiAssistant($doctor, $chamber, ['appointments.view', 'appointments.status']), 'sanctum');
    $this->getJson($url)->assertOk();
    $this->getJson("/api/v1/doctor/queue/{$other->id}")->assertNotFound();
    $this->postJson("/api/v1/doctor/queue/{$other->id}/next")->assertForbidden();

    expect($visit->refresh()->called_at)->toBeNull();
});

it('takes the calls a phone made without internet', function (): void {
    [$user, , $chamber] = queueApiDoctor();
    [$first, $second, $third] = [queueApiVisit($chamber, 1), queueApiVisit($chamber, 2, AppointmentStatus::Completed), queueApiVisit($chamber, 3)];
    $changedAt = $first->refresh()->updated_at;
    $this->actingAs($user, 'sanctum');
    $calls = [
        ['appointment' => $first->id, 'called_at' => now()->subMinutes(20)->utc()->format('Y-m-d\TH:i:s.v\Z')],
        ['appointment' => $second->id, 'called_at' => now()->subMinutes(10)->utc()->format('Y-m-d\TH:i:s.v\Z')],
    ];

    $this->postJson('/api/v1/doctor/queue/calls', ['calls' => $calls])->assertOk()->assertJsonPath('data.saved', 2);
    $this->postJson('/api/v1/doctor/queue/calls', ['calls' => $calls])->assertOk()->assertJsonPath('data.saved', 0);

    expect($first->refresh()->called_at->equalTo(now()->subMinutes(20)))->toBeTrue()
        ->and($first->updated_at->equalTo($changedAt))->toBeTrue()
        ->and($third->refresh()->called_at)->toBeNull();
    $this->getJson("/api/v1/doctor/queue/{$chamber->id}")->assertJsonPath('data.state.now', 2)->assertJsonPath('data.state.waiting', 1);
});

it('keeps a later call and never believes a time in the future', function (): void {
    [$user, , $chamber] = queueApiDoctor();
    [$called, $new] = [queueApiVisit($chamber, 1), queueApiVisit($chamber, 2)];
    $this->actingAs($user, 'sanctum')->postJson("/api/v1/doctor/queue/{$chamber->id}/call/{$called->id}")->assertOk();
    $at = $called->refresh()->called_at;

    $this->postJson('/api/v1/doctor/queue/calls', ['calls' => [
        ['appointment' => $called->id, 'called_at' => now()->subHour()->toIso8601String()],
        ['appointment' => $new->id, 'called_at' => now()->addHours(3)->toIso8601String()],
    ]])->assertOk()->assertJsonPath('data.saved', 1);

    expect($called->refresh()->called_at->equalTo($at))->toBeTrue()
        ->and($new->refresh()->called_at->equalTo(now()))->toBeTrue();
});

it('passes over late calls that no longer fit', function (): void {
    [$user, $doctor, $chamber] = queueApiDoctor();
    [, , $elsewhere] = queueApiDoctor();
    $other = Chamber::factory()->create(['doctor_id' => $doctor->id]);
    $tomorrow = Appointment::factory()->status(AppointmentStatus::Confirmed, 1)->create(['chamber_id' => $chamber->id, 'date' => now()->addDay()->toDateString()]);
    $visits = [queueApiVisit($chamber, 1, AppointmentStatus::Cancelled), queueApiVisit($elsewhere, 1), $tomorrow];
    $send = fn (array $visits) => $this->postJson('/api/v1/doctor/queue/calls', [
        'calls' => array_map(fn (Appointment $visit): array => ['appointment' => $visit->id, 'called_at' => now()->toIso8601String()], $visits),
    ]);

    $send($visits)->assertUnauthorized();
    $this->actingAs($user, 'sanctum');
    $send($visits)->assertOk()->assertJsonPath('data.saved', 0);
    $this->postJson('/api/v1/doctor/queue/calls', ['calls' => [['appointment' => 1]]])->assertUnprocessable()->assertJsonValidationErrors('calls.0.called_at');

    $visits[] = $hidden = queueApiVisit($other, 1);
    $this->actingAs(queueApiAssistant($doctor, $chamber, ['appointments.view']), 'sanctum');
    $send($visits)->assertForbidden();
    $this->actingAs(queueApiAssistant($doctor, $chamber, ['appointments.status']), 'sanctum');
    $send([$hidden])->assertOk()->assertJsonPath('data.saved', 0);

    expect(Appointment::query()->whereNotNull('called_at')->count())->toBe(0);
});
