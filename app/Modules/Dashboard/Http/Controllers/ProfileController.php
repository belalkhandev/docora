<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers;

use App\Modules\Catalog\Services\CatalogService;
use App\Modules\Chambers\Services\ChamberService;
use App\Modules\Doctors\Data\DoctorProfileData;
use App\Modules\Doctors\Services\DoctorProfileService;
use App\Modules\Doctors\Services\DoctorSignature;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class ProfileController extends Controller
{
    public function __construct(private readonly DoctorProfileService $profiles) {}

    public function edit(Request $request, CatalogService $catalog, ChamberService $chambers, DoctorSignature $signature): Response
    {
        $doctor = $this->profiles->forUser($request->user());

        return Inertia::render('Dashboard/Profile/Edit', [
            'profile' => $this->profiles->show($doctor),
            'chambers' => $chambers->list($doctor->id),
            'specialties' => $catalog->specialties(),
            'signature' => $signature->dataUri($doctor),
        ]);
    }

    public function update(DoctorProfileData $data, Request $request): RedirectResponse
    {
        $this->profiles->update($this->profiles->forUser($request->user()), $data);

        return back()->with('success', __('dashboard::messages.profile_saved'));
    }

    public function photo(Request $request): RedirectResponse
    {
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);

        $this->profiles->updatePhoto($this->profiles->forUser($request->user()), $request->file('photo'));

        return back()->with('success', __('dashboard::messages.photo_saved'));
    }

    public function signature(Request $request, DoctorSignature $signature): RedirectResponse
    {
        $request->validate(['signature' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=6000,max_height=6000']]);

        $signature->store($this->profiles->forUser($request->user()), $request->file('signature'));

        return back()->with('success', __('dashboard::messages.signature_saved'));
    }

    public function removeSignature(Request $request, DoctorSignature $signature): RedirectResponse
    {
        $signature->delete($this->profiles->forUser($request->user()));

        return back()->with('success', __('dashboard::messages.signature_removed'));
    }
}
