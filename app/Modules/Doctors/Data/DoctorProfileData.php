<?php

namespace App\Modules\Doctors\Data;

use App\Modules\Doctors\Enums\DoctorType;
use App\Modules\Doctors\Models\Doctor;
use App\Support\RichText;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;

final class DoctorProfileData extends Data
{
    public function __construct(
        public string $title,
        public string $first_name,
        public string $last_name,
        public array $specialties,
        public string $degrees,
        public ?string $headline,
        public ?string $bio,
        public ?string $email,
        public ?string $phone,
        public ?string $registration_number,
        public int $years_of_experience,
        public array $languages,
        public array $services,
        public array $education,
        public array $experience,
        public array $social,
        public ?array $faqs = null,
        public ?array $bn = null,
        public ?string $profile_photo_url = null,
        public ?string $slug = null,
        public ?string $status = null,
        public ?string $type = null,
    ) {}

    public static function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:20'],
            'first_name' => ['required', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'specialties' => ['required', 'array', 'min:1', 'max:5'],
            'specialties.*' => ['string', 'distinct', 'exists:specialties,slug'],
            'degrees' => ['required', 'string', 'max:255'],
            'headline' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:20000', RichText::max(3000)],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'regex:/^\+?[0-9\s\-]{10,18}$/'],
            'registration_number' => ['nullable', 'string', 'max:40'],
            'type' => ['nullable', Rule::enum(DoctorType::class)],
            'years_of_experience' => ['required', 'integer', 'between:0,70'],
            'languages' => [request()->routeIs('admin.doctors.update') ? 'present' : 'required', 'array', 'max:10'],
            'languages.*' => ['string', 'max:40'],
            'services' => ['present', 'array', 'max:30'],
            'services.*' => ['string', 'max:100'],
            'education' => ['present', 'array', 'max:15'],
            'education.*.degree' => ['required', 'string', 'max:120'],
            'education.*.institution' => ['required', 'string', 'max:150'],
            'education.*.country' => ['required', 'string', 'max:60'],
            'education.*.year' => ['required', 'integer', 'between:1950,2100'],
            'experience' => ['present', 'array', 'max:15'],
            'experience.*.role' => ['required', 'string', 'max:120'],
            'experience.*.organization' => ['required', 'string', 'max:150'],
            'experience.*.startYear' => ['required', 'integer', 'between:1950,2100'],
            'experience.*.endYear' => ['nullable', 'integer', 'between:1950,2100'],
            'faqs' => ['sometimes', 'array', 'max:20'],
            'faqs.*.question' => ['required', 'string', 'max:200'],
            'faqs.*.answer' => ['required', 'string', 'max:1500'],
            'social' => ['present', 'array'],
            'social.facebook' => ['nullable', 'url', 'max:255'],
            'social.youtube' => ['nullable', 'url', 'max:255'],
            'social.website' => ['nullable', 'url', 'max:255'],
            'social.linkedin' => ['nullable', 'url', 'max:255'],
            'bn' => ['nullable', 'array'],
            'bn.full_name' => ['nullable', 'string', 'max:255'],
            'bn.headline' => ['nullable', 'string', 'max:255'],
            'bn.bio' => ['nullable', 'string', 'max:20000', RichText::max(3000)],
            'bn.services' => ['nullable', 'array', 'max:30'],
            'bn.services.*' => ['string', 'max:100'],
            'bn.faqs' => ['nullable', 'array', 'max:20'],
            'bn.faqs.*.question' => ['required', 'string', 'max:200'],
            'bn.faqs.*.answer' => ['required', 'string', 'max:1500'],
        ];
    }

    public static function fromModel(Doctor $doctor): self
    {
        $bn = $doctor->translations->firstWhere('locale', 'bn');

        return new self(
            title: $doctor->title,
            first_name: $doctor->first_name,
            last_name: $doctor->last_name,
            specialties: $doctor->specialties->pluck('slug')->all(),
            degrees: $doctor->degrees,
            headline: $doctor->headline,
            bio: RichText::html($doctor->bio),
            email: $doctor->email,
            phone: $doctor->phone,
            registration_number: $doctor->registration_number,
            years_of_experience: $doctor->years_of_experience,
            languages: $doctor->languages,
            services: $doctor->services,
            education: $doctor->education,
            experience: $doctor->experience,
            faqs: $doctor->faqs ?? [],
            social: [...['facebook' => '', 'youtube' => '', 'website' => '', 'linkedin' => ''], ...$doctor->social],
            bn: $bn ? [
                'full_name' => $bn->full_name,
                'headline' => $bn->headline,
                'bio' => RichText::html($bn->bio),
                'services' => $bn->services ?? [],
                'faqs' => $bn->faqs ?? [],
            ] : null,
            profile_photo_url: $doctor->profile_photo_url,
            slug: $doctor->slug,
            status: $doctor->status->value,
            type: $doctor->type->value,
        );
    }
}
