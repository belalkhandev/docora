<?php

namespace App\Modules\Chambers\Data;

use App\Modules\Catalog\Data\AreaData;
use App\Modules\Chambers\Models\Chamber;
use Spatie\LaravelData\Data;

final class ChamberData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $address,
        public ?string $phone,
        public ?int $fee,
        public int $slot_minutes,
        public int $daily_limit,
        public int $advance_days,
        public bool $auto_confirm,
        public ?AreaData $area,
        public ?string $hospital_slug,
        public ?string $hospital_name,
        public ?float $latitude,
        public ?float $longitude,
        public array $schedule,
        public bool $is_active = true,
        public ?string $hours_note = null,
    ) {}

    public static function fromModel(Chamber $chamber): self
    {
        return new self(
            id: $chamber->id,
            name: $chamber->name,
            address: $chamber->address,
            phone: $chamber->phone,
            fee: $chamber->fee,
            slot_minutes: $chamber->slot_minutes,
            daily_limit: $chamber->daily_limit,
            advance_days: $chamber->advance_days,
            auto_confirm: $chamber->auto_confirm,
            area: $chamber->relationLoaded('area') ? AreaData::fromModel($chamber->area) : null,
            hospital_slug: $chamber->relationLoaded('hospital') ? $chamber->hospital?->slug : null,
            hospital_name: $chamber->relationLoaded('hospital') ? $chamber->hospital?->localizedName() : null,
            latitude: $chamber->latitude,
            longitude: $chamber->longitude,
            schedule: $chamber->scheduleWithSessions(),
            is_active: (bool) ($chamber->is_active ?? true),
            hours_note: $chamber->hours_note,
        );
    }
}
