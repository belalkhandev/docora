<?php

declare(strict_types=1);

namespace App\Support\Http\Middleware;

use App\Modules\Auth\Data\AuthUserData;
use App\Modules\Dashboard\Services\PanelService;
use Illuminate\Http\Request;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function __construct(private readonly PanelService $panel) {}

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => ['user' => $user ? AuthUserData::fromModel($user) : null],
            'flash' => ['success' => fn () => $request->session()->get('success')],
            'panel' => fn () => $this->panel->for($user),
            'locale' => app()->getLocale(),
            'routes' => [
                'logout' => locale_route('logout'),
                'home' => locale_route('home'),
            ],
        ];
    }
}
