<?php

declare(strict_types=1);

namespace App\Modules\Desktop\Syncers;

use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Prescriptions\Models\RxSetting;
use Illuminate\Database\Eloquent\Model;

final class RxSettingSyncer extends BaseSyncer
{
    public function type(): SyncType
    {
        return SyncType::RxSetting;
    }

    public function find(int $doctorId, string $uuid): ?Model
    {
        return RxSetting::query()->where('doctor_id', $doctorId)->first();
    }

    public function export(Model $model): array
    {
        return $this->envelope($model, $model->only(['layout', 'print', 'presets']));
    }

    public function rules(): array
    {
        return [
            'layout' => ['required', 'array'],
            'print' => ['required', 'array'],
            'presets' => ['required', 'array'],
        ];
    }

    public function store(int $doctorId, ?Model $existing, string $uuid, array $data): Model
    {
        $setting = $existing ?? new RxSetting(['doctor_id' => $doctorId, 'uuid' => $uuid]);

        return $this->save($setting, $data);
    }
}
