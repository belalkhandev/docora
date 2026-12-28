<?php

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Database\Factories\ChamberFactory;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function adminChamberPayload(array $overrides = []): array
{
    return [
        'name' => 'Uttara Clinic', 'area' => 'gulshan', 'address' => 'Road 12, House 4', 'phone' => '01712345678', 'fee' => 900,
        'slot_minutes' => 20, 'daily_limit' => 30, 'advance_days' => 7, 'auto_confirm' => true,
        'schedule' => ChamberFactory::schedule(['friday'], '16:00', '20:00', 20),
        ...$overrides,
    ];
}

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->admin = User::factory()->role(UserRole::Admin)->create();
    $this->doctor = Doctor::factory()->create();
});

it('lets an admin finish a newly registered doctor profile: chambers, photo and details', function (): void {
    Storage::fake('public');

    $this->actingAs($this->admin)->get("/admin/doctors/{$this->doctor->id}/edit")->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Doctors/Edit')->has('hospitals')->has('chambers')->where('profile.slug', $this->doctor->slug));

    $this->actingAs($this->admin)->post("/admin/doctors/{$this->doctor->id}/chambers", adminChamberPayload())->assertSessionHasNoErrors();
    $chamber = Chamber::query()->where('doctor_id', $this->doctor->id)->where('name', 'Uttara Clinic')->firstOrFail();
    expect($this->doctor->refresh()->min_fee)->toBe(900);

    $this->actingAs($this->admin)->put("/admin/doctors/{$this->doctor->id}/chambers/{$chamber->id}", adminChamberPayload(['fee' => 500]))->assertSessionHasNoErrors();
    expect($this->doctor->refresh()->min_fee)->toBe(500);

    $this->actingAs($this->admin)->post("/admin/doctors/{$this->doctor->id}/photo", ['photo' => UploadedFile::fake()->image('doc.jpg', 300, 300)])->assertSessionHasNoErrors();
    expect($this->doctor->refresh()->profile_photo_url)->toContain('/storage/doctors/');

    $this->actingAs($this->admin)->post("/admin/doctors/{$this->doctor->id}/photo", ['photo' => UploadedFile::fake()->create('x.pdf', 10)])->assertSessionHasErrors('photo');

    $this->actingAs($this->admin)->delete("/admin/doctors/{$this->doctor->id}/chambers/{$chamber->id}")->assertSessionHasErrors('chamber');

    $this->actingAs($this->admin)->post("/admin/doctors/{$this->doctor->id}/chambers", adminChamberPayload(['name' => 'Second Clinic']))->assertSessionHasNoErrors();
    $this->actingAs($this->admin)->delete("/admin/doctors/{$this->doctor->id}/chambers/{$chamber->id}")->assertSessionHasNoErrors();
    expect(Chamber::query()->whereKey($chamber->id)->exists())->toBeFalse();
});

it('never lets an admin edit one doctor through another doctor\'s chamber', function (): void {
    $other = Doctor::factory()->create();
    $chamber = Chamber::factory()->create(['doctor_id' => $other->id]);

    $this->actingAs($this->admin)->put("/admin/doctors/{$this->doctor->id}/chambers/{$chamber->id}", adminChamberPayload())->assertNotFound();
    $this->actingAs($this->admin)->delete("/admin/doctors/{$this->doctor->id}/chambers/{$chamber->id}")->assertNotFound();
    expect(Chamber::query()->whereKey($chamber->id)->exists())->toBeTrue();
});

it('keeps the doctor management routes admin-only', function (): void {
    $doctorUser = User::factory()->create();

    foreach ([['post', "/admin/doctors/{$this->doctor->id}/chambers"], ['post', "/admin/doctors/{$this->doctor->id}/photo"]] as [$method, $url]) {
        $this->actingAs($doctorUser)->{$method}($url)->assertForbidden();
    }
});

it('hides a doctor from visitors and shows them again', function (): void {
    $list = fn (int $count) => $this->getJson('/api/v1/doctors')->assertOk()->assertJsonCount($count, 'data');
    $switch = fn (mixed $listed) => $this->actingAs($this->admin)->patch("/admin/doctors/{$this->doctor->id}/listed", ['listed' => $listed]);
    $list(1);

    $switch(false)->assertSessionHasNoErrors();
    $list(0);
    $this->getJson("/api/v1/doctors/{$this->doctor->slug}")->assertNotFound();
    $this->actingAs($this->admin)->get('/admin/doctors')->assertInertia(fn (Assert $page) => $page->where('doctors.data.0.isListed', false));
    $this->actingAs($this->admin)->get("/admin/doctors/{$this->doctor->id}/edit")->assertInertia(fn (Assert $page) => $page->where('is_listed', false));

    $switch(true)->assertSessionHasNoErrors();
    $list(1);
    $switch('maybe')->assertSessionHasErrors('listed');
});

it('lets only an admin hide a doctor', function (): void {
    $this->actingAs(User::factory()->role(UserRole::Doctor)->create())->patch("/admin/doctors/{$this->doctor->id}/listed", ['listed' => false])->assertForbidden();
    expect($this->doctor->refresh()->is_listed)->toBeTrue();
});
