<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Models\LabOrder;
use App\Modules\Organizations\Services\LabOrderService;
use App\Support\Http\Paginate;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/** Reports of the tests a clinic did for this doctor's patients. */
final class DoctorLabReportController extends Controller
{
    public function __construct(private readonly LabOrderService $orders) {}

    public function index(Request $request): Response
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:120']])['search'] ?? null;
        $page = $this->orders->doctorPage($this->doctorId($request), $search);

        return Inertia::render('Dashboard/LabReports', [
            'reports' => array_map(fn (LabOrder $order): array => [
                'id' => $order->id,
                'name' => $order->name,
                'patient_name' => $order->bill->patient_name,
                'patient_phone' => $order->bill->patient_phone,
                'organization' => $order->organization->name,
                'ready_at' => $order->ready_at->toIso8601String(),
                'seen' => $order->doctor_seen_at !== null,
            ], $page->items()),
            'pagination' => Paginate::meta($page),
            'filters' => ['search' => $search],
        ]);
    }

    public function show(int $id, Request $request): HttpResponse
    {
        $order = $this->orders->forDoctor($this->doctorId($request))->with('bill')->findOrFail($id);
        $response = $this->orders->file($order);

        if ($order->doctor_seen_at === null) {
            $order->update(['doctor_seen_at' => now()]);
        }

        return $response;
    }

    private function doctorId(Request $request): int
    {
        return Doctor::query()->where('user_id', $request->user()->id)->firstOrFail(['id'])->id;
    }
}
