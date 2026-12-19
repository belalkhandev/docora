<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Http\Controllers\Web;

use App\Modules\Prescriptions\Enums\RxStatus;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Support\MedicineLines;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

final class VerifyPrescriptionController extends Controller
{
    public function __invoke(string $uuid, SeoBuilder $seo): Response
    {
        $prescription = Prescription::query()
            ->where('uuid', $uuid)
            ->with(['doctor', 'chamber:id,name'])
            ->firstOrFail();

        $valid = $prescription->status === RxStatus::Finalized;
        $draft = $prescription->status === RxStatus::Draft;
        $seo->title(__('prescriptions::messages.verify.title'))->noindex();

        return response()
            ->view('prescriptions::verify', [
                'state' => match ($prescription->status) {
                    RxStatus::Finalized => 'valid',
                    RxStatus::Voided => 'cancelled',
                    RxStatus::Draft => 'draft',
                },
                'ref' => $prescription->getAttribute('ref'),
                'number' => $prescription->number,
                'date' => $prescription->date,
                'doctor' => $draft ? null : $prescription->doctor,
                'chamber' => $prescription->chamber?->name,
                'medicines' => $valid ? MedicineLines::from($prescription->content['medicines'] ?? []) : [],
            ])
            ->withHeaders([
                'Cache-Control' => 'no-store, private',
                'Referrer-Policy' => 'no-referrer',
                'X-Robots-Tag' => 'noindex, nofollow',
            ]);
    }
}
