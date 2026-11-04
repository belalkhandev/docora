<?php

declare(strict_types=1);

namespace App\Modules\Seo\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

final class ApiDocsController extends Controller
{
    public function spec(): Response
    {
        return response(file_get_contents(base_path('docs/openapi.yaml')), 200, ['Content-Type' => 'application/yaml; charset=UTF-8']);
    }
}
