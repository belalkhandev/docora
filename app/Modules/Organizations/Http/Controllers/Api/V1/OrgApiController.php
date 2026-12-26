<?php

namespace App\Modules\Organizations\Http\Controllers\Api\V1;

use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

/** The clinic part of the app. A person who works for several organizations names one in the X-Docora-Organization header. */
abstract class OrgApiController extends ApiController
{
    /**
     * The data of a website screen, with the key style of the API.
     *
     * @param  array<string, mixed>  $data
     */
    protected function screen(array $data): JsonResponse
    {
        return $this->ok(collect($data)->mapWithKeys(fn (mixed $value, string $key): array => [Str::snake($key) => $value])->all());
    }
}
