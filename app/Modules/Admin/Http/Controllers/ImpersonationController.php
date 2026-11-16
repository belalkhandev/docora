<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\ImpersonationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class ImpersonationController extends Controller
{
    public function __construct(private readonly ImpersonationService $impersonation) {}

    public function start(int $id, Request $request): RedirectResponse
    {
        $target = User::query()->findOrFail($id);

        $user = $this->impersonation->start($request->user(), $target);

        return redirect($user->role->homePath());
    }

    public function stop(): RedirectResponse
    {
        $this->impersonation->stop();

        return redirect('/admin/users');
    }
}
