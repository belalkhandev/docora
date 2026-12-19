<?php

declare(strict_types=1);

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Database\Factories\ChamberFactory;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Locale\Services\LocaleService;

function faqPayload(array $overrides = []): array
{
    return [
        'title' => 'Dr.', 'first_name' => 'Zakaria', 'last_name' => 'Mamun', 'specialties' => ['neurology'], 'degrees' => 'MBBS',
        'years_of_experience' => 5, 'languages' => ['Bangla'], 'services' => [], 'education' => [], 'experience' => [], 'social' => [],
        ...$overrides,
    ];
}

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->admin = User::factory()->role(UserRole::Admin)->create();
    $this->doctor = Doctor::factory()->create(['slug' => 'dr-faq']);
});

it('saves english and bangla faqs from the profile form', function (): void {
    $faqs = [['question' => '  Where does the doctor sit?  ', 'answer' => 'Uttara, Sector 11.']];
    $bn = ['full_name' => 'ডা. জাকারিয়া', 'headline' => null, 'bio' => null, 'services' => [], 'faqs' => [['question' => 'কোথায় বসেন?', 'answer' => 'উত্তরা সেক্টর ১১।']]];

    $this->actingAs($this->admin)->put("/admin/doctors/{$this->doctor->id}", faqPayload(['faqs' => $faqs, 'bn' => $bn]))->assertSessionHasNoErrors();

    $this->doctor->refresh()->load('translations');
    expect($this->doctor->faqs)->toEqual([['question' => 'Where does the doctor sit?', 'answer' => 'Uttara, Sector 11.']])
        ->and($this->doctor->translations->first()->faqs)->toEqual([['question' => 'কোথায় বসেন?', 'answer' => 'উত্তরা সেক্টর ১১।']]);
});

it('keeps existing faqs when a client does not send them', function (): void {
    $this->doctor->update(['faqs' => [['question' => 'Q?', 'answer' => 'A.']]]);

    $this->actingAs($this->admin)->put("/admin/doctors/{$this->doctor->id}", faqPayload())->assertSessionHasNoErrors();

    expect($this->doctor->refresh()->faqs)->toEqual([['question' => 'Q?', 'answer' => 'A.']]);

    $this->actingAs($this->admin)->put("/admin/doctors/{$this->doctor->id}", faqPayload(['faqs' => []]))->assertSessionHasNoErrors();

    expect($this->doctor->refresh()->faqs)->toBe([]);
});

it('validates faq items and the maximum count', function (): void {
    $put = fn (array $faqs) => $this->actingAs($this->admin)->put("/admin/doctors/{$this->doctor->id}", faqPayload(['faqs' => $faqs]));

    $put([['question' => '', 'answer' => 'A']])->assertSessionHasErrors('faqs.0.question');
    $put([['question' => 'Q', 'answer' => '']])->assertSessionHasErrors('faqs.0.answer');
    $put(array_fill(0, 21, ['question' => 'Q', 'answer' => 'A']))->assertSessionHasErrors('faqs');
});

it('shows faqs and FAQPage markup on the public profile, in the visitor language', function (): void {
    $this->doctor->update(['faqs' => [['question' => 'English question?', 'answer' => 'English answer.']]]);
    $this->doctor->translations()->create(['locale' => 'bn', 'full_name' => 'ডা. এক', 'faqs' => [['question' => 'বাংলা প্রশ্ন?', 'answer' => 'বাংলা উত্তর।']]]);

    $this->withUnencryptedCookie(LocaleService::COOKIE, 'en')->get('/doctors/dr-faq')
        ->assertOk()->assertSee('English question?')->assertSee('"@type":"FAQPage"', false)->assertDontSee('বাংলা প্রশ্ন?');

    $this->withUnencryptedCookie(LocaleService::COOKIE, 'bn')->get('/doctors/dr-faq')
        ->assertOk()->assertSee('বাংলা প্রশ্ন?')->assertDontSee('English question?');
});

it('hides the faq section when the doctor has none', function (): void {
    $this->withUnencryptedCookie(LocaleService::COOKIE, 'en')->get('/doctors/dr-faq')
        ->assertOk()->assertDontSee('id="faq"', false)->assertDontSee('FAQPage');
});

it('lays the chambers out by how many the doctor has', function (): void {
    $get = fn () => $this->withUnencryptedCookie(LocaleService::COOKIE, 'en')->get('/doctors/dr-faq');
    $add = fn (string $name) => Chamber::factory()->create(['doctor_id' => $this->doctor->id, 'name' => $name, 'schedule' => ChamberFactory::schedule(['saturday', 'sunday', 'thursday', 'friday'], '17:00', '21:00')]);

    $add('Alpha Clinic');
    $get()->assertOk()->assertSee('Alpha Clinic')->assertSee('Weekly schedule')->assertSee('Call chamber')->assertDontSee('Chamber 1')->assertDontSee('View details');

    $add('Beta Clinic');
    $get()->assertOk()->assertSee('Chamber 1')->assertSee('Chamber 2')->assertSee('Mon – Wed')->assertDontSee('View details');

    $add('Gamma Clinic');
    $get()->assertOk()->assertSee('Gamma Clinic')->assertSee('View details')->assertSee('Weekly schedule');
});
