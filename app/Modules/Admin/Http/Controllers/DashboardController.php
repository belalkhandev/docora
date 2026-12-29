<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Models\User;
use App\Modules\Claims\Services\DoctorRequestService;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Services\DoctorAdminService;
use App\Modules\Reviews\Models\Review;
use Carbon\CarbonImmutable;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    public function __invoke(DoctorAdminService $doctors, DoctorRequestService $requests): Response
    {
        return Inertia::render('Admin/Overview', [
            'doctorStats' => $doctors->stats(),
            'pending' => array_map(fn (Doctor $doctor): array => [
                'id' => $doctor->id,
                'name' => $doctor->fullName(),
                'specialty' => $doctor->specialtyNames(),
                'email' => $doctor->email,
                'registration_number' => $doctor->registration_number,
            ], $doctors->paginate(null, 'pending', 1, 8)->items()),
            'totals' => [
                'users' => User::query()->count(),
                'appointments_today' => Appointment::query()->where('date', CarbonImmutable::now()->toDateString())->count(),
                'reviews' => Review::query()->count(),
                'claims' => $requests->waiting(),
            ],
        ]);
    }
}
