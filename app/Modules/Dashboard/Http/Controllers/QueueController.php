<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers;

use App\Modules\Appointments\Services\QueueService;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Support\DoctorScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class QueueController extends Controller
{
    public function __construct(private readonly QueueService $queue) {}

    public function index(Request $request, DoctorScope $scope): Response
    {
        $chambers = collect($this->queue->chambers($scope));
        $chamber = $chambers->firstWhere('id', (int) $request->query('chamber')) ?? $chambers->first();
        $date = now()->toDateString();

        return Inertia::render('Dashboard/Appointments/Queue', [
            'chambers' => $chambers->map(fn (Chamber $item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'display_url' => route('queue.display', ['token' => $this->queue->token($item)]),
            ])->values()->all(),
            'chamberId' => $chamber?->id,
            'state' => $chamber === null ? QueueService::blank() : $this->queue->state($chamber, $date),
            'today' => $chamber === null ? [] : $this->queue->roster($chamber, $date),
            'date' => $date,
        ]);
    }

    public function next(int $chamber, Request $request, DoctorScope $scope): RedirectResponse
    {
        $data = $request->validate(['series' => ['nullable', 'in:regular,report']]);

        $this->queue->callNext($scope, $chamber, $data['series'] ?? null);

        return back();
    }

    public function call(int $chamber, int $appointment, DoctorScope $scope): RedirectResponse
    {
        $this->queue->call($scope, $chamber, $appointment);

        return back();
    }

    public function recall(int $chamber, DoctorScope $scope): RedirectResponse
    {
        $this->queue->recall($scope, $chamber);

        return back();
    }

    public function token(int $chamber, DoctorScope $scope): RedirectResponse
    {
        $this->queue->rotateToken($scope, $chamber);

        return back()->with('success', __('appointments::messages.queue_token_rotated'));
    }
}
