<?php

namespace App\Modules\Organizations\Database\Seeders;

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Enums\OrganizationStatus;
use App\Modules\Organizations\Enums\OrganizationType;
use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\Models\OrganizationPage;
use App\Modules\Organizations\Services\OrgPublicPages;
use Illuminate\Database\Seeder;

/**
 * One verified organization per type, each with a published landing page and a few linked doctors,
 * so /organizations and /organizations/{slug} have something to show locally. Safe to run again.
 */
final class OrganizationSeeder extends Seeder
{
    public function run(OrgPublicPages $pages): void
    {
        $doctorIds = Doctor::query()->published()->orderBy('doctors.id')->pluck('doctors.id')->all();
        $offset = 0;

        foreach (OrganizationType::cases() as $type) {
            $demo = $this->demo($type);

            $owner = User::query()->where('email', "org-{$type->value}@docora.test")->first()
                ?? User::factory()->role(UserRole::Organization)->create([
                    'name' => "{$type->label()} Owner",
                    'email' => "org-{$type->value}@docora.test",
                ]);

            $organization = Organization::query()->updateOrCreate(['slug' => $demo['slug']], [
                'type' => $type,
                'name' => $demo['name'],
                'name_bn' => $demo['name_bn'],
                'status' => OrganizationStatus::Active,
                'phone' => $demo['phone'],
                'email' => "hello@{$demo['slug']}.test",
                'address' => $demo['locations'][0]['address'],
                'verified_at' => now(),
            ]);

            OrganizationMember::query()->updateOrCreate(
                ['organization_id' => $organization->id, 'user_id' => $owner->id],
                ['role' => OrgRole::Owner],
            );

            OrganizationPage::query()->updateOrCreate(['organization_id' => $organization->id], [
                'tagline' => $demo['tagline'],
                'tagline_bn' => $demo['tagline_bn'],
                'about' => $demo['about'],
                'established' => $demo['established'],
                'beds' => $demo['beds'],
                'accreditation' => $demo['accreditation'],
                'services' => $demo['services'],
                'tests' => $demo['tests'],
                'locations' => $demo['locations'],
                'faqs' => $demo['faqs'],
                'social' => ['website' => "https://{$demo['slug']}.example.com", 'facebook' => "https://facebook.com/{$demo['slug']}"],
                'meta_title' => mb_substr($demo['name'].' | Docora', 0, 70),
                'meta_description' => mb_substr($demo['tagline'], 0, 170),
                'is_published' => true,
                'published_at' => now(),
                'unpublished_reason' => null,
            ]);

            foreach (array_slice($doctorIds, $offset, $demo['doctors']) as $doctorId) {
                OrganizationDoctor::query()->updateOrCreate(
                    ['organization_id' => $organization->id, 'doctor_id' => $doctorId],
                    ['status' => MembershipStatus::Active, 'catalog_enabled' => true, 'show_on_org_page' => true, 'joined_at' => now()],
                );
            }
            $offset += $demo['doctors'];

            $pages->forget($organization);
        }
    }

    /** @return array<string, mixed> */
    private function demo(OrganizationType $type): array
    {
        $faqs = [
            ['question' => 'How do I book an appointment?', 'answer' => 'Pick a doctor below and choose a time on their profile, or call our front desk.', 'question_bn' => null, 'answer_bn' => null],
            ['question' => 'Do you accept walk-in patients?', 'answer' => 'Yes. Booked patients are seen first, then walk-ins in order of arrival.', 'question_bn' => null, 'answer_bn' => null],
        ];

        return match ($type) {
            OrganizationType::Hospital => [
                'slug' => 'demo-green-life-hospital',
                'name' => 'Green Life General Hospital',
                'name_bn' => 'গ্রিন লাইফ জেনারেল হাসপাতাল',
                'phone' => '01711000001',
                'tagline' => 'Round-the-clock care with specialists under one roof.',
                'tagline_bn' => 'এক ছাদের নিচে ২৪ ঘণ্টা বিশেষজ্ঞ সেবা।',
                'about' => "Green Life General Hospital has served Dhanmondi and the surrounding areas for more than twenty years.\n\nWe run a 24 hour emergency unit, modern operating theatres and an ICU, with consultants across medicine, surgery, gynaecology and paediatrics.",
                'established' => 2003,
                'beds' => 250,
                'accreditation' => 'DGHS licensed',
                'services' => [
                    ['name' => 'Emergency care', 'name_bn' => 'জরুরি সেবা', 'description' => '24/7 emergency unit with on-duty consultants.', 'price' => null],
                    ['name' => 'Intensive care (ICU)', 'name_bn' => null, 'description' => '20 bed ICU with ventilator support.', 'price' => null],
                    ['name' => 'Normal delivery & C-section', 'name_bn' => null, 'description' => 'Maternity ward with NICU backup.', 'price' => 'From ৳25,000'],
                    ['name' => 'Health check-up package', 'name_bn' => null, 'description' => 'Blood tests, ECG, X-ray and a consultation.', 'price' => '৳3,500'],
                ],
                'tests' => [],
                'locations' => [
                    ['name' => 'Main hospital', 'address' => 'House 32, Road 2, Dhanmondi, Dhaka 1205', 'area' => 'Dhanmondi', 'phone' => '01711000001', 'emergency_phone' => '01711000099', 'hours' => 'Open 24 hours', 'map_url' => null],
                ],
                'faqs' => $faqs,
                'doctors' => 6,
            ],
            OrganizationType::Clinic => [
                'slug' => 'demo-shanti-family-clinic',
                'name' => 'Shanti Family Clinic',
                'name_bn' => 'শান্তি ফ্যামিলি ক্লিনিক',
                'phone' => '01711000002',
                'tagline' => 'Friendly family doctors for every age.',
                'tagline_bn' => 'সব বয়সের জন্য পারিবারিক চিকিৎসক।',
                'about' => 'Shanti Family Clinic offers everyday care for the whole family, from child check-ups to diabetes and blood pressure follow-ups.',
                'established' => 2015,
                'beds' => 20,
                'accreditation' => null,
                'services' => [
                    ['name' => 'General consultation', 'name_bn' => null, 'description' => 'Fever, cough, stomach and other everyday problems.', 'price' => '৳600'],
                    ['name' => 'Child vaccination', 'name_bn' => null, 'description' => 'EPI and optional vaccines.', 'price' => null],
                    ['name' => 'Diabetes follow-up', 'name_bn' => null, 'description' => 'Sugar check, diet advice and medicine review.', 'price' => '৳800'],
                ],
                'tests' => [],
                'locations' => [
                    ['name' => 'Mirpur branch', 'address' => 'Plot 14, Section 10, Mirpur, Dhaka 1216', 'area' => 'Mirpur', 'phone' => '01711000002', 'emergency_phone' => null, 'hours' => 'Sat–Thu, 9am–10pm', 'map_url' => null],
                    ['name' => 'Uttara branch', 'address' => 'House 5, Sector 7, Uttara, Dhaka 1230', 'area' => 'Uttara', 'phone' => '01711000012', 'emergency_phone' => null, 'hours' => 'Sat–Thu, 4pm–10pm', 'map_url' => null],
                ],
                'faqs' => $faqs,
                'doctors' => 4,
            ],
            OrganizationType::Consultation => [
                'slug' => 'demo-city-consultation',
                'name' => 'City Consultation Centre',
                'name_bn' => 'সিটি কনসালটেশন সেন্টার',
                'phone' => '01711000006',
                'tagline' => 'Specialists of every field, by appointment.',
                'tagline_bn' => 'অ্যাপয়েন্টমেন্ট নিয়ে সব বিভাগের বিশেষজ্ঞ।',
                'about' => 'City Consultation Centre has rooms for specialists who see patients in the evening.',
                'established' => 2018,
                'beds' => null,
                'accreditation' => null,
                'services' => [
                    ['name' => 'Specialist consultation', 'name_bn' => null, 'description' => 'Book a serial with the doctor of your choice.', 'price' => null],
                ],
                'tests' => [],
                'locations' => [
                    ['name' => 'Dhanmondi', 'address' => 'Road 27, Dhanmondi, Dhaka 1209', 'area' => 'Dhanmondi', 'phone' => '01711000006', 'emergency_phone' => null, 'hours' => 'Every day, 9am–10pm', 'map_url' => null],
                ],
                'faqs' => $faqs,
                'doctors' => 3,
            ],
            OrganizationType::Diagnostic => [
                'slug' => 'demo-precision-diagnostics',
                'name' => 'Precision Diagnostic Centre',
                'name_bn' => 'প্রিসিশন ডায়াগনস্টিক সেন্টার',
                'phone' => '01711000003',
                'tagline' => 'Accurate reports, on time, every time.',
                'tagline_bn' => 'সঠিক রিপোর্ট, সময়মতো।',
                'about' => 'Precision Diagnostic Centre runs a fully automated lab, digital X-ray and ultrasound, with reports sent to your phone.',
                'established' => 2010,
                'beds' => null,
                'accreditation' => 'ISO 15189 accredited lab',
                'services' => [
                    ['name' => 'Home sample collection', 'name_bn' => null, 'description' => 'We collect blood samples from your home inside Dhaka.', 'price' => '৳300'],
                ],
                'tests' => [
                    ['name' => 'Complete blood count (CBC)', 'sample' => 'Blood', 'report_time' => 'Same day', 'price' => '৳400'],
                    ['name' => 'HbA1c', 'sample' => 'Blood', 'report_time' => 'Same day', 'price' => '৳1,200'],
                    ['name' => 'Lipid profile', 'sample' => 'Blood (fasting)', 'report_time' => 'Same day', 'price' => '৳1,000'],
                    ['name' => 'Ultrasound, whole abdomen', 'sample' => null, 'report_time' => '2 hours', 'price' => '৳1,800'],
                    ['name' => 'Chest X-ray (digital)', 'sample' => null, 'report_time' => '1 hour', 'price' => '৳600'],
                ],
                'locations' => [
                    ['name' => 'Panthapath', 'address' => '45 Green Road, Panthapath, Dhaka 1205', 'area' => 'Panthapath', 'phone' => '01711000003', 'emergency_phone' => null, 'hours' => 'Every day, 7am–11pm', 'map_url' => null],
                ],
                'faqs' => [
                    ['question' => 'Do I need to fast before my test?', 'answer' => 'Only for some tests, like lipid profile and fasting sugar. Our team will tell you when you book.', 'question_bn' => null, 'answer_bn' => null],
                    ['question' => 'How do I get my report?', 'answer' => 'We text you a link when it is ready, and you can collect a printed copy at the counter.', 'question_bn' => null, 'answer_bn' => null],
                ],
                'doctors' => 3,
            ],
            OrganizationType::Pharmacy => [
                'slug' => 'demo-sheba-pharmacy',
                'name' => 'Sheba Pharmacy',
                'name_bn' => 'সেবা ফার্মেসি',
                'phone' => '01711000007',
                'tagline' => 'Your neighbourhood pharmacy.',
                'tagline_bn' => 'আপনার এলাকার ফার্মেসি।',
                'about' => 'Sheba Pharmacy has a pharmacist on duty and a room where a doctor sees patients.',
                'established' => 2016,
                'beds' => null,
                'accreditation' => null,
                'services' => [
                    ['name' => 'Home delivery', 'name_bn' => null, 'description' => 'We bring your order to your home inside Mirpur.', 'price' => null],
                ],
                'tests' => [],
                'locations' => [
                    ['name' => 'Mirpur', 'address' => 'Section 10, Mirpur, Dhaka 1216', 'area' => 'Mirpur', 'phone' => '01711000007', 'emergency_phone' => null, 'hours' => 'Every day, 9am–10pm', 'map_url' => null],
                ],
                'faqs' => [],
                'doctors' => 1,
            ],
            OrganizationType::Pharma => [
                'slug' => 'demo-nova-pharmaceuticals',
                'name' => 'Nova Pharmaceuticals Ltd.',
                'name_bn' => 'নোভা ফার্মাসিউটিক্যালস লিমিটেড',
                'phone' => '01711000004',
                'tagline' => 'Quality medicines, made in Bangladesh.',
                'tagline_bn' => 'বাংলাদেশে তৈরি মানসম্মত ওষুধ।',
                'about' => 'Nova Pharmaceuticals makes affordable generic medicines in a WHO-GMP certified plant in Gazipur and supplies pharmacies across the country.',
                'established' => 1998,
                'beds' => null,
                'accreditation' => 'WHO-GMP certified',
                'services' => [],
                'tests' => [],
                'locations' => [
                    ['name' => 'Head office', 'address' => 'Gulshan Avenue, Gulshan 1, Dhaka 1212', 'area' => 'Gulshan', 'phone' => '01711000004', 'emergency_phone' => null, 'hours' => 'Sun–Thu, 9am–6pm', 'map_url' => null],
                ],
                'faqs' => [],
                'doctors' => 0,
            ],
            OrganizationType::Other => [
                'slug' => 'demo-care-plus-physio',
                'name' => 'Care Plus Physiotherapy Centre',
                'name_bn' => null,
                'phone' => '01711000005',
                'tagline' => 'Move better, live better.',
                'tagline_bn' => null,
                'about' => 'Care Plus helps people recover from injuries, surgery and long-term pain with one-to-one physiotherapy sessions.',
                'established' => 2019,
                'beds' => null,
                'accreditation' => null,
                'services' => [
                    ['name' => 'Back & neck pain therapy', 'name_bn' => null, 'description' => 'Assessment and a personal exercise plan.', 'price' => '৳1,000 per session'],
                    ['name' => 'Post-surgery rehabilitation', 'name_bn' => null, 'description' => 'Knee, hip and shoulder recovery programmes.', 'price' => null],
                ],
                'tests' => [],
                'locations' => [
                    ['name' => 'Banani', 'address' => 'Road 11, Block E, Banani, Dhaka 1213', 'area' => 'Banani', 'phone' => '01711000005', 'emergency_phone' => null, 'hours' => 'Sat–Thu, 8am–8pm', 'map_url' => null],
                ],
                'faqs' => $faqs,
                'doctors' => 2,
            ],
        };
    }
}
