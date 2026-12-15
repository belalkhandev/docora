<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers\Web;

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Organizations\Enums\OrganizationType;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\Schemas\OrganizationSchema;
use App\Modules\Organizations\Services\OrgPublicPages;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class OrganizationPageController extends Controller
{
    public function __construct(private readonly OrgPublicPages $pages, private readonly SeoBuilder $seo) {}

    public function index(Request $request): View
    {
        $type = is_string($value = $request->query('type')) ? $value : null;
        $search = is_string($value = $request->query('q')) ? trim($value) : null;

        $this->seo
            ->title(__('organizations::messages.public.directory_title'))
            ->description(__('organizations::messages.public.directory_lead'))
            ->breadcrumbs([
                ['name' => __('site::messages.home'), 'url' => locale_route('home')],
                ['name' => __('organizations::messages.public.directory_title'), 'url' => locale_route('organizations.index')],
            ]);

        if ($type !== null || $search) {
            $this->seo->canonical(locale_route('organizations.index'));
        }

        return view('organizations::index', [
            'organizations' => $this->pages->directory($type, $search ?: null, max(1, (int) $request->query('page', 1))),
            'types' => collect(OrganizationType::cases())->mapWithKeys(fn (OrganizationType $item): array => [$item->value => $item->localizedLabel()])->all(),
            'type' => $type,
            'search' => $search,
        ]);
    }

    public function show(Request $request, string $organization): View|RedirectResponse
    {
        $model = $this->pages->findBySlug($organization) ?? abort(404);
        $preview = $this->canPreview($request, $model) && $request->boolean('preview');

        if (! $preview && ! $this->pages->isLive($model)) {
            abort(404);
        }

        if (! $preview && $model->hospital_id !== null) {
            return redirect()->to($this->pages->url($model), 301);
        }

        $view = $this->pages->view($model, fresh: $preview);
        $this->describe($view, $preview);

        return view('organizations::show', ['view' => $view, 'preview' => $preview]);
    }

    public function doctors(Request $request, string $organization): View
    {
        $model = $this->pages->findBySlug($organization) ?? abort(404);
        abort_unless($this->pages->isLive($model), 404);

        $specialty = is_string($value = $request->query('specialty')) ? $value : null;
        $doctors = $this->pages->doctors($model, $specialty, max(1, (int) $request->query('page', 1)));
        $name = $model->localizedName();
        $url = $this->pages->url($model);

        $this->seo
            ->title(__('organizations::messages.public.doctors_at', ['name' => $name]))
            ->description(__('organizations::messages.public.doctors_lead', ['name' => $name]))
            ->breadcrumbs([
                ['name' => __('site::messages.home'), 'url' => locale_route('home')],
                ['name' => __('organizations::messages.public.directory_title'), 'url' => locale_route('organizations.index')],
                ['name' => $name, 'url' => $url],
                ['name' => __('organizations::messages.public.doctors'), 'url' => locale_route('organizations.doctors', ['organization' => $model->slug])],
            ]);

        if ($specialty !== null) {
            $this->seo->canonical(locale_route('organizations.doctors', ['organization' => $model->slug]));
        }

        return view('organizations::doctors', ['name' => $name, 'url' => $url, 'doctors' => $doctors]);
    }

    /** @param array<string, mixed> $view */
    private function describe(array $view, bool $preview): void
    {
        $page = $view['page'];
        $name = $view['organization']['name'];

        $this->seo
            ->title($page['meta_title'] ?: $name)
            ->description($page['meta_description'] ?: ($page['tagline'] ?: (string) $page['about']))
            ->image($page['cover'] ?? $view['organization']['logo'])
            ->canonical($view['url'])
            ->schema(OrganizationSchema::make($view))
            ->breadcrumbs([
                ['name' => __('site::messages.home'), 'url' => locale_route('home')],
                ['name' => __('organizations::messages.public.directory_title'), 'url' => locale_route('organizations.index')],
                ['name' => $name, 'url' => $view['url']],
            ]);

        if (in_array('faqs', $view['sections'], true) && ($faq = OrganizationSchema::faq($page['faqs'])) !== null) {
            $this->seo->schema($faq);
        }

        if ($preview) {
            $this->seo->noindex();
        }
    }

    /** Staff of this organization and platform admins may see the draft. */
    private function canPreview(Request $request, Organization $organization): bool
    {
        $user = $request->user();

        return $user !== null && ($user->hasRole(UserRole::Admin)
            || ($user->hasRole(UserRole::Organization) && OrganizationMember::query()->where('organization_id', $organization->id)->where('user_id', $user->id)->exists()));
    }
}
