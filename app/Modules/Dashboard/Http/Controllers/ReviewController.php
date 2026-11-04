<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers;

use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Reviews\Services\ReviewService;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class ReviewController extends Controller
{
    public function __invoke(DoctorScope $scope, ReviewService $reviews): Response
    {
        $result = $reviews->dashboard($scope, 1, null, 100);

        return Inertia::render('Dashboard/Reviews/Index', [
            'reviews' => $result['reviews']->items(),
            'summary' => $result['summary'],
            'doctor' => Doctor::query()->select(['id', 'slug', 'status'])->find($scope->doctorId),
        ]);
    }
}
