<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Auth\Services\UserAdminService;
use App\Modules\Seo\Services\SeoBuilder;
use App\Modules\Sms\Services\SmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class UserController extends Controller
{
    public function __construct(private readonly UserAdminService $users) {}

    public function index(Request $request, SeoBuilder $seo): View
    {
        $seo->title('Users')->noindex();

        return view('admin::users', [
            'users' => $this->users->paginate($request->query('search'), $request->query('role'), max(1, (int) $request->query('page', 1)))->withQueryString(),
        ]);
    }

    public function active(int $id, Request $request): RedirectResponse
    {
        $this->users->setActive($request->user(), $id, $request->boolean('active'));

        return back()->with('status', 'User updated.');
    }

    public function sms(Request $request, SmsService $sms, SeoBuilder $seo): View
    {
        $seo->title('SMS log')->noindex();

        return view('admin::sms', ['logs' => $sms->recent(max(1, (int) $request->query('page', 1)))]);
    }
}
