<?php

declare(strict_types=1);

namespace App\Modules\Sms\Support;

use App\Modules\Sms\Models\SmsLog;
use App\Modules\Sms\Models\SmsPurchase;

/**
 * Whose balance, sender type and message texts an SMS uses: one doctor or one organization.
 */
final readonly class SmsOwner
{
    private function __construct(public string $column, public int $id) {}

    public static function doctor(int $id): self
    {
        return new self('doctor_id', $id);
    }

    public static function organization(int $id): self
    {
        return new self('organization_id', $id);
    }

    public static function of(self|int $owner): self
    {
        return $owner instanceof self ? $owner : self::doctor($owner);
    }

    public static function fromRow(SmsLog|SmsPurchase $row): ?self
    {
        return match (true) {
            $row->organization_id !== null => self::organization((int) $row->organization_id),
            $row->doctor_id !== null => self::doctor((int) $row->doctor_id),
            default => null,
        };
    }

    public function isOrganization(): bool
    {
        return $this->column === 'organization_id';
    }

    /** @return array<string, int> */
    public function attributes(): array
    {
        return [$this->column => $this->id];
    }
}
