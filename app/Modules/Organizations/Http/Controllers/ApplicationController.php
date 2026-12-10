<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Auth\Services\AuthService;
use App\Modules\Organizations\Actions\ApplyForOrganization;
use App\Modules\Organizations\Data\OrganizationApplicationData;
use App\Modules\Organizations\Enums\OrganizationType;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class ApplicationController extends Controller
{
    public function create(Request $request, SeoBuilder $seo): View
    {
        $seo->title(__('organizations::messages.apply.title'));

        return view('organizations::apply', [
            'types' => collect(OrganizationType::cases())->mapWithKeys(fn (OrganizationType $type): array => [$type->value => $type->localizedLabel()])->all(),
            'selected' => OrganizationType::tryFrom((string) $request->query('type'))?->value ?? OrganizationType::Hospital->value,
        ]);
    }

    public function store(OrganizationApplicationData $data, ApplyForOrganization $apply, AuthService $auth): RedirectResponse
    {
        $auth->signIn($apply->handle($data));

        return redirect()->to(locale_route('verification.show'))->with('status', __('organizations::messages.application_received'));
    }
}
