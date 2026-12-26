<?php

namespace App\Modules\Organizations\Http\Controllers\Api\V1;

use App\Modules\Organizations\Services\OrgReportService;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Http\JsonResponse;

final class ReportController extends OrgApiController
{
    public function __invoke(OrgScope $scope, OrgReportService $reports): JsonResponse
    {
        return $this->ok($reports->build($scope));
    }
}
