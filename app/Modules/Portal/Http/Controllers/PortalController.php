<?php

declare(strict_types=1);

namespace App\Modules\Portal\Http\Controllers;

use App\Modules\Portal\Http\Middleware\EnsurePatientSession;
use App\Modules\Portal\Services\PortalRecords;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PortalController
{
    public function __construct(private readonly PortalRecords $records) {}

    public function home(Request $request): Response
    {
        $phone = (string) $request->session()->get(EnsurePatientSession::KEY);
        $family = $this->records->family($phone);

        return Inertia::render('Portal/Home', [
            'phone' => $phone,
            'people' => $this->records->people($family),
            'appointments' => $this->records->appointments($phone),
            'prescriptions' => $this->records->prescriptions($family),
        ]);
    }

    public function prescription(Request $request, int $id): Response
    {
        $family = $this->records->family((string) $request->session()->get(EnsurePatientSession::KEY));

        return Inertia::render('Portal/Prescription', [
            'prescription' => $this->records->prescription($family, $id),
        ]);
    }
}
