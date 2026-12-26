<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Appointments\Services\QueueService;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Organizations\Services\ManagedChambers;
use App\Modules\Organizations\Services\WaitingRoomScreen;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class QueueController extends Controller
{
    public function __construct(private readonly QueueService $queue, private readonly ManagedChambers $chambers, private readonly WaitingRoomScreen $screen) {}

    public function index(Request $request, OrgScope $scope): Response
    {
        $chambers = $this->chambers->forOrganization($scope);
        $chamber = $chambers->firstWhere('id', (int) $request->query('chamber')) ?? $chambers->first();
        $date = now()->toDateString();

        return Inertia::render('Org/Appointments/Queue', [
            'chambers' => $chambers->map(fn (Chamber $item): array => [
                'id' => $item->id,
                'name' => "{$item->doctor->fullName()} · {$item->name}",
                'display_url' => route('queue.display', ['token' => $this->queue->token($item)]),
            ])->values()->all(),
            'screenUrl' => $this->screen->url($scope->organization),
            'chamberId' => $chamber?->id,
            'state' => $chamber === null ? QueueService::blank() : $this->queue->state($chamber, $date),
            'today' => $chamber === null ? [] : $this->queue->roster($chamber, $date),
            'date' => $date,
        ]);
    }

    public function next(int $chamber, Request $request, OrgScope $scope): RedirectResponse
    {
        $data = $request->validate(['series' => ['nullable', 'in:regular,report']]);

        $this->queue->callNext($this->chambers->scopeForChamber($scope, $chamber), $chamber, $data['series'] ?? null);

        return back();
    }

    public function call(int $chamber, int $appointment, OrgScope $scope): RedirectResponse
    {
        $this->queue->call($this->chambers->scopeForChamber($scope, $chamber), $chamber, $appointment);

        return back();
    }

    public function recall(int $chamber, OrgScope $scope): RedirectResponse
    {
        $this->queue->recall($this->chambers->scopeForChamber($scope, $chamber), $chamber);

        return back();
    }

    public function screen(OrgScope $scope): RedirectResponse
    {
        $this->screen->rotate($scope->organization);

        return back()->with('success', __('appointments::messages.queue_token_rotated'));
    }

    public function token(int $chamber, OrgScope $scope): RedirectResponse
    {
        $this->queue->rotateToken($this->chambers->scopeForChamber($scope, $chamber), $chamber);

        return back()->with('success', __('appointments::messages.queue_token_rotated'));
    }
}
