<?php

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Portal\Http\Middleware\EnsurePatientSession;

beforeEach(fn () => $this->withUnencryptedCookie('locale', 'en'));

it('has one login button and a menu link each for doctors and organizations in the header', function (): void {
    $this->get('/')->assertOk()
        ->assertSee(locale_route('login'))
        ->assertSeeInOrder(['<header', 'href="'.url('/join-as-doctor').'"', 'For doctors', 'href="'.url('/for-organizations').'"', 'For organizations', '</nav>'], false)
        ->assertDontSee('Login as Doctor')
        ->assertDontSee('Join as a clinic');

    $doctor = User::factory()->role(UserRole::Doctor)->create(['name' => 'Dr. Header Name']);
    $this->actingAs($doctor)->get('/')->assertOk()->assertSee('Dr. Header Name')->assertDontSee('Join as Doctor');
});

it('shows the emergency number, contact details and one language switch above the header', function (): void {
    $this->get('/')->assertOk()->assertSeeInOrder([
        'Medical emergency? Call',
        'href="tel:01821112886"',
        'href="mailto:support@docora.com.bd"',
        'href="'.route('locale.switch', 'bn').'"',
        '<header',
    ], false)->assertDontSee(route('locale.switch', 'en'));

    $this->withUnencryptedCookie('locale', 'bn')->get('/')->assertOk()->assertSee(route('locale.switch', 'en'))->assertDontSee(route('locale.switch', 'bn'));
});

it('offers login and joining as a doctor in the header, in the light theme only', function (): void {
    $this->get('/')->assertOk()
        ->assertSeeInOrder(['<header', 'href="'.locale_route('login').'"', 'href="'.url('/register').'"', 'Join as Doctor', '</header>'], false)
        ->assertDontSee('Book an Appointment')
        ->assertDontSee('docora-theme', false);
});

it('has a login for patients and for doctors in the footer', function (): void {
    $this->get('/')->assertOk()->assertSeeInOrder([
        '<footer',
        'href="'.url('/patient/login').'"',
        'href="'.locale_route('login', ['as' => 'doctor']).'"',
        'href="'.url('/for-organizations').'"',
        'href="'.locale_route('privacy').'"',
        'href="'.locale_route('refund').'"',
    ], false);
});

it('sends a logged in patient to their own pages', function (): void {
    $this->withSession([EnsurePatientSession::KEY => '01711223344'])->get('/')->assertOk()->assertSee(url('/patient'))->assertSee('My health')->assertDontSee('Join as Doctor');
});

it('stops offering to join as a doctor on a doctor page once a patient is logged in', function (): void {
    $this->seed(CatalogSeeder::class);
    Doctor::factory()->create(['slug' => 'dr-header']);

    $this->get('/doctors/dr-header')->assertOk()->assertSee('Join as Doctor');
    $this->withSession([EnsurePatientSession::KEY => '01711223344'])->get('/doctors/dr-header')->assertOk()
        ->assertSee('My health')->assertDontSee('Join as Doctor');
});

it('opens the login of doctors and organizations unless the patient form was chosen', function (): void {
    $opens = fn (string $url): string => $this->get($url)->assertOk()->viewData('professional') ? 'professional' : 'patient';

    expect($opens('/login'))->toBe('professional')
        ->and($opens('/login?as=doctor'))->toBe('professional')
        ->and($opens('/login?as=patient'))->toBe('patient');
    $this->get('/login')->assertSee('href="'.locale_route('login', ['as' => 'patient']).'"', false)->assertSee('Login as Patient')
        ->assertSeeInOrder(['Not on Docora yet?', 'href="'.locale_route('register').'"', 'Join as Doctor'], false)
        ->assertSee('placeholder="you@example.com or 01XXXXXXXXX"', false)->assertSee('placeholder="Enter your password"', false)
        ->assertDontSee(url('/start'));

    // Stopped at a page of a doctor.
    $this->get('/dashboard')->assertRedirect('/login');
    expect($opens('/login'))->toBe('professional')
        ->and($opens('/login?as=patient'))->toBe('patient');
});

it('comes back to the form that had the mistake', function (): void {
    $this->from('/login')->post('/patient/login', ['phone' => '123'])->assertRedirect('/login');
    $page = $this->get('/login')->assertOk()->assertSee('Enter a valid mobile number, like 01712345678.');
    expect($page->viewData('professional'))->toBeFalse()
        ->and(substr_count($page->getContent(), 'Enter a valid mobile number'))->toBe(1);

    $this->from('/login')->post('/login', ['email' => 'nobody@docora.test', 'password' => 'wrong-pass'])->assertRedirect('/login');
    expect($this->get('/login')->assertOk()->viewData('professional'))->toBeTrue();
});

it('offers doctor and organization on the join page in both languages', function (): void {
    $this->get('/join')->assertOk()
        ->assertSee('Join as a doctor')->assertSee('href="'.locale_route('register').'"', false)
        ->assertSee('Join as an organization')->assertSee(locale_route('organizations.apply'));

    $this->withUnencryptedCookie('locale', 'bn')->get('/join')->assertOk()->assertSee('প্রতিষ্ঠান হিসেবে যোগ দিন');
});
