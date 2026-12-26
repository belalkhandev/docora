<?php

namespace App\Modules\Portal\Http\Controllers;

use App\Modules\Organizations\Models\LabOrder;
use App\Modules\Organizations\Services\LabOrderService;
use App\Modules\Portal\Http\Middleware\EnsurePatientSession;
use App\Modules\Portal\Services\PortalRecords;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class PortalController
{
    public function __construct(private readonly PortalRecords $records, private readonly LabOrderService $labOrders) {}

    public function home(Request $request): Response
    {
        $phone = $this->phone($request);
        $family = $this->records->family($phone);

        return Inertia::render('Portal/Home', [
            'phone' => $phone,
            'account' => $this->account($family, $phone),
            'people' => $this->records->people($family),
            ...$this->records->home($family, $phone, $request->integer('person') ?: null),
        ]);
    }

    public function prescriptions(Request $request): Response
    {
        $phone = $this->phone($request);
        $family = $this->records->family($phone);

        return Inertia::render('Portal/Prescriptions', [
            'phone' => $phone,
            'account' => $this->account($family, $phone),
            'people' => $this->records->people($family),
            'prescriptions' => $this->records->prescriptions($family),
        ]);
    }

    public function appointments(Request $request): Response
    {
        $phone = $this->phone($request);
        $family = $this->records->family($phone);

        return Inertia::render('Portal/Appointments', [
            'phone' => $phone,
            'account' => $this->account($family, $phone),
            'people' => $this->records->people($family),
            ...$this->records->appointments($phone),
        ]);
    }

    public function prescription(Request $request, int $id): Response
    {
        $phone = $this->phone($request);
        $family = $this->records->family($phone);

        return Inertia::render('Portal/Prescription', [
            'phone' => $phone,
            'account' => $this->account($family, $phone),
            'sheet' => $this->records->sheet($family, $id),
        ]);
    }

    public function reports(Request $request): Response
    {
        $phone = $this->phone($request);
        $family = $this->records->family($phone);

        return Inertia::render('Portal/Reports', [
            'phone' => $phone,
            'account' => $this->account($family, $phone),
            'reports' => $this->labOrders->forPhone($phone)->with(['bill', 'organization:id,name'])->latest('ready_at')->latest('id')->limit(200)->get()
                ->map(fn (LabOrder $order): array => [
                    'id' => $order->id,
                    'name' => $order->name,
                    'patient' => $order->bill->patient_name,
                    'place' => $order->organization->name,
                    'date' => $order->ready_at->toDateString(),
                ])->all(),
        ]);
    }

    public function report(Request $request, int $id): StreamedResponse
    {
        return $this->labOrders->file($this->labOrders->forPhone($this->phone($request))->with('bill')->findOrFail($id));
    }

    private function account(Collection $family, string $phone): array
    {
        return ['name' => $this->records->holderName($family, $phone), 'phone' => $phone];
    }

    private function phone(Request $request): string
    {
        return (string) $request->session()->get(EnsurePatientSession::KEY);
    }
}
