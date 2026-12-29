<?php

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Billing\Services\DoctorBillingService;
use App\Modules\Blogs\Models\BlogPost;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Hospitals\Models\Hospital;
use App\Modules\Reviews\Models\Review;
use App\Modules\Sms\Models\SmsLog;
use App\Modules\Sms\Services\PhoneOtpService;
use App\Modules\Sms\Services\SmsPurchaseService;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->admin = User::factory()->role(UserRole::Admin)->create();
});

it('limits the admin area to admins', function (): void {
    $this->get('/admin')->assertRedirect(route('admin.login'));
    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();

    foreach (['/admin', '/admin/doctors', '/admin/reviews', '/admin/articles', '/admin/specialties', '/admin/hospitals', '/admin/hospitals/new', '/admin/users', '/admin/sms', '/admin/sms/purchases', '/admin/sms/settings', '/admin/invoices', '/admin/ai'] as $path) {
        $this->actingAs($this->admin)->get($path)->assertOk();
    }
});

it('serves every admin page through inertia', function (): void {
    $pages = [
        '/admin' => 'Admin/Overview', '/admin/invoices' => 'Admin/Invoices/Index', '/admin/users' => 'Admin/Users/Index',
        '/admin/reviews' => 'Admin/Reviews/Index', '/admin/articles' => 'Admin/Articles/Index', '/admin/specialties' => 'Admin/Specialties/Index',
        '/admin/hospitals' => 'Admin/Hospitals/Index', '/admin/hospitals/new' => 'Admin/Hospitals/Form', '/admin/ai' => 'Admin/Ai/Index',
        '/admin/sms' => 'Admin/Sms/Log', '/admin/sms/purchases' => 'Admin/Sms/Purchases', '/admin/sms/settings' => 'Admin/Sms/Settings',
    ];

    foreach ($pages as $path => $component) {
        $this->actingAs($this->admin)->get($path)->assertInertia(fn (Assert $page) => $page->component($component));
    }
});

it('lists doctor invoices with the doctor details', function (): void {
    $doctor = Doctor::factory()->unpaid()->create(['profile_photo_url' => 'https://example.com/p.jpg']);
    Chamber::factory()->create(['doctor_id' => $doctor->id]);
    $invoice = app(DoctorBillingService::class)->submit($doctor, ['appointments'], 2, 'bkash', 'TXN-ADMIN-1');

    $this->actingAs($this->admin)->get('/admin/invoices?status=pending')->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Invoices/Index')
        ->where('invoices.meta.total', 1)
        ->where('invoices.data.0.id', $invoice->id)
        ->where('invoices.data.0.transaction_ref', 'TXN-ADMIN-1')
        ->where('invoices.data.0.doctor_name', $doctor->fullName())
        ->where('filters.status', 'pending'));
});

it('approves a pending doctor, which publishes the profile and refreshes counts and sitemap', function (): void {
    Cache::flush();
    $doctor = Doctor::factory()->create(['slug' => 'dr-pending', 'status' => DoctorStatus::Pending, 'published_at' => null]);
    Chamber::factory()->create(['doctor_id' => $doctor->id]);

    $this->get('/doctors/dr-pending')->assertNotFound();
    $this->get('/sitemap-doctors.xml')->assertDontSee('dr-pending');

    $this->actingAs($this->admin)->get('/admin')->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Overview')->where('pending.0.id', $doctor->id)->where('pending.0.name', $doctor->fullName()));
    $this->actingAs($this->admin)->patch("/admin/doctors/{$doctor->id}/status", ['status' => 'published'])->assertRedirect();

    $doctor->refresh();
    expect($doctor->status)->toBe(DoctorStatus::Published)->and($doctor->published_at)->not->toBeNull();

    $this->get('/doctors/dr-pending')->assertOk();
    $this->get('/sitemap-doctors.xml')->assertSee('dr-pending');
    expect(Specialty::query()->whereKey($doctor->specialties()->value('specialties.id'))->value('doctors_count'))->toBe(1);

    $this->actingAs($this->admin)->patch("/admin/doctors/{$doctor->id}/status", ['status' => 'suspended']);
    $this->get('/doctors/dr-pending')->assertNotFound();
    $this->actingAs($this->admin)->patch("/admin/doctors/{$doctor->id}/status", ['status' => 'bogus'])->assertSessionHasErrors('status');
});

it('filters and edits doctors', function (): void {
    $doctor = Doctor::factory()->create(['first_name' => 'Zakaria', 'last_name' => 'Mamun']);
    Doctor::factory()->create(['first_name' => 'Other', 'last_name' => 'Person']);

    $this->actingAs($this->admin)->get('/admin/doctors?q=zakaria')->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Doctors/Index')->where('doctors.meta.total', 1)->where('doctors.data.0.firstName', 'Zakaria'));

    $payload = [
        'title' => 'Prof.', 'first_name' => 'Zakaria', 'last_name' => 'Mamun', 'specialties' => ['neurology', 'medicine'], 'degrees' => 'MBBS, MD',
        'years_of_experience' => 22, 'status' => 'published', 'headline' => 'Updated', 'email' => 'z@example.com',
        'languages' => ['English'], 'services' => [], 'education' => [], 'experience' => [], 'social' => [],
    ];

    $this->actingAs($this->admin)->put("/admin/doctors/{$doctor->id}", $payload)->assertRedirect();
    expect($doctor->refresh()->title)->toBe('Prof.')->and($doctor->years_of_experience)->toBe(22)
        ->and($doctor->specialties->pluck('slug')->all())->toBe(['neurology', 'medicine']);

    $this->actingAs($this->admin)->get('/admin/doctors?q=zakaria&specialty=Medicine')->assertInertia(fn (Assert $page) => $page
        ->where('doctors.meta.total', 1)->where('doctors.data.0.specialty', 'Neurology, Medicine'));

    $this->actingAs($this->admin)->put("/admin/doctors/{$doctor->id}", [...$payload, 'specialties' => ['missing']])->assertSessionHasErrors('specialties.0');
});

it('moderates reviews and articles', function (): void {
    $doctor = Doctor::factory()->create(['slug' => 'dr-mod']);
    app(PhoneOtpService::class)->issue('01711111111', 'review', 'review');
    app(PhoneOtpService::class)->issue('01722222222', 'review', 'review');
    $this->postJson('/api/v1/doctors/dr-mod/reviews', ['patient_name' => 'A', 'phone' => '01711111111', 'rating' => 1, 'comment' => 'Not a good experience at all.', 'code' => '123456']);
    $this->postJson('/api/v1/doctors/dr-mod/reviews', ['patient_name' => 'B', 'phone' => '01722222222', 'rating' => 5, 'comment' => 'Wonderful and attentive care.', 'code' => '123456']);
    $review = Review::query()->where('rating', 1)->firstOrFail();

    $this->actingAs($this->admin)->patch("/admin/reviews/{$review->id}", ['visible' => 0])->assertRedirect();
    expect($doctor->refresh()->rating)->toBe(5.0)->and($review->refresh()->status)->toBe('hidden');

    $this->actingAs($this->admin)->get('/admin/reviews?status=hidden')->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Reviews/Index')->where('reviews.meta.total', 1)->where('reviews.data.0.comment', 'Not a good experience at all.'));

    $post = BlogPost::query()->create(['doctor_id' => $doctor->id, 'slug' => 'a-post', 'title' => 'A post', 'excerpt' => 'x', 'category' => 'c', 'content_html' => '<p>body</p>', 'status' => 'published', 'published_at' => now()]);
    $this->actingAs($this->admin)->patch("/admin/articles/{$post->id}", ['status' => 'draft'])->assertRedirect();
    expect($post->refresh()->status)->toBe('draft');
    $this->get('/doctors/dr-mod/blogs/a-post')->assertNotFound();
});

it('manages specialties and protects those in use', function (): void {
    $this->actingAs($this->admin)->post('/admin/specialties', ['name' => 'Nephrology', 'name_bn' => 'কিডনিরোগ'])->assertRedirect();
    $specialty = Specialty::query()->where('slug', 'nephrology')->firstOrFail();

    $this->actingAs($this->admin)->post('/admin/specialties', ['name' => 'Nephrology'])->assertSessionHasErrors('name');
    $this->actingAs($this->admin)->put("/admin/specialties/{$specialty->id}", ['name' => 'Renal medicine', 'name_bn' => 'কিডনি'])->assertRedirect();
    expect($specialty->refresh()->name)->toBe('Renal medicine')->and($specialty->slug)->toBe('nephrology');

    Doctor::factory()->withSpecialties('medicine', 'nephrology')->create();
    $this->actingAs($this->admin)->delete("/admin/specialties/{$specialty->id}")->assertSessionHasErrors('specialty');

    $unused = Specialty::query()->where('slug', 'psychiatry')->firstOrFail();
    $this->actingAs($this->admin)->delete("/admin/specialties/{$unused->id}")->assertRedirect();
    expect(Specialty::query()->whereKey($unused->id)->exists())->toBeFalse();
});

it('creates, updates and deletes hospitals', function (): void {
    $payload = [
        'name' => 'City Care Hospital', 'ownership' => 'Private', 'area' => 'gulshan', 'address' => 'Road 1', 'phone' => '029999999',
        'about' => 'A hospital.', 'departments' => 'Cardiology, ENT, Cardiology', 'featured' => 1, 'beds' => 120,
    ];

    $this->actingAs($this->admin)->post('/admin/hospitals', $payload)->assertRedirect(route('admin.hospitals.index'));
    $hospital = Hospital::query()->firstOrFail();

    expect($hospital->slug)->toBe('city-care-hospital')->and($hospital->departments)->toBe(['Cardiology', 'ENT'])->and($hospital->featured)->toBeTrue();
    $this->get('/hospitals/city-care-hospital')->assertOk()->assertSee('City Care Hospital');

    $this->actingAs($this->admin)->put("/admin/hospitals/{$hospital->id}", [...$payload, 'name' => 'City Care Hospital Ltd', 'area' => 'uttara'])->assertRedirect();
    expect($hospital->refresh()->name)->toBe('City Care Hospital Ltd')->and($hospital->slug)->toBe('city-care-hospital');

    $this->actingAs($this->admin)->post('/admin/hospitals', [...$payload, 'area' => 'nowhere'])->assertSessionHasErrors('area');

    $doctor = Doctor::factory()->create();
    $chamber = Chamber::factory()->create(['doctor_id' => $doctor->id, 'hospital_id' => $hospital->id]);
    $this->actingAs($this->admin)->delete("/admin/hospitals/{$hospital->id}")->assertRedirect();
    expect($chamber->refresh()->hospital_id)->toBeNull();
});

it('formats the hospital about text and strips unsafe html', function (): void {
    $payload = [
        'name' => 'Rich Hospital', 'ownership' => 'Private', 'area' => 'gulshan', 'address' => 'Road 1', 'phone' => '029999999', 'departments' => 'ENT',
        'about' => '<p>Care in <strong>Gulshan</strong></p><script>alert(1)</script>', 'about_bn' => '<p>গুলশানে <strong>সেবা</strong></p>',
    ];

    $this->actingAs($this->admin)->post('/admin/hospitals', $payload)->assertSessionHasNoErrors();
    $hospital = Hospital::query()->sole();
    expect($hospital->about)->toBe('<p>Care in <strong>Gulshan</strong></p>');

    $this->withUnencryptedCookie('locale', 'bn')->get('/hospitals/rich-hospital')->assertOk()->assertSee('<strong>সেবা</strong>', false)
        ->assertSee('<meta name="description" content="গুলশানে সেবা">', false);

    $this->getJson('/api/v1/hospitals/rich-hospital', ['Accept-Language' => 'en'])->assertOk()
        ->assertJsonFragment(['about' => 'Care in Gulshan', 'about_html' => '<p>Care in <strong>Gulshan</strong></p>']);

    $this->actingAs($this->admin)->post('/admin/hospitals', [...$payload, 'about' => ''])->assertSessionHasErrors('about');
    $this->actingAs($this->admin)->post('/admin/hospitals', [...$payload, 'about_bn' => '<p>'.str_repeat('a', 2001).'</p>'])->assertSessionHasErrors('about_bn');
});

it('deactivates users, revokes tokens and blocks self deactivation', function (): void {
    $user = User::factory()->role(UserRole::Patient)->create(['email' => 'p@example.com']);
    $user->createToken('mobile');

    $this->actingAs($this->admin)->patch("/admin/users/{$user->id}", ['active' => 0])->assertRedirect();
    expect($user->refresh()->is_active)->toBeFalse()->and($user->tokens()->count())->toBe(0);

    $this->postJson('/api/v1/auth/login', ['email' => 'p@example.com', 'password' => 'password'])->assertUnprocessable();
    $this->actingAs($this->admin)->patch("/admin/users/{$this->admin->id}", ['active' => 0])->assertSessionHasErrors('user');

    $this->actingAs($this->admin)->get('/admin/users?role=patient&search=p@')->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Users/Index')->where('users.data.0.email', 'p@example.com')->where('selfId', $this->admin->id));
    SmsLog::query()->create(['recipient' => '01711111111', 'kind' => 'received', 'body' => 'Hello there', 'status' => 'sent']);
    $this->actingAs($this->admin)->get('/admin/sms')->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Sms/Log')->where('logs.data.0.body', 'Hello there'));
});

it('shows the admin how many SMS purchases are waiting and lists them', function (): void {
    $doctor = Doctor::factory()->create();
    app(SmsPurchaseService::class)->request($doctor->id, 500, 'bkash', 'TX123456');

    $this->actingAs($this->admin)->get('/admin/sms/purchases')->assertInertia(fn (Assert $page) => $page
        ->where('panel.pending.smsPurchases', 1)
        ->where('panel.pending.invoices', 0)
        ->has('purchases.data', 1)
        ->where('purchases.data.0.status', 'pending'));
});
