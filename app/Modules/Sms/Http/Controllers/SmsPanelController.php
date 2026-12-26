<?php

namespace App\Modules\Sms\Http\Controllers;

use App\Modules\Billing\Services\OnlinePaymentService;
use App\Modules\Sms\Enums\SmsType;
use App\Modules\Sms\Services\SmsAccounts;
use App\Modules\Sms\Services\SmsCreditPayments;
use App\Modules\Sms\Services\SmsPurchaseService;
use App\Modules\Sms\Services\SmsRates;
use App\Modules\Sms\Services\SmsReportService;
use App\Modules\Sms\Services\SmsService;
use App\Modules\Sms\Services\SmsTemplateService;
use App\Modules\Sms\Services\SmsWalletService;
use App\Modules\Sms\Support\SmsNumbers;
use App\Modules\Sms\Support\SmsOwner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The SMS pages, shared by the doctor and organization panels. Each panel says whose account it is and who it can text.
 */
abstract class SmsPanelController extends Controller
{
    public const int MAX_RECIPIENTS = 1000;

    public function __construct(
        private readonly SmsWalletService $wallets,
        private readonly SmsRates $rates,
        private readonly SmsReportService $reports,
        private readonly SmsAccounts $accounts,
    ) {}

    abstract protected function owner(): SmsOwner;

    abstract protected function pages(): string;

    abstract protected function senderName(): string;

    /** @return list<array{id: int, name: string, phone: string, code: ?string}> */
    abstract protected function people(): array;

    /**
     * @param  list<int>  $ids
     * @return list<array{name: string, phone: string}>
     */
    abstract protected function peopleByIds(array $ids): array;

    /**
     * @param  list<string>  $phones
     * @return array<string, string>
     */
    abstract protected function namesByPhone(array $phones): array;

    public function overview(Request $request): Response
    {
        $owner = $this->owner();
        $range = $this->reports->range($request->query('mode'), $request->query('date'), $request->query('from'), $request->query('to'));

        return Inertia::render($this->pages().'/Overview', [
            'account' => $this->account($owner),
            'recent' => $this->reports->recent($owner),
            'stats' => $this->reports->stats($owner, $range['from'], $range['to']),
            'period' => ['mode' => $range['mode'], 'previous' => $range['previous'], 'next' => $range['next']],
        ]);
    }

    public function logs(Request $request): Response
    {
        $logs = $this->reports->logs($this->owner(), max(1, (int) $request->query('page', 1)), $request->query('status'), $request->query('search'));

        return Inertia::render($this->pages().'/Logs', [
            'logs' => $logs->items(),
            'meta' => ['currentPage' => $logs->currentPage(), 'lastPage' => $logs->lastPage(), 'total' => $logs->total()],
            'filters' => ['status' => (string) $request->query('status', ''), 'search' => (string) $request->query('search', '')],
        ]);
    }

    public function compose(SmsTemplateService $templates): Response
    {
        $owner = $this->owner();

        return Inertia::render($this->pages().'/Send', [
            'account' => $this->account($owner),
            'patients' => $this->people(),
            'templates' => $templates->custom($owner),
            'doctorName' => $this->senderName(),
            'maxRecipients' => self::MAX_RECIPIENTS,
        ]);
    }

    public function send(Request $request, SmsService $sms): RedirectResponse
    {
        $limit = ['max' => self::MAX_RECIPIENTS];
        $owner = $this->owner();

        $data = $request->validate([
            'patient_ids' => ['nullable', 'array', 'max:'.self::MAX_RECIPIENTS],
            'patient_ids.*' => ['integer'],
            'numbers' => ['nullable', 'array', 'max:'.self::MAX_RECIPIENTS * 2],
            'numbers.*' => ['string', 'max:30'],
            'body' => ['required', 'string', 'max:1000'],
        ], [
            'patient_ids.max' => __('sms::messages.too_many_recipients', $limit),
            'numbers.max' => __('sms::messages.too_many_recipients', $limit),
        ]);

        if (! $this->accounts->settings($owner)->smsEnabled) {
            throw ValidationException::withMessages(['body' => __('sms::messages.sending_off')]);
        }

        $numbers = SmsNumbers::parse(array_values($data['numbers'] ?? []));

        if ($numbers['invalid'] !== []) {
            throw ValidationException::withMessages(['numbers' => __('sms::messages.invalid_numbers', [
                'count' => count($numbers['invalid']),
                'numbers' => implode(', ', array_slice($numbers['invalid'], 0, 5)),
            ])]);
        }

        $recipients = [];

        foreach (($data['patient_ids'] ?? []) === [] ? [] : $this->peopleByIds(array_values($data['patient_ids'])) as $person) {
            $recipients[SmsNumbers::normalize($person['phone']) ?? $person['phone']] ??= $person;
        }

        $extra = array_values(array_filter($numbers['valid'], fn (string $number): bool => ! isset($recipients[$number])));

        if ($extra !== []) {
            $names = $this->namesByPhone($extra);

            foreach ($extra as $number) {
                $recipients[$number] = ['name' => $names[$number] ?? '', 'phone' => $number];
            }
        }

        $recipients = array_values($recipients);

        if ($recipients === []) {
            throw ValidationException::withMessages(['numbers' => __('sms::messages.no_recipients')]);
        }

        if (count($recipients) > self::MAX_RECIPIENTS) {
            throw ValidationException::withMessages(['numbers' => __('sms::messages.too_many_recipients', $limit)]);
        }

        $sms->broadcast($owner, $recipients, trim($data['body']), $this->senderName());

        return back();
    }

    public function buy(SmsPurchaseService $purchases, OnlinePaymentService $online): Response
    {
        $owner = $this->owner();

        return Inertia::render($this->pages().'/Buy', [
            'account' => $this->account($owner),
            'minPurchase' => $this->rates->minPurchase(),
            'paymentNote' => $this->rates->paymentNote(),
            'methods' => [...($online->enabled() ? ['eps'] : []), ...SmsPurchaseService::METHODS],
            'paymentNotice' => session('payment_notice'),
            'purchases' => $purchases->history($owner),
        ]);
    }

    public function purchase(Request $request, SmsPurchaseService $purchases): RedirectResponse
    {
        $data = $request->validate([
            ...$this->amountRules(),
            'method' => ['required', Rule::in(SmsPurchaseService::METHODS)],
            'transaction_ref' => ['required', 'string', 'min:4', 'max:60'],
        ], $this->amountMessages());

        $purchases->request($this->owner(), (float) $data['amount'], $data['method'], trim($data['transaction_ref']));

        return back();
    }

    /** Send the browser to the EPS payment page. */
    public function purchaseOnline(Request $request, OnlinePaymentService $online, SmsCreditPayments $credit): JsonResponse
    {
        abort_unless($online->enabled(), 404);

        $data = $request->validate($this->amountRules(), $this->amountMessages());

        return response()->json(['redirect_url' => $credit->start($this->owner(), (float) $data['amount'])]);
    }

    /** @return array<string, list<string>> */
    private function amountRules(): array
    {
        return ['amount' => ['required', 'numeric', 'min:'.$this->rates->minPurchase(), 'max:1000000']];
    }

    /** @return array<string, string> */
    private function amountMessages(): array
    {
        return ['amount.min' => __('sms::messages.min_purchase', ['amount' => $this->rates->minPurchase()])];
    }

    private function account(SmsOwner $owner): array
    {
        $balance = $this->wallets->balance($owner);
        $type = $this->wallets->type($owner);
        $rate = $this->rates->rate($type);

        return [
            'balance' => $balance,
            'type' => $type->value,
            'rates' => [
                SmsType::NonMasking->value => $this->rates->rate(SmsType::NonMasking),
                SmsType::Masking->value => $this->rates->rate(SmsType::Masking),
            ],
            'low' => $balance < $rate * 20,
            'enabled' => $this->accounts->settings($owner)->smsEnabled,
        ];
    }
}
