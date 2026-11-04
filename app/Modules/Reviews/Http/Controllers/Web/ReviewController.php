<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Http\Controllers\Web;

use App\Modules\Reviews\Data\ReviewInputData;
use App\Modules\Reviews\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class ReviewController extends Controller
{
    public function store(string $doctor, ReviewInputData $data, ReviewService $reviews, Request $request): RedirectResponse
    {
        $reviews->submit($doctor, $data, $request->user());

        return redirect(locale_route('doctors.show', ['doctor' => $doctor]).'#reviews')
            ->with('status', __('reviews::messages.thanks'));
    }
}
