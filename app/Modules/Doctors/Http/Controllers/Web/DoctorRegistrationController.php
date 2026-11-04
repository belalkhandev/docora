<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Http\Controllers\Web;

use App\Modules\Auth\Services\AuthService;
use App\Modules\Catalog\Services\CatalogService;
use App\Modules\Doctors\Actions\RegisterDoctorAction;
use App\Modules\Doctors\Data\RegisterDoctorData;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class DoctorRegistrationController extends Controller
{
    public function create(SeoBuilder $seo, CatalogService $catalog): View
    {
        $seo->title('Join as a doctor')->noindex();

        return view('doctors::register', ['specialties' => $catalog->specialties()]);
    }

    public function store(RegisterDoctorData $data, RegisterDoctorAction $register, AuthService $auth): RedirectResponse
    {
        $user = $register->handle($data);
        $auth->signIn($user);

        return redirect($user->role->homePath());
    }
}
