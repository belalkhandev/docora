<?php

namespace App\Support\Http\Middleware;

use App\Modules\Auth\Data\AuthUserData;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\ImpersonationService;
use App\Modules\Dashboard\Services\PanelService;
use App\Modules\Notifications\Services\NotificationFeed;
use Illuminate\Http\Request;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function __construct(private readonly PanelService $panel, private readonly NotificationFeed $notifications) {}

    public function rootView(Request $request): string
    {
        if ($request->routeIs('portal.*') && ! $request->routeIs('portal.login', 'portal.send', 'portal.verify', 'portal.verify.check')) {
            return 'portal';
        }

        return $this->rootView;
    }

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => ['user' => $user ? AuthUserData::fromModel($user) : null],
            'impersonating' => fn () => $this->impersonating($request, $user),
            'flash' => ['success' => fn () => $request->session()->get('success')],
            'panel' => fn () => $this->panel->for($user),
            'notifications' => fn () => $this->notifications->bell($user),
            'locale' => app()->getLocale(),
            'routes' => [
                'logout' => locale_route('logout'),
                'home' => locale_route('home'),
                'doctors' => locale_route('doctors.index'),
            ],
        ];
    }

    private function impersonating(Request $request, ?User $user): ?array
    {
        $adminId = $request->session()->get(ImpersonationService::SESSION_KEY);

        if ($adminId === null || $user === null) {
            return null;
        }

        return ['name' => $user->name, 'admin' => User::query()->whereKey($adminId)->value('name')];
    }
}
