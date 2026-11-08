<?php

declare(strict_types=1);

namespace App\Modules\Desktop\Syncers;

use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Prescriptions\Models\RxTemplate;
use Illuminate\Database\Eloquent\Model;

final class RxTemplateSyncer extends BaseSyncer
{
    public function type(): SyncType
    {
        return SyncType::RxTemplate;
    }

    public function deletable(): bool
    {
        return true;
    }

    public function export(Model $model): array
    {
        return $this->envelope($model, $model->only(['name', 'content']));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'content' => ['required', 'array'],
        ];
    }

    public function store(int $doctorId, ?Model $existing, string $uuid, array $data): Model
    {
        $template = $existing ?? new RxTemplate(['doctor_id' => $doctorId, 'uuid' => $uuid]);

        return $this->save($template, $data);
    }
}
