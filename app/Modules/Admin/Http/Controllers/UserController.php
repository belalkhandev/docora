<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\UserAdminService;
use App\Modules\Sms\Models\SmsLog;
use App\Modules\Sms\Services\SmsService;
use App\Support\Http\Paginate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class UserController extends Controller
{
    public function __construct(private readonly UserAdminService $users) {}

    public function index(Request $request): Response
    {
        $search = $request->query('search');
        $role = $request->query('role');

        $page = $this->users->paginate($search, $role, max(1, (int) $request->query('page', 1)));
        $page->through($this->row(...));

        return Inertia::render('Admin/Users/Index', [
            'users' => Paginate::props($page),
            'selfId' => $request->user()->id,
            'filters' => ['search' => is_string($search) ? $search : null, 'role' => is_string($role) ? $role : null],
        ]);
    }

    public function active(int $id, Request $request): RedirectResponse
    {
        $this->users->setActive($request->user(), $id, $request->boolean('active'));

        return back()->with('status', 'User updated.');
    }

    public function sms(Request $request, SmsService $sms): Response
    {
        $page = $sms->recent(max(1, (int) $request->query('page', 1)));
        $page->through($this->logRow(...));

        return Inertia::render('Admin/Sms/Log', ['logs' => Paginate::props($page)]);
    }

    /** @return array<string, mixed> */
    private function row(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role->value,
            'is_active' => (bool) $user->is_active,
        ];
    }

    /** @return array<string, mixed> */
    private function logRow(SmsLog $log): array
    {
        return [
            'id' => $log->id,
            'created_at' => $log->created_at->toIso8601String(),
            'doctor' => $log->organization->name ?? $log->doctor?->fullName() ?? 'Platform',
            'recipient' => $log->recipient,
            'kind' => (string) $log->kind,
            'body' => $log->body,
            'segments' => (int) $log->segments,
            'cost' => (float) $log->cost,
            'refunded' => $log->refunded_at !== null,
            'status' => $log->status,
            'error' => $log->error,
        ];
    }
}
