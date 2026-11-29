<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Http\Controllers\Web;

use App\Modules\Appointments\Services\AppointmentService;
use App\Modules\Appointments\Services\BookingGuard;
use App\Modules\Doctors\Services\DoctorDirectoryService;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class BookingController extends Controller
{
    public function show(string $doctor, Request $request, DoctorDirectoryService $directory, AppointmentService $appointments, SeoBuilder $seo, BookingGuard $guard): View|RedirectResponse
    {
        $profile = $directory->profile($doctor);

        if (! $profile->accepts_appointments) {
            return redirect($profile->url);
        }

        $seo->title('Book '.$profile->name)->noindex();

        $chambers = collect($profile->chambers)
            ->map(fn ($chamber): array => [
                'id' => $chamber->id,
                'name' => $chamber->name,
                'fee' => $chamber->fee,
                'address' => "{$chamber->address}, {$chamber->area?->name}, {$chamber->area?->city}",
                'area' => $chamber->area?->name,
                'dates' => array_map(fn ($date) => $date->toArray(), $appointments->availability($chamber->id)),
            ])
            ->filter(fn (array $chamber): bool => $chamber['dates'] !== [])
            ->values();

        $requested = (int) $request->query('chamber');

        return view('appointments::book', [
            'doctor' => $profile,
            'chambers' => $chambers->all(),
            'initial' => $chambers->firstWhere('id', $requested)['id'] ?? $chambers->first()['id'] ?? null,
            'otpRequired' => $guard->otpRequired(),
        ]);
    }
}
