<?php

declare(strict_types=1);

namespace App\Modules\Assistants\Http\Controllers\Api\V1;

use App\Modules\Assistants\Data\AssistantInputData;
use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Assistants\Services\AssistantService;
use App\Modules\Doctors\Support\DoctorScope;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

final class DoctorAssistantController extends ApiController
{
    public function __construct(private readonly AssistantService $assistants) {}

    public function index(DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->assistants->list($scope));
    }

    public function permissions(): JsonResponse
    {
        return $this->ok(AssistantPermission::values());
    }

    public function store(AssistantInputData $data, DoctorScope $scope): JsonResponse
    {
        return $this->created($this->assistants->create($scope, $data));
    }

    public function update(int $id, AssistantInputData $data, DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->assistants->update($scope, $id, $data));
    }

    public function destroy(int $id, DoctorScope $scope): Response
    {
        $this->assistants->delete($scope, $id);

        return $this->noContent();
    }
}
