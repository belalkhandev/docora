<?php

declare(strict_types=1);

namespace App\Modules\Assistants\Data;

use App\Modules\Assistants\Models\Assistant;
use Spatie\LaravelData\Data;

final class AssistantData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public ?string $phone,
        public array $chamber_ids,
        public string $created_at,
        public array $permissions = [],
    ) {}

    public static function fromModel(Assistant $assistant): self
    {
        return new self(
            $assistant->id,
            $assistant->user->name,
            $assistant->user->email,
            $assistant->user->phone,
            $assistant->chambers->pluck('id')->all(),
            $assistant->created_at->toIso8601String(),
            $assistant->grantedPermissions(),
        );
    }
}
