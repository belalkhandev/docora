<?php

namespace App\Modules\Portal\Http\Controllers\Api\V1;

use App\Modules\Appointments\Data\AppointmentInputData;
use App\Modules\Appointments\Services\AppointmentService;
use App\Modules\Appointments\Services\BookingGuard;
use App\Modules\Organizations\Services\LabOrderService;
use App\Modules\Portal\Models\PatientSession;
use App\Modules\Portal\Services\PortalBills;
use App\Modules\Portal\Services\PortalRecords;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Everything here is found by the mobile number of the sign-in, never by an id alone. */
final class PatientController extends ApiController
{
    public function __construct(private readonly PortalRecords $records) {}

    public function home(Request $request, PatientSession $session): JsonResponse
    {
        $person = $request->validate(['person' => ['nullable', 'integer']])['person'] ?? null;

        return $this->ok($this->records->home($this->records->family($session->phone), $session->phone, $person === null ? null : (int) $person));
    }

    public function appointments(PatientSession $session): JsonResponse
    {
        return $this->ok($this->records->appointments($session->phone));
    }

    public function book(Request $request, PatientSession $session, BookingGuard $guard, AppointmentService $appointments): JsonResponse
    {
        $data = AppointmentInputData::validateAndCreate([...$request->all(), 'patient_phone' => $session->phone]);

        return $this->created($guard->protectVerified($session->phone, fn () => $appointments->book($data, null, 'app')));
    }

    public function serial(int $id, PatientSession $session): JsonResponse
    {
        return $this->ok($this->records->serial($session->phone, $id));
    }

    public function cancel(int $id, PatientSession $session): JsonResponse
    {
        $this->records->cancel($session->phone, $id);

        return $this->ok($this->records->serial($session->phone, $id));
    }

    public function prescriptions(PatientSession $session): JsonResponse
    {
        return $this->ok($this->records->prescriptions($this->records->family($session->phone)));
    }

    public function prescription(int $id, PatientSession $session): JsonResponse
    {
        return $this->ok($this->records->sheet($this->records->family($session->phone), $id));
    }

    public function reports(PatientSession $session): JsonResponse
    {
        return $this->ok($this->records->reports($session->phone));
    }

    public function report(int $id, PatientSession $session, LabOrderService $labOrders): StreamedResponse
    {
        return $labOrders->file($labOrders->forPhone($session->phone)->with('bill')->findOrFail($id));
    }

    public function bills(PatientSession $session, PortalBills $bills): JsonResponse
    {
        return $this->ok($bills->list($session->phone));
    }

    public function bill(int $id, PatientSession $session, PortalBills $bills): JsonResponse
    {
        return $this->ok($bills->receipt($session->phone, $id));
    }
}
