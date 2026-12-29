<?php

namespace App\Modules\Claims\Http\Controllers\Web;

use App\Modules\Claims\Data\ClaimData;
use App\Modules\Claims\Data\ReportData;
use App\Modules\Claims\Services\DoctorRequestService;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class DoctorRequestController extends Controller
{
    public function __construct(private readonly DoctorRequestService $requests) {}

    public function claim(string $doctor, Request $request, SeoBuilder $seo): View
    {
        $profile = $this->requests->claimable($doctor);
        $seo->title(__('claims::messages.claim.title', ['name' => $profile->localizedName()]))->noindex();

        return view('claims::page', ['form' => 'claim', 'doctor' => $profile, 'sent' => $request->boolean('sent')]);
    }

    public function storeClaim(string $doctor, ClaimData $data): RedirectResponse
    {
        $this->requests->claim($doctor, $data);

        return redirect()->to(locale_route('doctors.claim', ['doctor' => $doctor]).'?sent=1');
    }

    public function report(string $doctor, Request $request, SeoBuilder $seo): View
    {
        $profile = $this->requests->doctor($doctor);
        $seo->title(__('claims::messages.report.title'))->noindex();

        return view('claims::page', ['form' => 'report', 'doctor' => $profile, 'sent' => $request->boolean('sent')]);
    }

    public function storeReport(string $doctor, ReportData $data): RedirectResponse
    {
        $this->requests->report($doctor, $data);

        return redirect()->to(locale_route('doctors.report', ['doctor' => $doctor]).'?sent=1');
    }
}
