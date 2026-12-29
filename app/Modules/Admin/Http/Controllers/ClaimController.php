<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Claims\Models\DoctorRequest;
use App\Modules\Claims\Services\ClaimSettings;
use App\Modules\Claims\Services\DoctorRequestService;
use App\Support\Http\Paginate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ClaimController extends Controller
{
    public function __construct(private readonly DoctorRequestService $requests) {}

    public function index(Request $request, ClaimSettings $settings): Response
    {
        $filters = array_map(
            fn (mixed $value): ?string => is_string($value) && $value !== '' ? $value : null,
            ['status' => $request->query('status'), 'kind' => $request->query('kind')],
        );

        $page = $this->requests->paginate($filters['status'], $filters['kind'], max(1, (int) $request->query('page', 1)));
        $page->through($this->row(...));

        return Inertia::render('Admin/Claims/Index', [
            'requests' => Paginate::props($page),
            'filters' => $filters,
            'enabled' => $settings->enabled(),
        ]);
    }

    public function settings(Request $request, ClaimSettings $settings): RedirectResponse
    {
        $enabled = (bool) $request->validate(['enabled' => ['required', 'boolean']])['enabled'];
        $settings->update($enabled);

        return back()->with('status', $enabled ? 'Doctors can now claim their profile.' : 'Claiming is switched off.');
    }

    public function certificate(int $id): StreamedResponse
    {
        $path = DoctorRequest::query()->whereKey($id)->value('certificate_path');

        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    public function review(int $id, Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['approve', 'reject'])],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $done = $this->requests->review($id, (int) $request->user()->id, $data['action'] === 'approve', $data['note'] ?? null);

        return back()->with('status', $done ? 'Request reviewed.' : 'This request was already reviewed.');
    }

    /** @return array<string, mixed> */
    private function row(DoctorRequest $request): array
    {
        return [
            'id' => $request->id,
            'kind' => $request->kind->value,
            'status' => $request->status->value,
            'created_at' => $request->created_at->toIso8601String(),
            'doctor_id' => $request->doctor_id,
            'doctor_name' => $request->doctor_name,
            'doctor_registration_number' => $request->doctor?->registration_number,
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
            'registration_number' => $request->registration_number,
            'has_certificate' => $request->certificate_path !== null,
            'message' => $request->message,
            'note' => $request->note,
            'reviewed_at' => $request->reviewed_at?->toIso8601String(),
        ];
    }
}
