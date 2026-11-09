<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers;

use App\Modules\Doctors\Data\DoctorSettingsData;
use App\Modules\Doctors\Services\DoctorSettingsService;
use App\Modules\Doctors\Support\DoctorScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class SettingsController extends Controller
{
    public function __construct(private readonly DoctorSettingsService $settings) {}

    public function edit(DoctorScope $scope): Response
    {
        return Inertia::render('Dashboard/Settings/Index', [
            'settings' => $this->settings->show($scope->doctorId),
        ]);
    }

    public function update(DoctorSettingsData $data, DoctorScope $scope): RedirectResponse
    {
        $settings = $this->settings->update($scope->doctorId, $data);

        return back()->with('success', __($settings['accepts_appointments'] ? 'dashboard::messages.appointments_on' : 'dashboard::messages.appointments_off'));
    }
}
