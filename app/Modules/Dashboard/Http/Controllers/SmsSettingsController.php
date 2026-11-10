<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers;

use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Sms\Enums\SmsType;
use App\Modules\Sms\Services\SmsRates;
use App\Modules\Sms\Services\SmsTemplateService;
use App\Modules\Sms\Services\SmsWalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class SmsSettingsController extends Controller
{
    public function __construct(private readonly SmsTemplateService $templates) {}

    public function edit(DoctorScope $scope, SmsWalletService $wallets, SmsRates $rates): Response
    {
        return Inertia::render('Dashboard/Settings/Sms', [
            'type' => $wallets->type($scope->doctorId)->value,
            'rates' => [
                SmsType::NonMasking->value => $rates->rate(SmsType::NonMasking),
                SmsType::Masking->value => $rates->rate(SmsType::Masking),
            ],
            'balance' => $wallets->balance($scope->doctorId),
            'templates' => $this->templates->all($scope->doctorId),
        ]);
    }

    public function update(Request $request, DoctorScope $scope, SmsWalletService $wallets): RedirectResponse
    {
        $data = $request->validate(['type' => ['required', Rule::enum(SmsType::class)]]);

        $wallets->setType($scope->doctorId, SmsType::from($data['type']));

        return back();
    }

    public function template(string $kind, Request $request, DoctorScope $scope): RedirectResponse
    {
        abort_unless(in_array($kind, SmsTemplateService::KINDS, true), 404);

        $data = $request->validate(['body' => ['nullable', 'string', 'max:1000']]);

        $this->templates->saveSystem($scope->doctorId, $kind, $data['body'] ?? null);

        return back();
    }

    public function storeCustom(Request $request, DoctorScope $scope): RedirectResponse
    {
        $data = $this->custom($request);

        $this->templates->saveCustom($scope->doctorId, null, $data['name'], $data['body']);

        return back();
    }

    public function updateCustom(int $id, Request $request, DoctorScope $scope): RedirectResponse
    {
        $data = $this->custom($request);

        $this->templates->saveCustom($scope->doctorId, $id, $data['name'], $data['body']);

        return back();
    }

    public function destroyCustom(int $id, DoctorScope $scope): RedirectResponse
    {
        $this->templates->deleteCustom($scope->doctorId, $id);

        return back();
    }

    private function custom(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'body' => ['required', 'string', 'max:1000'],
        ]);
    }
}
