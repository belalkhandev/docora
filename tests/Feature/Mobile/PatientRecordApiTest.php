<?php

use App\Modules\Assistants\Models\Assistant;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;

it('returns vitals and family with a patient', function (): void {
    $this->seed(CatalogSeeder::class);
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id]);
    $chamber = Chamber::factory()->create(['doctor_id' => $doctor->id]);
    $this->actingAs($user, 'sanctum');

    $add = fn (string $name): int => $this->postJson('/api/v1/doctor/rx/patients', ['name' => $name, 'phone' => '01712345678', 'gender' => 'female', 'age' => '30'])
        ->assertCreated()->json('data.id');
    $mother = $add('Salma Begum');
    $child = $add('Nila Begum');
    $this->postJson("/api/v1/doctor/rx/patients/{$mother}/vitals", ['pulse' => '72'])->assertCreated();

    $this->getJson("/api/v1/doctor/rx/patients/{$mother}")->assertOk()
        ->assertJsonCount(1, 'data.vitals')
        ->assertJsonPath('data.family.0.id', $child)
        ->assertJsonPath('data.parent', null);
    $this->getJson("/api/v1/doctor/rx/patients/{$child}")->assertOk()
        ->assertJsonCount(0, 'data.vitals')
        ->assertJsonPath('data.parent.id', $mother);

    $this->getJson('/api/v1/doctor/rx/patients/list?per_page=1')->assertOk()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.0.id', $child)
        ->assertJsonPath('data.0.visits', 0);
    $this->getJson('/api/v1/doctor/rx/patients/list?search=salma')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $mother);

    $assistant = User::factory()->role(UserRole::Assistant)->create();
    Assistant::query()->create(['doctor_id' => $doctor->id, 'user_id' => $assistant->id, 'permissions' => ['appointments.view']])->chambers()->sync([$chamber->id]);

    $this->actingAs($assistant, 'sanctum')->getJson("/api/v1/doctor/rx/patients/{$mother}")->assertOk()->assertJsonCount(0, 'data.vitals');
    $this->getJson('/api/v1/doctor/rx/patients/list')->assertOk()->assertJsonPath('data.0.visits', null);
});
