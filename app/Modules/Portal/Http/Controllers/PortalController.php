<?php

declare(strict_types=1);

namespace App\Modules\Portal\Http\Controllers;

use App\Modules\Portal\Http\Middleware\EnsurePatientSession;
use App\Modules\Portal\Services\PortalRecords;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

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

    private function account(Collection $family, string $phone): array
    {
        return ['name' => (string) $family->first()?->name, 'phone' => $phone];
    }

    private function phone(Request $request): string
    {
        return (string) $request->session()->get(EnsurePatientSession::KEY);
    }
}
