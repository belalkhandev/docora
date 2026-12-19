<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Enums\PageSection;
use App\Modules\Organizations\Models\OrganizationPage;
use App\Modules\Organizations\Services\OrgPageService;
use App\Modules\Organizations\Services\OrgPublicPages;
use App\Modules\Organizations\Support\OrgScope;
use App\Support\RichText;
use App\Support\WebpImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class PageController extends Controller
{
    private const string IMAGE = 'required|image|mimes:jpg,jpeg,png,webp|max:5120';

    public function __construct(private readonly OrgPageService $pages, private readonly OrgPublicPages $public) {}

    public function edit(OrgScope $scope): Response
    {
        $organization = $scope->organization;
        $page = $this->pages->for($organization);
        $type = $organization->type;

        return Inertia::render('Org/Page/Edit', [
            'page' => [
                ...$page->only(['tagline', 'tagline_bn', 'about', 'about_bn', 'established', 'beds', 'accreditation', 'services', 'tests', 'locations', 'faqs', 'meta_title', 'meta_description', 'is_published', 'unpublished_reason']),
                'about' => RichText::html($page->about),
                'about_bn' => RichText::html($page->about_bn),
                'social' => (object) $page->social,
                'sections' => $page->sections ?: PageSection::defaultsFor($type),
                'cover' => WebpImage::url($page->cover_path),
                'logo' => WebpImage::url($organization->logo_path),
                'gallery' => array_map(fn (string $path): ?string => WebpImage::url($path), $page->gallery),
            ],
            'sections' => array_values(array_map(fn (PageSection $section): array => ['key' => $section->value], array_filter(PageSection::cases(), fn (PageSection $section): bool => $section->allowedFor($type)))),
            'gaps' => $page->publishGaps(),
            'previewUrl' => locale_route('organizations.show', ['organization' => $organization->slug]).'?preview=1',
            'publicUrl' => $this->public->url($organization),
            'isPharma' => $type->value === 'pharma',
            'maxGallery' => OrganizationPage::MAX_GALLERY,
        ]);
    }

    public function update(Request $request, OrgScope $scope): RedirectResponse
    {
        $data = $request->validate([
            'tagline' => ['nullable', 'string', 'max:160'],
            'tagline_bn' => ['nullable', 'string', 'max:160'],
            'about' => ['nullable', 'string', 'max:20000', RichText::max(5000)],
            'about_bn' => ['nullable', 'string', 'max:20000', RichText::max(5000)],
            'established' => ['nullable', 'integer', 'min:1800', 'max:'.now()->year],
            'beds' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'accreditation' => ['nullable', 'string', 'max:160'],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:170'],
            'services' => ['array', 'max:60'],
            'services.*.name' => ['nullable', 'string', 'max:120'],
            'services.*.name_bn' => ['nullable', 'string', 'max:120'],
            'services.*.description' => ['nullable', 'string', 'max:400'],
            'services.*.price' => ['nullable', 'string', 'max:30'],
            'tests' => ['array', 'max:300'],
            'tests.*.name' => ['nullable', 'string', 'max:120'],
            'tests.*.sample' => ['nullable', 'string', 'max:60'],
            'tests.*.report_time' => ['nullable', 'string', 'max:60'],
            'tests.*.price' => ['nullable', 'string', 'max:30'],
            'locations' => ['array', 'max:30'],
            'locations.*.name' => ['nullable', 'string', 'max:120'],
            'locations.*.address' => ['nullable', 'string', 'max:255'],
            'locations.*.area' => ['nullable', 'string', 'max:80'],
            'locations.*.phone' => ['nullable', 'string', 'max:30'],
            'locations.*.emergency_phone' => ['nullable', 'string', 'max:30'],
            'locations.*.hours' => ['nullable', 'string', 'max:120'],
            'locations.*.map_url' => ['nullable', 'url:https', 'max:500'],
            'faqs' => ['array', 'max:30'],
            'faqs.*.question' => ['nullable', 'string', 'max:255'],
            'faqs.*.answer' => ['nullable', 'string', 'max:2000'],
            'faqs.*.question_bn' => ['nullable', 'string', 'max:255'],
            'faqs.*.answer_bn' => ['nullable', 'string', 'max:2000'],
            'social' => ['array'],
            'social.*' => ['nullable', 'url:https,http', 'max:255'],
            'sections' => ['array'],
            'sections.*' => [Rule::enum(PageSection::class)],
        ]);

        $this->pages->save($scope, $data);

        return back()->with('success', 'Page saved.');
    }

    public function publish(Request $request, OrgScope $scope): RedirectResponse
    {
        $publish = $request->validate(['publish' => ['required', 'boolean']])['publish'];
        $this->pages->publish($scope, (bool) $publish);

        return back()->with('success', $publish ? 'Your page is live.' : 'Your page is hidden from the public.');
    }

    public function image(Request $request, OrgScope $scope, string $kind): RedirectResponse
    {
        $request->validate(['image' => self::IMAGE]);
        $file = $request->file('image');

        match ($kind) {
            'cover' => $this->pages->cover($scope, $file),
            'logo' => $this->pages->logo($scope, $file),
            'gallery' => $this->pages->addPhoto($scope, $file),
            default => abort(404),
        };

        return back()->with('success', 'Photo saved.');
    }

    public function removePhoto(int $index, OrgScope $scope): RedirectResponse
    {
        $this->pages->removePhoto($scope, $index);

        return back()->with('success', 'Photo removed.');
    }
}
