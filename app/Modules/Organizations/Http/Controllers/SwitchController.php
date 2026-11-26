<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\Support\OrgScopeResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class SwitchController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate(['organization_id' => ['required', 'integer']]);

        abort_unless(OrganizationMember::query()->where('user_id', $request->user()->id)->where('organization_id', $data['organization_id'])->exists(), 403);

        $request->session()->put(OrgScopeResolver::SESSION_KEY, (int) $data['organization_id']);

        return redirect()->route('org.index');
    }
}
