<?php

declare(strict_types=1);

namespace App\Modules\Desktop\Syncers;

use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Prescriptions\Models\RxTemplate;
use App\Modules\Prescriptions\Support\RxDefaults;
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
        return $this->envelope($model, ['name' => $model->name, 'group' => $model->group_name, 'content' => RxDefaults::expose($model->content)]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'group' => ['nullable', 'string', 'max:60'],
            'content' => ['required', 'array'],
        ];
    }

    public function store(int $doctorId, ?Model $existing, string $uuid, array $data): Model
    {
        $template = $existing ?? new RxTemplate(['doctor_id' => $doctorId, 'uuid' => $uuid]);

        return $this->save($template, [
            'name' => $data['name'],
            'group_name' => filled($data['group'] ?? null) ? trim((string) $data['group']) : null,
            'content' => $data['content'],
        ]);
    }
}
