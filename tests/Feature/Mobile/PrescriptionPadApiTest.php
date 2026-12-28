<?php

use App\Modules\Assistants\Models\Assistant;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Prescriptions\Models\Catalog\ExamFinding;
use App\Modules\Prescriptions\Services\SpecialtyPacks;
use App\Modules\Prescriptions\Support\RxDefaults;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->user = User::factory()->create();
    $this->doctor = Doctor::factory()->create(['user_id' => $this->user->id]);
    $this->chamber = Chamber::factory()->create(['doctor_id' => $this->doctor->id]);
    $this->actingAs($this->user, 'sanctum');
});

function padPrescription($test, string $name, array $content = []): array
{
    $patient = $test->postJson('/api/v1/doctor/rx/patients', ['name' => $name, 'phone' => '01712345678', 'gender' => 'female', 'age' => '30'])
        ->assertCreated()->json('data.id');
    $draft = $test->postJson('/api/v1/doctor/rx/prescriptions', ['patient_id' => $patient, 'chamber_id' => $test->chamber->id])->assertCreated()->json('data');

    return $test->putJson("/api/v1/doctor/rx/prescriptions/{$draft['id']}", [
        'content' => [...RxDefaults::content(), 'advices' => ['Rest'], ...$content],
        'date' => $draft['date'],
        'lock_version' => $draft['lock_version'],
        'chamber_id' => $test->chamber->id,
    ])->assertOk()->json('data');
}

function padAssistant($test, array $permissions, Chamber $chamber): User
{
    $user = User::factory()->role(UserRole::Assistant)->create();
    Assistant::query()->create(['doctor_id' => $test->doctor->id, 'user_id' => $user->id, 'permissions' => $permissions])->chambers()->sync([$chamber->id]);

    return $user;
}

it('gives a doctor everything needed to draw the printed prescription', function (): void {
    $draft = padPrescription($this, 'Salma Begum');

    $this->getJson("/api/v1/doctor/rx/prescriptions/{$draft['id']}/pad")->assertOk()
        ->assertJsonPath('data.document.patient.name', 'Salma Begum')
        ->assertJsonPath('data.document.content.advices', ['Rest'])
        ->assertJsonPath('data.settings.print.paper', 'A4')
        ->assertJsonPath('data.settings.layout.sections.0.key', 'complaints')
        ->assertJsonPath('data.chamber.name', $this->chamber->name)
        ->assertJsonPath('data.doctor.name', $this->doctor->fullName())
        ->assertJsonMissingPath('data.chamber.schedule');
});

it('keeps the pad within the assistant\'s chambers and permissions', function (): void {
    $draft = padPrescription($this, 'Salma Begum');
    $path = "/api/v1/doctor/rx/prescriptions/{$draft['id']}/pad";
    $elsewhere = Chamber::factory()->create(['doctor_id' => $this->doctor->id]);

    $this->actingAs(padAssistant($this, ['prescriptions.draft'], $this->chamber), 'sanctum')->getJson($path)->assertOk();
    $this->actingAs(padAssistant($this, ['prescriptions.view'], $this->chamber), 'sanctum')->getJson($path)->assertForbidden();
    $this->actingAs(padAssistant($this, ['prescriptions.draft'], $elsewhere), 'sanctum')->getJson($path)->assertForbidden();
    $this->actingAs(padAssistant($this, ['appointments.view'], $this->chamber), 'sanctum')->getJson($path)->assertForbidden();

    $stranger = User::factory()->create();
    Doctor::factory()->create(['user_id' => $stranger->id]);
    $this->actingAs($stranger, 'sanctum')->getJson($path)->assertNotFound();
});

it('lists the patients whose follow-up is due until something new is written', function (): void {
    $finalize = function (string $name, string $followUp): int {
        $draft = padPrescription($this, $name, ['followUp' => [...RxDefaults::content()['followUp'], 'mode' => 'date', 'date' => $followUp]]);
        $this->postJson("/api/v1/doctor/rx/prescriptions/{$draft['id']}/finalize")->assertOk();

        return $draft['patient']['id'];
    };
    $today = CarbonImmutable::now();
    $due = $finalize('Due Today', $today->toDateString());
    $finalize('Due Tomorrow', $today->addDay()->toDateString());
    $finalize('Long Ago', $today->subDays(31)->toDateString());
    $path = '/api/v1/doctor/rx/patients/list?follow_up_due=true';

    $this->getJson($path)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $due);

    $this->actingAs(padAssistant($this, ['prescriptions.draft'], $this->chamber), 'sanctum')->getJson($path)->assertForbidden();

    $elsewhere = Chamber::factory()->create(['doctor_id' => $this->doctor->id]);
    $this->actingAs(padAssistant($this, ['prescriptions.draft', 'prescriptions.view'], $elsewhere), 'sanctum')->getJson($path)->assertOk()->assertJsonCount(0, 'data');

    $this->actingAs($this->user, 'sanctum')->postJson('/api/v1/doctor/rx/prescriptions', ['patient_id' => $due])->assertCreated();
    $this->getJson($path)->assertOk()->assertJsonCount(0, 'data');
});

it('offers the gynecology forms only to a gynecology doctor', function (): void {
    $path = '/api/v1/doctor/rx/specialty';
    $this->doctor->syncSpecialties(Specialty::idsFor(['cardiology']));
    $this->getJson($path)->assertOk()->assertExactJson(['data' => ['packs' => [], 'findings' => []]]);

    $this->doctor->syncSpecialties(Specialty::idsFor(['gynecology']));
    ExamFinding::query()->create(['kind' => 'cervix', 'en' => 'Closed']);
    app()->forgetInstance(SpecialtyPacks::class);

    $this->getJson($path)->assertOk()
        ->assertJsonPath('data.packs', ['gynecology'])
        ->assertJsonPath('data.findings.cervix', ['Closed']);

    $this->actingAs(padAssistant($this, ['appointments.view'], $this->chamber), 'sanctum')->getJson($path)->assertForbidden();
});

it('gives the page without a prescription, and an assistant no signature', function (): void {
    $path = '/api/v1/doctor/rx/pad';
    $this->getJson($path)->assertOk()
        ->assertJsonPath('data.chamber.id', $this->chamber->id)
        ->assertJsonPath('data.doctor.name', $this->doctor->fullName())
        ->assertJsonStructure(['data' => ['settings' => ['layout', 'print']]]);

    $elsewhere = Chamber::factory()->create(['doctor_id' => $this->doctor->id]);
    $this->actingAs(padAssistant($this, ['prescriptions.draft'], $elsewhere), 'sanctum')->getJson($path)->assertOk()
        ->assertJsonPath('data.chamber.id', $elsewhere->id)
        ->assertJsonPath('data.doctor.signature', null);
    $this->actingAs(padAssistant($this, ['appointments.view'], $this->chamber), 'sanctum')->getJson($path)->assertForbidden();
});
