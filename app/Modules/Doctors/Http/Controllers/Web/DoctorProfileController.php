<?php

namespace App\Modules\Doctors\Http\Controllers\Web;

use App\Modules\Blogs\Services\BlogService;
use App\Modules\Claims\Services\ClaimSettings;
use App\Modules\Doctors\Schemas\FaqSchema;
use App\Modules\Doctors\Schemas\PhysicianSchema;
use App\Modules\Doctors\Services\DoctorDirectoryService;
use App\Modules\Organizations\Services\OrgPublicPages;
use App\Modules\Reviews\Services\ReviewService;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class DoctorProfileController extends Controller
{
    public function __invoke(string $doctor, Request $request, DoctorDirectoryService $directory, ReviewService $reviews, BlogService $blogs, SeoBuilder $seo, OrgPublicPages $organizations, ClaimSettings $claims): View
    {
        $profile = $directory->profile($doctor);
        $first = $profile->specialties[0] ?? null;

        $seo->title("{$profile->name} – {$profile->specialtyNames()}")
            ->description($profile->headline ?? $profile->bio ?? '')
            ->image($profile->photo_url)
            ->type('profile')
            ->schema(PhysicianSchema::make($profile))
            ->breadcrumbs([
                ['name' => __('site::messages.home'), 'url' => locale_route('home')],
                ['name' => __('doctors::messages.doctors'), 'url' => locale_route('doctors.index')],
                ...($first !== null ? [['name' => $first->name, 'url' => locale_route('specialties.show', ['specialty' => $first->slug])]] : []),
                ['name' => $profile->name, 'url' => $profile->url],
            ]);

        if (($faqSchema = FaqSchema::make($profile)) !== null) {
            $seo->schema($faqSchema);
        }

        return view('doctors::show', [
            'doctor' => $profile,
            'reviews' => $reviews->forDoctor($profile->id, 1, 24),
            'reviewSummary' => $reviews->summary($profile->id),
            'articles' => $blogs->latest($profile->id, $profile->slug),
            'organizations' => $organizations->worksWith($profile->id),
            'canClaim' => ! $profile->is_claimed && $claims->enabled(),
        ]);
    }
}
