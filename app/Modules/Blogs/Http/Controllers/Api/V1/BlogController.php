<?php

declare(strict_types=1);

namespace App\Modules\Blogs\Http\Controllers\Api\V1;

use App\Modules\Blogs\Data\BlogInputData;
use App\Modules\Blogs\Data\BlogPostData;
use App\Modules\Blogs\Services\BlogService;
use App\Modules\Doctors\Support\DoctorScope;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class BlogController extends ApiController
{
    public function __construct(private readonly BlogService $blogs) {}

    public function index(string $doctor, Request $request): JsonResponse
    {
        return $this->paginated($this->blogs->publicList($doctor, max(1, (int) $request->query('page', 1))));
    }

    public function show(string $doctor, string $post): JsonResponse
    {
        return $this->ok($this->withFullImageUrls($this->blogs->publicShow($doctor, $post)));
    }

    public function mine(Request $request, DoctorScope $scope): JsonResponse
    {
        return $this->paginated($this->blogs->list($scope, max(1, (int) $request->query('page', 1))));
    }

    public function find(int $id, DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->withFullImageUrls($this->blogs->find($scope, $id)));
    }

    public function store(BlogInputData $data, DoctorScope $scope): JsonResponse
    {
        return $this->created($this->withFullImageUrls($this->blogs->create($scope, $data)));
    }

    public function update(int $id, BlogInputData $data, DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->withFullImageUrls($this->blogs->update($scope, $id, $data)));
    }

    public function destroy(int $id, DoctorScope $scope): Response
    {
        $this->blogs->delete($scope, $id);

        return $this->noContent();
    }

    private function withFullImageUrls(BlogPostData $post): BlogPostData
    {
        $post->content_html = str_replace('src="/storage/', 'src="'.url('/storage').'/', (string) $post->content_html);

        return $post;
    }
}
