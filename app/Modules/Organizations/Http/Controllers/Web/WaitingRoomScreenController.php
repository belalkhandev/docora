<?php

namespace App\Modules\Organizations\Http\Controllers\Web;

use App\Modules\Organizations\Services\WaitingRoomScreen;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class WaitingRoomScreenController extends Controller
{
    public function __construct(private readonly WaitingRoomScreen $screen) {}

    public function show(string $token, SeoBuilder $seo): View
    {
        $organization = $this->screen->find($token) ?? abort(404);

        $seo->title($organization->localizedName())->noindex();

        return view('organizations::screen', [
            'name' => $organization->localizedName(),
            'rows' => $this->screen->rows($organization),
            'token' => $token,
        ]);
    }

    public function state(string $token): JsonResponse
    {
        return response()->json($this->screen->rows($this->screen->find($token) ?? abort(404)));
    }
}
