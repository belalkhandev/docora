<?php

use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Support\RxDefaults;

function codedDoctor(): array
{
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id]);
    Chamber::factory()->create(['doctor_id' => $doctor->id, 'name' => 'Green Chamber']);

    return [$user, $doctor];
}

function codedRx(Doctor $doctor, string $status = 'finalized', ?string $number = 'RX-000777'): Prescription
{
    $patient = sharedPatient($doctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344']);

    return Prescription::query()->create([
        'doctor_id' => $doctor->id, 'patient_id' => $patient->id, 'chamber_id' => $doctor->chambers()->value('id'), 'status' => $status, 'number' => $number,
        'revision' => 1, 'lock_version' => 1, 'date' => now()->toDateString(), 'finalized_at' => $status === 'draft' ? null : now(),
        'content' => [...RxDefaults::content(), 'diagnoses' => [['text' => 'Secret illness', 'certainty' => 'confirmed']], 'medicines' => [[
            'name' => 'Tab. Napa 500 mg', 'generic' => 'Paracetamol', 'note' => '', 'custom' => false,
            'steps' => [['frequency' => '1+1+1', 'instruction' => 'After meal', 'duration' => '5 days']],
        ]]],
    ]);
}

beforeEach(fn () => $this->seed([CatalogSeeder::class]));

it('shows a genuine prescription to anyone with the link but hides the patient', function (): void {
    [, $doctor] = codedDoctor();
    $rx = codedRx($doctor);

    foreach (['bn' => 'প্রেসক্রিপশনটি আসল', 'en' => 'This prescription is genuine'] as $locale => $title) {
        $this->withUnencryptedCookie('locale', $locale)->get("/rx/{$rx->uuid}")
            ->assertOk()
            ->assertSee([$title, 'RX-000777', $doctor->fullName(), $doctor->registration_number, 'Green Chamber', 'Tab. Napa 500 mg', '1+1+1'])
            ->assertDontSee('Rahela')->assertDontSee('01711223344')->assertDontSee('Secret illness')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Referrer-Policy', 'no-referrer');
    }
});

it('warns about a cancelled prescription and never shows its medicines', function (): void {
    [, $doctor] = codedDoctor();
    $rx = codedRx($doctor, 'voided');

    $this->withUnencryptedCookie('locale', 'en')->get("/rx/{$rx->uuid}")->assertOk()->assertSee('This prescription was cancelled')->assertDontSee('Napa');
});

it('tells the scanner when a printed draft is not final, without any details', function (): void {
    [, $doctor] = codedDoctor();
    $draft = codedRx($doctor, 'draft', null);

    $this->withUnencryptedCookie('locale', 'en')->get("/rx/{$draft->uuid}")->assertOk()
        ->assertSee('This prescription is not final yet')->assertDontSee('Napa')->assertDontSee($doctor->registration_number);
});

it('does not open unknown links, plain ids or refs', function (): void {
    [, $doctor] = codedDoctor();
    $draft = codedRx($doctor, 'draft', null);

    $this->get("/rx/{$draft->ref}")->assertNotFound();
    $this->get('/rx/'.fake()->uuid())->assertNotFound();
    $this->get("/rx/{$draft->id}")->assertNotFound();
});

it('gives every prescription its own ref and link from the first draft', function (): void {
    [$user, $doctor] = codedDoctor();
    [, $other] = codedDoctor();
    $this->actingAs($user);

    $mine = codedRx($doctor);
    $same = codedRx($other);
    $draft = codedRx($doctor, 'draft', null);

    expect($mine->number)->toBe($same->number)
        ->and(collect([$mine->ref, $same->ref, $draft->ref])->unique())->toHaveCount(3)
        ->and($draft->ref)->toMatch('/^[2-9A-HJKMNP-Z]{8}$/');

    $this->getJson("/dashboard/rx-api/prescriptions/{$draft->id}")->assertOk()
        ->assertJsonPath('data.ref', $draft->ref)->assertJsonPath('data.verify_url', url("/rx/{$draft->uuid}"));

    $ref = $draft->ref;
    $draft->update(['status' => 'finalized', 'number' => 'RX-000779', 'finalized_at' => now()]);
    expect($draft->refresh()->ref)->toBe($ref);
});

it('opens a prescription from a scanned barcode or qr code', function (): void {
    [$user, $doctor] = codedDoctor();
    [, $other] = codedDoctor();
    $mine = codedRx($doctor);
    $theirs = codedRx($other, number: 'RX-000888');
    $this->actingAs($user);

    $open = fn (string $code) => $this->get('/dashboard/prescriptions/find?code='.urlencode($code));

    $open($mine->ref)->assertRedirect("/dashboard/prescriptions/write/{$mine->id}");
    $open(strtolower($mine->ref))->assertRedirect("/dashboard/prescriptions/write/{$mine->id}");
    $open($theirs->ref)->assertRedirect("/dashboard/prescriptions?search={$theirs->ref}");
    $this->getJson("/dashboard/rx-api/prescriptions?search={$mine->ref}")->assertJsonPath('meta.total', 1);
    $open('RX-000777')->assertRedirect("/dashboard/prescriptions/write/{$mine->id}");
    $open(url("/rx/{$mine->uuid}"))->assertRedirect("/dashboard/prescriptions/write/{$mine->id}");
    $open('RX-000888')->assertRedirect('/dashboard/prescriptions?search=RX-000888');
    $open(url("/rx/{$theirs->uuid}"))->assertRedirectContains('/dashboard/prescriptions?search=');
});

it('keeps the chosen filters when a typed code matches no prescription', function (): void {
    [$user] = codedDoctor();

    $this->actingAs($user)
        ->get('/dashboard/prescriptions/find?chamber=5&status=draft&from=2026-12-01&to=2026-12-31&code=Shahadat')
        ->assertRedirect('/dashboard/prescriptions?chamber=5&status=draft&from=2026-12-01&to=2026-12-31&search=Shahadat');
});
