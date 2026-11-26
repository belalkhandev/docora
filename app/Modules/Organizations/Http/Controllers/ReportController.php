<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Services\OrgReportService;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class ReportController extends Controller
{
    public function __invoke(OrgScope $scope, OrgReportService $reports): Response
    {
        return Inertia::render('Org/Reports/Index', ['report' => $reports->build($scope)]);
    }
}
