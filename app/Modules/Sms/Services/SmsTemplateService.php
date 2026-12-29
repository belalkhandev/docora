<?php

namespace App\Modules\Sms\Services;

use App\Modules\Locale\Services\LocaleService;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Models\SmsTemplate;
use App\Modules\Sms\Support\SmsOwner;

final class SmsTemplateService
{
    public const array KINDS = ['received', 'confirmed', 'rescheduled', 'reminder', 'cancelled', 'follow_up'];

    public const int MAX_CUSTOM = 30;

    private const array APPOINTMENT_VARIABLES = ['patient', 'doctor', 'chamber', 'date', 'serial', 'time', 'ref', 'track'];

    public function __construct(private readonly LocaleService $locales) {}

    public static function fill(string $body, array $variables): string
    {
        $pairs = [];

        foreach ($variables as $key => $value) {
            $pairs['{'.$key.'}'] = (string) $value;
        }

        return trim((string) preg_replace('/ {2,}/', ' ', strtr($body, $pairs)));
    }

    public function render(SmsOwner|int $owner, SmsKind $kind, array $variables, string $default): string
    {
        $body = SmsTemplate::query()->where(SmsOwner::of($owner)->attributes())->where('kind', $kind->value)->value('body');

        return $body === null ? $default : self::fill((string) $body, $variables);
    }

    public function variables(string $kind): array
    {
        return $kind === 'follow_up' ? ['patient', 'doctor', 'date', 'link'] : self::APPOINTMENT_VARIABLES;
    }

    public function default(string $kind): string
    {
        if ($kind === 'follow_up') {
            return __('mail.follow_up.sms_link', ['doctor' => '{doctor}', 'date' => '{date}', 'url' => '{link}']);
        }

        return __('appointments::sms.'.$kind, [
            'doctor' => '{doctor}',
            'place' => '{chamber}',
            'date' => '{date}',
            'serial' => '{serial}',
            'time' => __('appointments::sms.time', ['time' => '{time}']),
            'ref' => '{ref}',
            'track' => '{track}',
        ]);
    }

    public function all(SmsOwner|int $owner): array
    {
        $rows = SmsTemplate::query()->where(SmsOwner::of($owner)->attributes())->orderBy('id')->get(['id', 'kind', 'name', 'body']);
        $overrides = $rows->where('kind', '!=', 'custom')->pluck('body', 'kind');

        return [
            'system' => array_map(fn (string $kind): array => [
                'kind' => $kind,
                'default' => $this->locales->forMessage(fn (): string => $this->default($kind)),
                'body' => $overrides[$kind] ?? null,
                'variables' => $this->variables($kind),
            ], self::KINDS),
            'custom' => $this->custom($owner),
        ];
    }

    public function custom(SmsOwner|int $owner): array
    {
        return SmsTemplate::query()
            ->where(SmsOwner::of($owner)->attributes())
            ->where('kind', 'custom')
            ->orderBy('name')
            ->get(['id', 'name', 'body'])
            ->map(fn (SmsTemplate $template): array => ['id' => $template->id, 'name' => (string) $template->name, 'body' => (string) $template->body])
            ->all();
    }

    public function saveSystem(SmsOwner|int $owner, string $kind, ?string $body): void
    {
        $body = trim((string) $body);

        if ($body === '') {
            SmsTemplate::query()->where(SmsOwner::of($owner)->attributes())->where('kind', $kind)->delete();

            return;
        }

        SmsTemplate::query()->updateOrCreate([...SmsOwner::of($owner)->attributes(), 'kind' => $kind], ['body' => $body]);
    }

    public function saveCustom(SmsOwner|int $owner, ?int $id, string $name, string $body): void
    {
        if ($id === null) {
            abort_if(SmsTemplate::query()->where(SmsOwner::of($owner)->attributes())->where('kind', 'custom')->count() >= self::MAX_CUSTOM, 422, __('sms::messages.template_limit'));

            SmsTemplate::query()->create([...SmsOwner::of($owner)->attributes(), 'kind' => 'custom', 'name' => $name, 'body' => $body]);

            return;
        }

        SmsTemplate::query()->where(SmsOwner::of($owner)->attributes())->where('kind', 'custom')->findOrFail($id)->update(['name' => $name, 'body' => $body]);
    }

    public function deleteCustom(SmsOwner|int $owner, int $id): void
    {
        SmsTemplate::query()->where(SmsOwner::of($owner)->attributes())->where('kind', 'custom')->findOrFail($id)->delete();
    }
}
