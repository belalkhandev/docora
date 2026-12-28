<?php

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Portal\Http\Middleware\EnsurePatientSession;

beforeEach(fn () => $this->withUnencryptedCookie('locale', 'en'));

it('has one login button and one way to join in the header', function (): void {
    $this->get('/')->assertOk()
        ->assertSee(locale_route('login'))
        ->assertSee(locale_route('join.choose'))
        ->assertSee('For doctors &amp; organizations', false)
        ->assertDontSee('Login as Doctor')
        ->assertDontSee('Join as a clinic');

    $doctor = User::factory()->role(UserRole::Doctor)->create(['name' => 'Dr. Header Name']);
    $this->actingAs($doctor)->get('/')->assertOk()->assertSee('Dr. Header Name');
});

it('sends a logged in patient to their own pages', function (): void {
    $this->withSession([EnsurePatientSession::KEY => '01711223344'])->get('/')->assertOk()->assertSee(url('/patient'))->assertSee('My health');
});

it('opens the form of the person who is logging in', function (): void {
    $opens = fn (string $url): string => $this->get($url)->assertOk()->viewData('professional') ? 'professional' : 'patient';

    expect($opens('/login'))->toBe('patient')
        ->and($opens('/login?as=doctor'))->toBe('professional')
        ->and($opens('/login?as=patient'))->toBe('patient');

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
        ->assertSee('Join as a doctor')->assertSee(locale_route('join'))
        ->assertSee('Join as an organization')->assertSee(locale_route('organizations.apply'));

    $this->withUnencryptedCookie('locale', 'bn')->get('/join')->assertOk()->assertSee('প্রতিষ্ঠান হিসেবে যোগ দিন');
});
