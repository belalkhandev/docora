<?php

namespace App\Modules\Portal\Http\Controllers;

use App\Modules\Portal\Http\Middleware\EnsurePatientSession;
use App\Modules\Portal\Services\PortalBills;
use App\Modules\Portal\Services\PortalRecords;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

final class PortalController
{
    public function __construct(private readonly PortalRecords $records) {}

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

    public function cancel(Request $request, int $id): RedirectResponse
    {
        $this->records->cancel($this->phone($request), $id);

        return back();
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
            'reports' => $this->records->reports($phone),
        ]);
    }

    public function report(Request $request, int $id): HttpResponse
    {
        return $this->records->reportFile($this->phone($request), $id);
    }

    public function bills(Request $request, PortalBills $bills): Response
    {
        $phone = $this->phone($request);

        return Inertia::render('Portal/Bills', [
            'phone' => $phone,
            'account' => $this->account($this->records->family($phone), $phone),
            'bills' => $bills->list($phone),
        ]);
    }

    public function bill(Request $request, int $id, PortalBills $bills): Response
    {
        $phone = $this->phone($request);

        return Inertia::render('Portal/Bill', [
            'phone' => $phone,
            'account' => $this->account($this->records->family($phone), $phone),
            ...$bills->receipt($phone, $id),
            'reports' => $this->records->reports($phone, $id),
        ]);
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
