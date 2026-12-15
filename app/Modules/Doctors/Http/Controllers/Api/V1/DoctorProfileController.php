<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Http\Controllers\Api\V1;

use App\Modules\Doctors\Data\DoctorProfileData;
use App\Modules\Doctors\Services\DoctorProfileService;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DoctorProfileController extends ApiController
{
    public function __construct(private readonly DoctorProfileService $profiles) {}

    public function show(Request $request): JsonResponse
    {
        return $this->ok($this->profiles->show($this->profiles->forUser($request->user())));
    }

    public function update(DoctorProfileData $data, Request $request): JsonResponse
    {
        return $this->ok($this->profiles->update($this->profiles->forUser($request->user()), $data));
    }

    public function photo(Request $request): JsonResponse
    {
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);

        return $this->ok(['photo_url' => $this->profiles->updatePhoto($this->profiles->forUser($request->user()), $request->file('photo'))]);
    }
}
