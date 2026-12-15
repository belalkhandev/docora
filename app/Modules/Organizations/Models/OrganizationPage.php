<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Models;

use App\Modules\Organizations\Enums\PageSection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationPage extends Model
{
    public const int MAX_GALLERY = 12;

    protected $guarded = [];

    protected $attributes = [
        'services' => '[]',
        'tests' => '[]',
        'locations' => '[]',
        'gallery' => '[]',
        'faqs' => '[]',
        'social' => '{}',
        'sections' => '[]',
    ];

    protected $casts = [
        'services' => 'array',
        'tests' => 'array',
        'locations' => 'array',
        'gallery' => 'array',
        'faqs' => 'array',
        'social' => 'array',
        'sections' => 'array',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'established' => 'integer',
        'beds' => 'integer',
    ];

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Sections the visitor sees, in the saved order, with anything the organization's type may not show removed.
     *
     * @return list<string>
     */
    public function visibleSections(): array
    {
        $type = $this->organization->type;
        $saved = $this->sections ?: PageSection::defaultsFor($type);

        return array_values(array_filter($saved, fn (string $key): bool => PageSection::tryFrom($key)?->allowedFor($type) ?? false));
    }

    public function localized(string $field): ?string
    {
        $bn = app()->getLocale() === 'bn' ? $this->getAttribute("{$field}_bn") : null;

        return filled($bn) ? $bn : $this->getAttribute($field);
    }

    /**
     * What is still missing before the page may go live.
     *
     * @return list<string>
     */
    public function publishGaps(): array
    {
        $gaps = [];
        $organization = $this->organization;

        if (! $organization->isActive() || $organization->verified_at === null) {
            $gaps[] = 'Docora has to verify your organization first.';
        }
        if (blank($this->tagline)) {
            $gaps[] = 'Add a tagline for the top of the page.';
        }
        if (blank($this->about)) {
            $gaps[] = 'Write the About text.';
        }
        if (collect($this->locations)->filter(fn ($location): bool => filled($location['address'] ?? null))->isEmpty()) {
            $gaps[] = 'Add at least one location with an address.';
        }

        return $gaps;
    }
}
