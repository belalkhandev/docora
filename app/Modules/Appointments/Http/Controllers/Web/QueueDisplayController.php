<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Http\Controllers\Web;

use App\Modules\Appointments\Services\QueueService;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class QueueDisplayController extends Controller
{
    public function __construct(private readonly QueueService $queue) {}

    public function display(string $token, SeoBuilder $seo): View
    {
        $chamber = $this->chamber($token);

        $seo->title($chamber->name)->noindex();

        return view('appointments::queue.display', [
            'chamber' => $chamber->name,
            'doctor' => $chamber->doctor->localizedName(),
            'state' => $this->queue->state($chamber),
            'token' => $token,
        ]);
    }

    public function state(string $token): JsonResponse
    {
        return response()->json($this->queue->state($this->chamber($token)));
    }

    public function patient(string $reference, SeoBuilder $seo): View
    {
        $appointment = $this->queue->lookup($reference) ?? abort(404);

        $seo->title($appointment->chamber->name)->noindex();

        return view('appointments::queue.patient', [
            'patient' => $this->queue->patient($appointment),
            'chamber' => $appointment->chamber->name,
            'doctor' => $appointment->chamber->doctor->localizedName(),
            'reference' => $reference,
        ]);
    }

    public function patientState(string $reference): JsonResponse
    {
        return response()->json($this->queue->patient($this->queue->lookup($reference) ?? abort(404)));
    }

    private function chamber(string $token): Chamber
    {
        $chamber = $this->queue->findByToken($token) ?? abort(404);

        return $chamber->loadMissing('doctor');
    }
}
