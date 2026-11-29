<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Http\Controllers\Api\V1;

use App\Modules\Doctors\Models\Doctor;
use App\Modules\Reviews\Data\ReviewInputData;
use App\Modules\Reviews\Services\ReviewService;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ReviewController extends ApiController
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function index(string $doctor, Request $request): JsonResponse
    {
        return $this->paginated($this->reviews->forDoctorSlug($doctor, max(1, (int) $request->query('page', 1))));
    }

    public function summary(string $doctor): JsonResponse
    {
        $id = Doctor::query()->published()->where('slug', $doctor)->value('id');

        abort_if($id === null, 404);

        return $this->ok($this->reviews->summary($id));
    }

    public function code(string $doctor, Request $request): JsonResponse
    {
        $validated = $request->validate(['phone' => ['required', 'string', 'max:20']]);

        return $this->ok(['resend_in' => $this->reviews->sendCode($doctor, $validated['phone'])]);
    }

    public function store(string $doctor, ReviewInputData $data, Request $request): JsonResponse
    {
        return $this->created($this->reviews->submit($doctor, $data, $request->user('sanctum')));
    }
}
