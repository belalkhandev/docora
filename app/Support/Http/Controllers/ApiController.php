<?php

declare(strict_types=1);

namespace App\Support\Http\Controllers;

use App\Support\Http\Paginate;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

abstract class ApiController extends Controller
{
    protected function ok(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $data], $status);
    }

    protected function created(mixed $data): JsonResponse
    {
        return $this->ok($data, 201);
    }

    protected function noContent(): Response
    {
        return response()->noContent();
    }

    protected function paginated(LengthAwarePaginator $paginator): JsonResponse
    {
        return response()->json(Paginate::props($paginator));
    }
}
