<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Support\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Specialty extends Model
{
    use HasLocalizedName;

    protected $guarded = [];

    public static function idsFor(array $slugs): array
    {
        $ids = self::query()->whereIn('slug', $slugs)->pluck('id', 'slug');

        return collect($slugs)->map(fn (string $slug): ?int => $ids[Str::lower($slug)] ?? null)->filter()->values()->all();
    }
}
