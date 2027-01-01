<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Models\LabSignatory;
use App\Modules\Organizations\Services\LabReportSheet;
use App\Modules\Organizations\Services\OrgActivityLogger;
use App\Modules\Organizations\Support\OrgScope;
use App\Support\WebpImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class LabPrintSettingsController extends Controller
{
    private const int SIGNATURE_PIXELS = 700;

    public function __construct(private readonly OrgActivityLogger $activity) {}

    public function edit(OrgScope $scope): Response
    {
        return Inertia::render('Org/Lab/PrintSettings', [
            'settings' => LabReportSheet::settings($scope->organization),
            'signatories' => LabSignatory::query()->where('organization_id', $scope->organizationId())->orderByDesc('is_active')->orderBy('id')->get()
                ->map(fn (LabSignatory $signatory): array => [
                    ...$signatory->only(['id', 'name', 'designation', 'qualification', 'is_active']),
                    'signature' => LabReportSheet::signature($signatory->signature_path),
                ])->all(),
        ]);
    }

    public function update(Request $request, OrgScope $scope): RedirectResponse
    {
        $data = $request->validate([
            'show_letterhead' => ['required', 'boolean'],
            'top_space' => ['required', 'integer', 'between:0,120'],
            'bottom_space' => ['required', 'integer', 'between:0,80'],
            'footer' => ['nullable', 'string', 'max:300'],
        ]);
        $organization = $scope->organization;
        $organization->update(['settings' => [...($organization->settings ?? []), 'lab_report' => [...$data, 'footer' => (string) ($data['footer'] ?? '')]]]);
        $this->activity->log($organization->id, $scope->userId, 'lab.print_settings', $organization);

        return back();
    }

    public function saveSignatory(Request $request, OrgScope $scope, ?int $id = null): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'designation' => ['nullable', 'string', 'max:120'],
            'qualification' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
            'signature' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_signature' => ['boolean'],
        ]);
        $signatory = $id === null ? new LabSignatory(['organization_id' => $scope->organizationId()]) : LabSignatory::query()->where('organization_id', $scope->organizationId())->findOrFail($id);
        $signatory->fill([
            'name' => $data['name'],
            'designation' => $data['designation'] ?? null,
            'qualification' => $data['qualification'] ?? null,
            'is_active' => (bool) $data['is_active'],
        ]);

        if ($request->hasFile('signature')) {
            $signatory->signature_path = WebpImage::store($request->file('signature'), "lab-signatures/{$scope->organizationId()}", self::SIGNATURE_PIXELS, 'local');
        } elseif ($data['remove_signature'] ?? false) {
            $signatory->signature_path = null;
        }

        $signatory->save();
        $this->activity->log($scope->organizationId(), $scope->userId, 'lab.signatory_saved', $signatory, ['name' => $signatory->name]);

        return back();
    }
}
