<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models\Catalog;

use App\Modules\Prescriptions\Concerns\HasCatalogOwner;
use App\Modules\Prescriptions\Support\Label;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string|null $en
 * @property string|null $bn
 * @property int|null $doctor_id
 * @property int|null $organization_id
 */
abstract class CatalogItem extends Model
{
    use HasCatalogOwner;

    protected $guarded = [];

    protected $casts = ['is_sanitized' => 'boolean'];

    public function label(string $locale = 'en'): string
    {
        return Label::pick($this->en, $this->bn, $locale);
    }

    /** @param  list<int>  $organizationIds */
    public function scopeVisibleTo(Builder $query, int $doctorId, array $organizationIds = []): Builder
    {
        return $query->where(fn (Builder $inner) => $inner
            ->where(fn (Builder $global) => $global->whereNull('doctor_id')->whereNull('organization_id'))
            ->orWhere('doctor_id', $doctorId)
            ->when($organizationIds !== [], fn (Builder $orgs) => $orgs->orWhereIn('organization_id', $organizationIds)));
    }
}
