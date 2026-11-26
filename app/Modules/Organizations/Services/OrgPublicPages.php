<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Services;

use App\Modules\Doctors\Data\DoctorSearchData;
use App\Modules\Doctors\Data\DoctorSummaryData;
use App\Modules\Doctors\Queries\DoctorSearchQuery;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Enums\OrganizationStatus;
use App\Modules\Organizations\Enums\OrganizationType;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\OrganizationPage;
use App\Modules\Organizations\Support\WebpImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Read side of the public organization pages. Never reads the organization's medicine catalog.
 */
final readonly class OrgPublicPages
{
    public const int DOCTORS_ON_PAGE = 8;

    private const int CACHE_MINUTES = 10;

    public function __construct(private DoctorSearchQuery $search) {}

    /** @return Builder<Organization> */
    public function live(): Builder
    {
        return Organization::query()
            ->where('status', OrganizationStatus::Active->value)
            ->whereNotNull('verified_at')
            ->whereHas('page', fn ($query) => $query->where('is_published', true));
    }

    public function directory(?string $type, ?string $search, int $page, int $perPage = 12): LengthAwarePaginator
    {
        return $this->live()
            ->with(['page'])
            ->when(OrganizationType::tryFrom((string) $type), fn ($query, OrganizationType $value) => $query->where('type', $value->value))
            ->when($search, fn ($query, string $term) => $query->where(fn ($inner) => $inner
                ->where('name', 'like', '%'.addcslashes($term, '%_\\').'%')
                ->orWhere('name_bn', 'like', '%'.addcslashes($term, '%_\\').'%')))
            ->withCount(['memberships as doctors_count' => fn ($query) => $this->listable($query)])
            ->orderByDesc('doctors_count')
            ->orderBy('name')
            ->paginate($perPage, ['*'], 'page', $page)
            ->withQueryString()
            ->through(fn (Organization $organization): array => [
                'name' => $organization->localizedName(),
                'type' => $organization->type->localizedLabel(),
                'tagline' => $organization->page?->localized('tagline'),
                'logo' => WebpImage::url($organization->logo_path),
                'cover' => WebpImage::url($organization->page?->cover_path),
                'area' => collect($organization->page?->locations)->pluck('area')->filter()->first(),
                'doctors' => (int) $organization->getAttribute('doctors_count'),
                'url' => $this->url($organization),
            ]);
    }

    public function findBySlug(string $slug): ?Organization
    {
        return Organization::query()->with('page')->where('slug', $slug)->first();
    }

    /** The canonical URL: a linked public hospital page keeps its own URL. */
    public function url(Organization $organization): string
    {
        $hospital = $organization->hospital_id ? DB::table('hospitals')->where('id', $organization->hospital_id)->value('slug') : null;

        return $hospital
            ? locale_route('hospitals.show', ['hospital' => $hospital])
            : locale_route('organizations.show', ['organization' => $organization->slug]);
    }

    public function isLive(Organization $organization): bool
    {
        return $organization->isActive() && $organization->verified_at !== null && $organization->page?->is_published === true;
    }

    /**
     * Everything the landing page shows, cached per locale for published pages.
     *
     * @return array<string, mixed>
     */
    public function view(Organization $organization, bool $fresh = false): array
    {
        $build = fn (): array => $this->build($organization);
        $view = $fresh ? $build() : Cache::remember($this->key($organization->id, app()->getLocale()), now()->addMinutes(self::CACHE_MINUTES), $build);

        // Doctors are cached as plain arrays because the cache refuses to unserialize objects (cache.serializable_classes).
        $view['doctors'] = array_map(fn (array $doctor): DoctorSummaryData => DoctorSummaryData::from($doctor), $view['doctors']);

        return $view;
    }

    public function forget(Organization|int $organization): void
    {
        $id = $organization instanceof Organization ? $organization->id : $organization;

        foreach (['en', 'bn'] as $locale) {
            Cache::forget($this->key($id, $locale));
        }
    }

    public function doctors(Organization $organization, ?string $specialty, int $page, int $perPage = 12): LengthAwarePaginator
    {
        return $this->search->builder(new DoctorSearchData(specialty: $specialty, per_page: $perPage, page: $page))
            ->whereIn('doctors.id', $this->listable(OrganizationDoctor::query()->where('organization_id', $organization->id))->select('doctor_id'))
            ->with($this->search->relations())
            ->paginate($perPage, page: $page)
            ->withQueryString()
            ->through(DoctorSummaryData::fromModel(...));
    }

    /**
     * Published organization pages a doctor appears on, for the "Works with" row on the doctor's own page.
     *
     * @return list<array{name: string, url: string}>
     */
    public function worksWith(int $doctorId): array
    {
        if (! config('b2b.enabled')) {
            return [];
        }

        return $this->live()
            ->whereHas('memberships', fn ($query) => $this->listable($query->where('doctor_id', $doctorId)))
            ->orderBy('name')
            ->get()
            ->map(fn (Organization $organization): array => ['name' => $organization->localizedName(), 'url' => $this->url($organization)])
            ->all();
    }

    /** The live page of the organization linked to a public hospital, if any. */
    public function forHospital(string $hospitalSlug): ?Organization
    {
        if (! config('b2b.enabled')) {
            return null;
        }

        return $this->live()->with('page')
            ->whereIn('hospital_id', DB::table('hospitals')->where('slug', $hospitalSlug)->select('id'))
            ->first();
    }

    /**
     * @param  Builder<OrganizationDoctor>  $query
     * @return Builder<OrganizationDoctor>
     */
    private function listable(Builder $query): Builder
    {
        return $query->where('status', MembershipStatus::Active->value)
            ->where('show_on_org_page', true)
            ->whereHas('doctor', fn ($doctor) => $doctor->published());
    }

    /** @return array<string, mixed> */
    private function build(Organization $organization): array
    {
        $page = $organization->page ?? new OrganizationPage(['organization_id' => $organization->id]);
        $page->setRelation('organization', $organization);
        $sections = $page->visibleSections();
        $doctors = in_array('doctors', $sections, true) ? $this->doctors($organization, null, 1, self::DOCTORS_ON_PAGE) : null;
        $bn = app()->getLocale() === 'bn';

        return [
            'organization' => [
                'id' => $organization->id,
                'slug' => $organization->slug,
                'name' => $organization->localizedName(),
                'type' => $organization->type->value,
                'type_label' => $organization->type->localizedLabel(),
                'logo' => WebpImage::url($organization->logo_path),
                'phone' => $organization->phone,
                'email' => $organization->email,
                'verified' => $organization->verified_at !== null,
            ],
            'page' => [
                'tagline' => $page->localized('tagline'),
                'about' => $page->localized('about'),
                'established' => $page->established,
                'beds' => $page->beds,
                'accreditation' => $page->accreditation,
                'cover' => WebpImage::url($page->cover_path),
                'services' => array_map(fn (array $service): array => [
                    'name' => $bn && filled($service['name_bn'] ?? null) ? $service['name_bn'] : $service['name'],
                    'description' => $service['description'] ?? '',
                    'price' => $service['price'] ?? '',
                ], $page->services),
                'tests' => $page->tests,
                'locations' => $page->locations,
                'gallery' => array_map(fn (string $path): ?string => WebpImage::url($path), $page->gallery),
                'faqs' => array_map(fn (array $faq): array => [
                    'question' => $bn && filled($faq['question_bn'] ?? null) ? $faq['question_bn'] : $faq['question'],
                    'answer' => $bn && filled($faq['answer_bn'] ?? null) ? $faq['answer_bn'] : $faq['answer'],
                ], $page->faqs),
                'social' => $page->social,
                'meta_title' => $page->meta_title,
                'meta_description' => $page->meta_description,
                'published' => $page->is_published,
            ],
            'sections' => $sections,
            'doctors' => array_map(fn (DoctorSummaryData $doctor): array => $doctor->toArray(), $doctors?->items() ?? []),
            'doctors_total' => $doctors?->total() ?? 0,
            'url' => $this->url($organization),
        ];
    }

    private function key(int $organizationId, string $locale): string
    {
        return "b2b.page.{$organizationId}.{$locale}";
    }
}
