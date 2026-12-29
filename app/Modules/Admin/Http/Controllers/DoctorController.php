<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Catalog\Services\CatalogService;
use App\Modules\Chambers\Data\ChamberInputData;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Chambers\Services\ChamberService;
use App\Modules\Doctors\Data\DoctorProfileData;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Enums\DoctorType;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Services\DoctorAdminService;
use App\Modules\Doctors\Services\DoctorProfileService;
use App\Modules\Hospitals\Services\HospitalService;
use App\Support\Http\Paginate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class DoctorController extends Controller
{
    public function __construct(
        private readonly DoctorAdminService $doctors,
        private readonly DoctorProfileService $profiles,
    ) {}

    public function index(Request $request, CatalogService $catalog): Response
    {
        $page = $this->doctors->paginate(
            $request->query('q'),
            $request->query('status'),
            max(1, (int) $request->query('page', 1)),
            8,
            $request->query('specialty'),
        );

        $page->through($this->summary(...));

        $stats = $this->doctors->stats();

        return Inertia::render('Admin/Doctors/Index', [
            'doctors' => Paginate::props($page),
            'stats' => ['total' => array_sum($stats), ...$stats],
            'specialties' => array_map(fn ($specialty) => $specialty->name, $catalog->specialties()),
            'filters' => [
                'search' => $request->query('q'),
                'specialty' => $request->query('specialty'),
                'status' => $request->query('status'),
            ],
        ]);
    }

    public function edit(int $id, CatalogService $catalog, ChamberService $chambers, HospitalService $hospitals): Response
    {
        $doctor = Doctor::query()->with(['specialties:id,slug,name', 'translations'])->findOrFail($id);

        return Inertia::render('Admin/Doctors/Edit', [
            'doctorId' => $doctor->id,
            'profile' => $this->profiles->show($doctor),
            'is_listed' => $doctor->is_listed,
            'is_unclaimed' => $doctor->isUnclaimed(),
            'has_bmdc_certificate' => $doctor->bmdc_certificate_path !== null,
            'chambers' => $chambers->list($doctor->id),
            'specialties' => $catalog->specialties(),
            'hospitals' => $hospitals->options(),
        ]);
    }

    public function update(int $id, DoctorProfileData $data): RedirectResponse
    {
        $doctor = Doctor::query()->findOrFail($id);

        $this->profiles->update($doctor, $data);

        if ($data->type !== null) {
            $this->doctors->setType($doctor, DoctorType::from($data->type));
        }

        if ($data->status !== null) {
            $this->doctors->setStatus($doctor->refresh(), DoctorStatus::from($data->status));
        }

        return back()->with('status', 'Doctor updated.');
    }

    public function bmdcCertificate(int $id): StreamedResponse
    {
        $path = Doctor::query()->whereKey($id)->value('bmdc_certificate_path');

        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    public function photo(int $id, Request $request): RedirectResponse
    {
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);

        $this->profiles->updatePhoto(Doctor::query()->findOrFail($id), $request->file('photo'));

        return back()->with('status', 'Photo updated.');
    }

    public function storeChamber(int $id, ChamberInputData $data, ChamberService $chambers): RedirectResponse
    {
        $chambers->create(Doctor::query()->findOrFail($id)->id, $data);

        return back()->with('status', 'Chamber saved.');
    }

    public function updateChamber(int $id, int $chamber, ChamberInputData $data, ChamberService $chambers): RedirectResponse
    {
        $chambers->update(Doctor::query()->findOrFail($id)->id, $chamber, $data);

        return back()->with('status', 'Chamber saved.');
    }

    public function activeChamber(int $id, int $chamber, Request $request, ChamberService $chambers): RedirectResponse
    {
        $active = (bool) $request->validate(['active' => ['required', 'boolean']])['active'];
        $chambers->setActive(Doctor::query()->findOrFail($id)->id, $chamber, $active);

        return back()->with('status', $active ? 'Chamber switched on.' : 'Chamber switched off.');
    }

    public function destroyChamber(int $id, int $chamber, ChamberService $chambers): RedirectResponse
    {
        $chambers->delete(Doctor::query()->findOrFail($id)->id, $chamber);

        return back()->with('status', 'Chamber removed.');
    }

    public function status(int $id, Request $request): RedirectResponse
    {
        $validated = $request->validate(['status' => ['required', Rule::enum(DoctorStatus::class)]]);

        $this->doctors->setStatus(Doctor::query()->findOrFail($id), DoctorStatus::from($validated['status']));

        return back()->with('status', 'Status updated.');
    }

    public function listed(int $id, Request $request): RedirectResponse
    {
        $listed = (bool) $request->validate(['listed' => ['required', 'boolean']])['listed'];
        $this->doctors->setListed(Doctor::query()->findOrFail($id), $listed);

        return back()->with('status', $listed ? 'Doctor shown in the public list.' : 'Doctor hidden from the public list.');
    }

    private function summary(Doctor $doctor): array
    {
        return [
            'id' => $doctor->id,
            'slug' => $doctor->slug,
            'title' => $doctor->title,
            'firstName' => $doctor->first_name,
            'lastName' => $doctor->last_name,
            'specialty' => $doctor->specialtyNames(),
            'email' => (string) $doctor->email,
            'profilePhotoUrl' => $doctor->profile_photo_url,
            'rating' => (float) $doctor->rating,
            'reviewCount' => $doctor->reviews_count,
            'type' => $doctor->type->value,
            'status' => $doctor->status->value,
            'isListed' => $doctor->is_listed,
            'isUnclaimed' => $doctor->isUnclaimed(),
            'createdAt' => $doctor->created_at->toIso8601String(),
            'areas' => $doctor->chambers->map(fn (Chamber $chamber): ?string => $chamber->area?->name)->filter()->unique()->values()->all(),
            'city' => (string) $doctor->chambers->first()?->area?->city?->name,
        ];
    }
}
