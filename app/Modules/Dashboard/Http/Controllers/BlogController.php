<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers;

use App\Modules\Blogs\Data\BlogInputData;
use App\Modules\Blogs\Services\BlogService;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Support\Http\Paginate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class BlogController extends Controller
{
    public function __construct(private readonly BlogService $blogs) {}

    public function index(Request $request, DoctorScope $scope): Response
    {
        return Inertia::render('Dashboard/Blogs/Index', [
            'posts' => $this->blogs->list($scope, 1, 100)->items(),
            'doctor' => Doctor::query()->select(['id', 'slug', 'status'])->find($scope->doctorId),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Dashboard/Blogs/Form', ['post' => null]);
    }

    public function store(BlogInputData $data, DoctorScope $scope): RedirectResponse
    {
        $this->blogs->create($scope, $data);

        return redirect()->route('dashboard.blogs.index')->with('success', __('dashboard::messages.blog_saved'));
    }

    public function edit(int $id, DoctorScope $scope): Response
    {
        return Inertia::render('Dashboard/Blogs/Form', ['post' => $this->blogs->find($scope, $id)]);
    }

    public function update(int $id, BlogInputData $data, DoctorScope $scope): RedirectResponse
    {
        $this->blogs->update($scope, $id, $data);

        return redirect()->route('dashboard.blogs.index')->with('success', __('dashboard::messages.blog_saved'));
    }

    public function destroy(int $id, DoctorScope $scope): RedirectResponse
    {
        $this->blogs->delete($scope, $id);

        return back()->with('success', __('dashboard::messages.blog_deleted'));
    }
}
