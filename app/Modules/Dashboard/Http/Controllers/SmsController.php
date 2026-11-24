<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers;

use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Models\Patient;
use App\Modules\Sms\Enums\SmsType;
use App\Modules\Sms\Services\SmsPurchaseService;
use App\Modules\Sms\Services\SmsRates;
use App\Modules\Sms\Services\SmsReportService;
use App\Modules\Sms\Services\SmsService;
use App\Modules\Sms\Services\SmsTemplateService;
use App\Modules\Sms\Services\SmsWalletService;
use App\Modules\Sms\Support\SmsNumbers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class SmsController extends Controller
{
    public const int MAX_RECIPIENTS = 1000;

    public function __construct(
        private readonly SmsWalletService $wallets,
        private readonly SmsRates $rates,
        private readonly SmsReportService $reports,
    ) {}

    public function overview(Request $request, DoctorScope $scope): Response
    {
        $range = $this->reports->range($request->query('mode'), $request->query('date'), $request->query('from'), $request->query('to'));

        return Inertia::render('Dashboard/Sms/Overview', [
            'account' => $this->account($scope->doctorId),
            'recent' => $this->reports->recent($scope->doctorId),
            'stats' => $this->reports->stats($scope->doctorId, $range['from'], $range['to']),
            'period' => ['mode' => $range['mode'], 'previous' => $range['previous'], 'next' => $range['next']],
        ]);
    }

    public function logs(Request $request, DoctorScope $scope): Response
    {
        $logs = $this->reports->logs($scope->doctorId, max(1, (int) $request->query('page', 1)), $request->query('status'), $request->query('search'));

        return Inertia::render('Dashboard/Sms/Logs', [
            'logs' => $logs->items(),
            'meta' => ['currentPage' => $logs->currentPage(), 'lastPage' => $logs->lastPage(), 'total' => $logs->total()],
            'filters' => ['status' => (string) $request->query('status', ''), 'search' => (string) $request->query('search', '')],
        ]);
    }

    public function compose(DoctorScope $scope, SmsTemplateService $templates): Response
    {
        return Inertia::render('Dashboard/Sms/Send', [
            'account' => $this->account($scope->doctorId),
            'patients' => Patient::query()
                ->join('doctor_patient', 'doctor_patient.patient_id', '=', 'patients.id')
                ->where('doctor_patient.doctor_id', $scope->doctorId)
                ->whereNotNull('patients.phone')
                ->where('patients.phone', '!=', '')
                ->orderByDesc('doctor_patient.id')
                ->limit(1000)
                ->get(['patients.id', 'patients.name', 'patients.phone', 'doctor_patient.code'])
                ->map(fn (Patient $patient): array => ['id' => $patient->id, 'name' => $patient->name, 'phone' => $patient->phone, 'code' => $patient->code])
                ->all(),
            'templates' => $templates->custom($scope->doctorId),
            'doctorName' => Doctor::query()->findOrFail($scope->doctorId, ['id', 'title', 'first_name', 'last_name'])->fullName(),
            'maxRecipients' => self::MAX_RECIPIENTS,
        ]);
    }

    public function send(Request $request, DoctorScope $scope, SmsService $sms): RedirectResponse
    {
        $limit = ['max' => self::MAX_RECIPIENTS];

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

        $numbers = SmsNumbers::parse(array_values($data['numbers'] ?? []));

        if ($numbers['invalid'] !== []) {
            throw ValidationException::withMessages(['numbers' => __('sms::messages.invalid_numbers', [
                'count' => count($numbers['invalid']),
                'numbers' => implode(', ', array_slice($numbers['invalid'], 0, 5)),
            ])]);
        }

        $recipients = [];

        if (($data['patient_ids'] ?? []) !== []) {
            Patient::query()
                ->whereHas('links', fn ($link) => $link->where('doctor_id', $scope->doctorId))
                ->whereIn('id', $data['patient_ids'])
                ->whereNotNull('phone')
                ->where('phone', '!=', '')
                ->orderBy('id')
                ->get(['id', 'name', 'phone'])
                ->each(function (Patient $patient) use (&$recipients): void {
                    $phone = (string) $patient->phone;
                    $recipients[SmsNumbers::normalize($phone) ?? $phone] ??= ['name' => (string) $patient->name, 'phone' => $phone];
                });
        }

        $extra = array_values(array_filter($numbers['valid'], fn (string $number): bool => ! isset($recipients[$number])));

        if ($extra !== []) {
            $names = Patient::query()
                ->whereHas('links', fn ($link) => $link->where('doctor_id', $scope->doctorId))
                ->whereIn('phone', $extra)
                ->orderByDesc('id')
                ->pluck('name', 'phone');

            foreach ($extra as $number) {
                $recipients[$number] = ['name' => (string) ($names[$number] ?? ''), 'phone' => $number];
            }
        }

        $recipients = array_values($recipients);

        if ($recipients === []) {
            throw ValidationException::withMessages(['numbers' => __('sms::messages.no_recipients')]);
        }

        if (count($recipients) > self::MAX_RECIPIENTS) {
            throw ValidationException::withMessages(['numbers' => __('sms::messages.too_many_recipients', $limit)]);
        }

        $doctor = Doctor::query()->findOrFail($scope->doctorId, ['id', 'title', 'first_name', 'last_name']);
        $sms->broadcast($scope->doctorId, $recipients, trim($data['body']), $doctor->fullName());

        return back();
    }

    public function buy(DoctorScope $scope, SmsPurchaseService $purchases): Response
    {
        return Inertia::render('Dashboard/Sms/Buy', [
            'account' => $this->account($scope->doctorId),
            'minPurchase' => $this->rates->minPurchase(),
            'paymentNote' => $this->rates->paymentNote(),
            'methods' => SmsPurchaseService::METHODS,
            'purchases' => $purchases->history($scope->doctorId),
        ]);
    }

    public function purchase(Request $request, DoctorScope $scope, SmsPurchaseService $purchases): RedirectResponse
    {
        $min = $this->rates->minPurchase();

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:'.$min, 'max:1000000'],
            'method' => ['required', Rule::in(SmsPurchaseService::METHODS)],
            'transaction_ref' => ['required', 'string', 'min:4', 'max:60'],
        ], ['amount.min' => __('sms::messages.min_purchase', ['amount' => $min])]);

        $purchases->request($scope->doctorId, (float) $data['amount'], $data['method'], trim($data['transaction_ref']));

        return back();
    }

    private function account(int $doctorId): array
    {
        $balance = $this->wallets->balance($doctorId);
        $type = $this->wallets->type($doctorId);
        $rate = $this->rates->rate($type);

        return [
            'balance' => $balance,
            'type' => $type->value,
            'rates' => [
                SmsType::NonMasking->value => $this->rates->rate(SmsType::NonMasking),
                SmsType::Masking->value => $this->rates->rate(SmsType::Masking),
            ],
            'low' => $balance < $rate * 20,
        ];
    }
}
