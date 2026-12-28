<?php

use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Reviews\Models\Review;
use App\Modules\Reviews\Services\ReviewService;
use App\Modules\Sms\Services\PhoneOtpService;
use Inertia\Testing\AssertableInertia as Assert;

function reviewPayload(array $overrides = []): array
{
    return [
        'patient_name' => 'Rahim Uddin',
        'phone' => '+880 1711-223344',
        'rating' => 5,
        'comment' => 'Very patient and explained everything clearly.',
        'code' => '123456',
        ...$overrides,
    ];
}

function sendReviewCodes(string ...$phones): void
{
    foreach ($phones as $phone) {
        app(PhoneOtpService::class)->issue($phone, 'review', 'review');
    }
}

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->doctor = Doctor::factory()->create(['slug' => 'dr-review', 'rating' => 0, 'reviews_count' => 0]);
    $this->chamber = Chamber::factory()->create(['doctor_id' => $this->doctor->id]);
    sendReviewCodes('01711223344', '01822334455');
});

it('publishes a review and updates the doctor aggregate', function (): void {
    $this->postJson('/api/v1/doctors/dr-review/reviews', reviewPayload())->assertCreated()->assertJsonPath('data.rating', 5)->assertJsonPath('data.verified', false);
    $this->postJson('/api/v1/doctors/dr-review/reviews', reviewPayload(['phone' => '01822334455', 'rating' => 4]))->assertCreated();

    $this->doctor->refresh();
    expect($this->doctor->rating)->toBe(4.5)->and($this->doctor->reviews_count)->toBe(2);

    $this->getJson('/api/v1/doctors/dr-review/reviews')->assertJsonPath('meta.total', 2);
    $this->getJson('/api/v1/doctors/dr-review/reviews/summary')->assertJsonPath('data.count', 2)->assertJsonPath('data.distribution.5', 1);
});

it('marks reviews from patients with a completed visit as verified and blocks duplicates', function (): void {
    Appointment::factory()->create([
        'chamber_id' => $this->chamber->id,
        'patient_phone' => '01711223344',
        'status' => AppointmentStatus::Completed,
    ]);

    $this->postJson('/api/v1/doctors/dr-review/reviews', reviewPayload())->assertCreated()->assertJsonPath('data.verified', true);
    sendReviewCodes('01922334455');
    sendReviewCodes('01622334455');
    Appointment::factory()->create(['chamber_id' => $this->chamber->id, 'patient_phone' => '01622334455', 'status' => AppointmentStatus::Confirmed]);
    $this->postJson('/api/v1/doctors/dr-review/reviews', reviewPayload(['phone' => '01622334455']))->assertCreated()->assertJsonPath('data.verified', false);

    $this->travel(2)->minutes();
    sendReviewCodes('01711223344');
    $this->postJson('/api/v1/doctors/dr-review/reviews', reviewPayload(['phone' => '01711223344']))->assertUnprocessable()->assertJsonValidationErrors('phone');
});

it('validates review input and ignores unpublished doctors', function (): void {
    $this->postJson('/api/v1/doctors/dr-review/reviews', ['rating' => 9])->assertUnprocessable()->assertJsonValidationErrors(['rating', 'patient_name', 'phone']);

    Doctor::factory()->create(['slug' => 'dr-draft', 'status' => 'draft']);
    $this->postJson('/api/v1/doctors/dr-draft/reviews', reviewPayload())->assertNotFound();
});

it('excludes hidden reviews from the aggregate and the public list', function (): void {
    $this->postJson('/api/v1/doctors/dr-review/reviews', reviewPayload(['rating' => 1]));
    $this->postJson('/api/v1/doctors/dr-review/reviews', reviewPayload(['phone' => '01822334455', 'rating' => 5]));

    app(ReviewService::class)->setVisibility(Review::query()->where('rating', 1)->value('id'), false);

    expect($this->doctor->refresh()->rating)->toBe(5.0)->and($this->doctor->reviews_count)->toBe(1);
    $this->getJson('/api/v1/doctors/dr-review/reviews')->assertJsonPath('meta.total', 1);
});

it('shows reviews and the form on the public profile and accepts web submissions', function (): void {
    $this->post('/doctors/dr-review/reviews', reviewPayload())->assertRedirect(route('doctors.show', 'dr-review').'#reviews');

    $this->withUnencryptedCookie('locale', 'en')->get('/doctors/dr-review')
        ->assertOk()
        ->assertSee('Rahim Uddin')
        ->assertSee('Write a review')
        ->assertSee('name="code"', false)
        ->assertSee('x-data="reviewForm(', false)
        ->assertSee('"@type":"AggregateRating"', false);

    $this->post('/doctors/dr-review/reviews', ['rating' => 3])->assertSessionHasErrors(['patient_name', 'phone']);
});

it('lists reviews for the doctor dashboard', function (): void {
    $user = User::factory()->create();
    $this->doctor->update(['user_id' => $user->id]);

    $this->postJson('/api/v1/doctors/dr-review/reviews', reviewPayload(['rating' => 5]));
    $this->postJson('/api/v1/doctors/dr-review/reviews', reviewPayload(['phone' => '01822334455', 'rating' => 2]));

    $this->actingAs($user)->get('/dashboard/reviews')->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Reviews/Index')->where('summary.count', 2)->has('reviews', 2));
});

it('accepts a review only with the code sent to that mobile number', function (): void {
    $this->freezeSecond();
    $url = '/api/v1/doctors/dr-review/reviews';

    $this->postJson($url, reviewPayload(['code' => null]))->assertUnprocessable()->assertJsonValidationErrors('code');
    $this->postJson($url, reviewPayload(['code' => '000000']))->assertUnprocessable()->assertJsonValidationErrors('code');
    $this->postJson($url, reviewPayload(['phone' => '01933445566']))->assertUnprocessable()->assertJsonValidationErrors('code');
    expect(Review::query()->count())->toBe(0);

    $this->travel(2)->minutes();
    $this->postJson("{$url}/code", ['phone' => '01933445566'])->assertOk()->assertJsonPath('data.resend_in', 60);
    $this->postJson("{$url}/code", ['phone' => '01933445566'])->assertUnprocessable()->assertJsonValidationErrors('phone');
    $this->postJson($url, reviewPayload(['phone' => '01933445566']))->assertCreated();
});

it('refuses a review code for a number outside Bangladesh', function (): void {
    $this->postJson('/api/v1/doctors/dr-review/reviews/code', ['phone' => '+44 7700 900123'])->assertUnprocessable()->assertJsonValidationErrors('phone');
});
