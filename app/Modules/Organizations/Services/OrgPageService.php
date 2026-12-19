<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Services;

use App\Modules\Organizations\Enums\PageSection;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationPage;
use App\Modules\Organizations\Support\OrgScope;
use App\Modules\Seo\Services\SitemapCache;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Services\SmsService;
use App\Support\RichText;
use App\Support\WebpImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * The organization's side of its public page: edit, images, publish. Changes show at once on a published page.
 */
final readonly class OrgPageService
{
    public function __construct(
        private OrgActivityLogger $activity,
        private OrgPublicPages $public,
        private SmsService $sms,
        private SitemapCache $sitemap,
    ) {}

    public function for(Organization $organization): OrganizationPage
    {
        $page = OrganizationPage::query()->firstOrNew(['organization_id' => $organization->id]);

        if (! $page->exists) {
            $page->sections = PageSection::defaultsFor($organization->type);
        }

        $page->setRelation('organization', $organization);

        return $page;
    }

    /** @param array<string, mixed> $data */
    public function save(OrgScope $scope, array $data): OrganizationPage
    {
        $page = $this->for($scope->organization);
        $type = $scope->organization->type;

        $page->fill([
            ...collect($data)->only(['tagline', 'tagline_bn', 'established', 'beds', 'accreditation', 'meta_title', 'meta_description'])->all(),
            ...collect($data)->only(['about', 'about_bn'])->map(fn (?string $value): ?string => RichText::html($value))->all(),
            'services' => PageSection::Services->allowedFor($type) ? $this->rows($data['services'] ?? [], ['name', 'name_bn', 'description', 'price'], 'name') : [],
            'tests' => PageSection::Tests->allowedFor($type) ? $this->rows($data['tests'] ?? [], ['name', 'sample', 'report_time', 'price'], 'name') : [],
            'locations' => $this->rows($data['locations'] ?? [], ['name', 'address', 'area', 'phone', 'emergency_phone', 'hours', 'map_url'], 'address'),
            'faqs' => $this->rows($data['faqs'] ?? [], ['question', 'answer', 'question_bn', 'answer_bn'], 'question'),
            'social' => array_filter(collect($data['social'] ?? [])->only(['website', 'facebook', 'youtube', 'linkedin'])->map(fn ($value): string => trim((string) $value))->all()),
            'sections' => array_values(array_filter(array_unique($data['sections'] ?? []), fn (string $key): bool => PageSection::tryFrom($key)?->allowedFor($type) ?? false)),
        ]);

        if ($page->is_published && $page->publishGaps() !== []) {
            throw ValidationException::withMessages(['page' => 'A published page still needs: '.implode(' ', $page->publishGaps()).' Unpublish it first to save it incomplete.']);
        }

        $page->save();
        $this->activity->log($scope->organizationId(), $scope->userId, 'page.updated', $page);
        $this->public->forget($scope->organization);

        return $page;
    }

    public function publish(OrgScope $scope, bool $publish): OrganizationPage
    {
        $page = $this->for($scope->organization);

        if ($publish && ($gaps = $page->publishGaps()) !== []) {
            throw ValidationException::withMessages(['page' => implode(' ', $gaps)]);
        }

        $page->fill([
            'is_published' => $publish,
            'published_at' => $publish ? ($page->published_at ?? now()) : $page->published_at,
            'unpublished_reason' => $publish ? null : $page->unpublished_reason,
        ])->save();

        $this->activity->log($scope->organizationId(), $scope->userId, $publish ? 'page.published' : 'page.unpublished', $page);
        $this->public->forget($scope->organization);
        $this->sitemap->flush();

        return $page;
    }

    /** Platform moderation: take a page down and tell the owner why. */
    public function moderate(Organization $organization, int $adminId, string $reason): void
    {
        $page = $this->for($organization);

        if (! $page->exists || ! $page->is_published) {
            return;
        }

        $page->update(['is_published' => false, 'unpublished_reason' => $reason]);
        $this->activity->log($organization->id, $adminId, 'page.moderated', $page, ['reason' => $reason]);
        $this->public->forget($organization);
        $this->sitemap->flush();

        if ($phone = $organization->owner()?->phone) {
            $this->sms->queue($phone, SmsKind::Custom, "Docora took down the public page of {$organization->name}: {$reason} Fix it in your organization panel and publish again.");
        }
    }

    public function cover(OrgScope $scope, UploadedFile $file): OrganizationPage
    {
        $page = $this->for($scope->organization);
        $old = $page->cover_path;
        $page->fill(['cover_path' => WebpImage::store($file, "organizations/{$scope->organizationId()}", 2000)])->save();
        WebpImage::delete($old);
        $this->public->forget($scope->organization);

        return $page;
    }

    public function logo(OrgScope $scope, UploadedFile $file): void
    {
        $organization = $scope->organization;
        $old = $organization->logo_path;
        $organization->update(['logo_path' => WebpImage::store($file, "organizations/{$organization->id}", 512)]);
        WebpImage::delete($old);
        $this->public->forget($organization);
    }

    public function addPhoto(OrgScope $scope, UploadedFile $file): OrganizationPage
    {
        $page = $this->for($scope->organization);

        if (count($page->gallery) >= OrganizationPage::MAX_GALLERY) {
            throw ValidationException::withMessages(['image' => 'The gallery holds up to '.OrganizationPage::MAX_GALLERY.' photos. Remove one first.']);
        }

        $page->fill(['gallery' => [...$page->gallery, WebpImage::store($file, "organizations/{$scope->organizationId()}/gallery")]])->save();
        $this->public->forget($scope->organization);

        return $page;
    }

    public function removePhoto(OrgScope $scope, int $index): OrganizationPage
    {
        $page = $this->for($scope->organization);
        $gallery = $page->gallery;

        if (isset($gallery[$index])) {
            WebpImage::delete($gallery[$index]);
            unset($gallery[$index]);
            $page->fill(['gallery' => array_values($gallery)])->save();
            $this->public->forget($scope->organization);
        }

        return $page;
    }

    /**
     * @param  list<string>  $fields
     * @return list<array<string, string>>
     */
    private function rows(mixed $rows, array $fields, string $required): array
    {
        return collect(is_array($rows) ? $rows : [])
            ->map(fn ($row): array => collect($fields)->mapWithKeys(fn (string $field): array => [$field => trim((string) (is_array($row) ? ($row[$field] ?? '') : ''))])->all())
            ->filter(fn (array $row): bool => $row[$required] !== '')
            ->values()
            ->all();
    }
}
