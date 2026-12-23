<?php

namespace App\Modules\Notifications\Http\Controllers;

use App\Modules\Notifications\Services\NotificationFeed;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class NotificationController extends ApiController
{
    public function __construct(private readonly NotificationFeed $feed) {}

    public function index(Request $request): JsonResponse
    {
        return $this->ok($this->feed->latest($request->user()));
    }

    public function read(string $id, Request $request): Response
    {
        $this->feed->read($request->user(), $id);

        return $this->noContent();
    }

    public function readAll(Request $request): Response
    {
        $this->feed->readAll($request->user());

        return $this->noContent();
    }
}
