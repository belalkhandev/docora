<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Models\User;
use App\Modules\Doctors\Services\DoctorAdminService;
use App\Modules\Reviews\Models\Review;
use App\Modules\Seo\Services\SeoBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function __invoke(DoctorAdminService $doctors, SeoBuilder $seo): View
    {
        $seo->title('Admin')->noindex();

        return view('admin::dashboard', [
            'doctorStats' => $doctors->stats(),
            'pending' => $doctors->paginate(null, 'pending', 1, 8)->items(),
            'totals' => [
                'users' => User::query()->count(),
                'appointments_today' => Appointment::query()->where('date', CarbonImmutable::now()->toDateString())->count(),
                'reviews' => Review::query()->count(),
            ],
        ]);
    }
}
