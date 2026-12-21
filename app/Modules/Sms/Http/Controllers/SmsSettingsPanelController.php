<?php

declare(strict_types=1);

namespace App\Modules\Sms\Http\Controllers;

use App\Modules\Doctors\Support\NotificationSettings;
use App\Modules\Sms\Enums\SmsType;
use App\Modules\Sms\Services\SmsAccounts;
use App\Modules\Sms\Services\SmsRates;
use App\Modules\Sms\Services\SmsTemplateService;
use App\Modules\Sms\Services\SmsWalletService;
use App\Modules\Sms\Support\SmsOwner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

abstract class SmsSettingsPanelController extends Controller
{
    public function __construct(private readonly SmsTemplateService $templates, private readonly SmsAccounts $accounts) {}

    abstract protected function owner(): SmsOwner;

    abstract protected function page(): string;

    /** @return list<array{chamber: string, organization: string}> */
    protected function managedChambers(): array
    {
        return [];
    }

    public function edit(SmsWalletService $wallets, SmsRates $rates): Response
    {
        $owner = $this->owner();

        return Inertia::render($this->page(), [
            'type' => $wallets->type($owner)->value,
            'rates' => [
                SmsType::NonMasking->value => $rates->rate(SmsType::NonMasking),
                SmsType::Masking->value => $rates->rate(SmsType::Masking),
            ],
            'balance' => $wallets->balance($owner),
            'templates' => $this->templates->all($owner),
            'switches' => $this->accounts->settings($owner)->smsSwitches(),
            'managedChambers' => $this->managedChambers(),
        ]);
    }

    public function update(Request $request, SmsWalletService $wallets): RedirectResponse
    {
        $data = $request->validate(['type' => ['required', Rule::enum(SmsType::class)]]);

        $wallets->setType($this->owner(), SmsType::from($data['type']));

        return back();
    }

    public function switches(Request $request): RedirectResponse
    {
        $data = $request->validate([
            ...array_fill_keys(NotificationSettings::SMS_SWITCHES, ['sometimes', 'boolean']),
            'reminder_timing' => ['sometimes', Rule::in(NotificationSettings::REMINDER_TIMINGS)],
            'follow_up_days_before' => ['sometimes', 'integer', 'between:0,'.NotificationSettings::MAX_DAYS_BEFORE],
        ]);

        $this->accounts->save($this->owner(), $data);

        return back();
    }

    public function template(string $kind, Request $request): RedirectResponse
    {
        abort_unless(in_array($kind, SmsTemplateService::KINDS, true), 404);

        $data = $request->validate(['body' => ['nullable', 'string', 'max:1000']]);

        $this->templates->saveSystem($this->owner(), $kind, $data['body'] ?? null);

        return back();
    }

    public function storeCustom(Request $request): RedirectResponse
    {
        $data = $this->custom($request);

        $this->templates->saveCustom($this->owner(), null, $data['name'], $data['body']);

        return back();
    }

    public function updateCustom(int $id, Request $request): RedirectResponse
    {
        $data = $this->custom($request);

        $this->templates->saveCustom($this->owner(), $id, $data['name'], $data['body']);

        return back();
    }

    public function destroyCustom(int $id): RedirectResponse
    {
        $this->templates->deleteCustom($this->owner(), $id);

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
