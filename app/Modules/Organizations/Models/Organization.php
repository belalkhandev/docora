<?php

namespace App\Modules\Organizations\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Organizations\Database\Factories\OrganizationFactory;
use App\Modules\Organizations\Enums\OrganizationStatus;
use App\Modules\Organizations\Enums\OrganizationType;
use App\Modules\Organizations\Enums\OrgCapability;
use App\Modules\Organizations\Enums\OrgRole;
use App\Support\WebpImage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Organization extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'type' => OrganizationType::class,
        'status' => OrganizationStatus::class,
        'settings' => 'array',
        'verified_at' => 'datetime',
    ];

    protected static function newFactory(): OrganizationFactory
    {
        return OrganizationFactory::new();
    }

    public function members(): HasMany
    {
        return $this->hasMany(OrganizationMember::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organization_members')->withPivot('role')->withTimestamps();
    }

    /** @return HasMany<OrganizationDoctor, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(OrganizationDoctor::class);
    }

    /** @return HasMany<OrganizationInvitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(OrganizationInvitation::class);
    }

    /** @return HasMany<OrganizationSubscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(OrganizationSubscription::class);
    }

    public function localizedName(): string
    {
        return app()->getLocale() === 'bn' && filled($this->name_bn) ? $this->name_bn : $this->name;
    }

    /**
     * The letterhead offered to member doctors for their printed prescriptions, or null when off.
     *
     * @return array{name: string, subtitle: string, address: string, phone: string, email: string, logo: ?string}|null
     */
    public function letterhead(): ?array
    {
        $settings = $this->settings['letterhead'] ?? [];

        if (! ($settings['enabled'] ?? false) || ! $this->type->can(OrgCapability::Letterhead)) {
            return null;
        }

        return [
            'name' => trim((string) ($settings['name'] ?? '')) ?: $this->name,
            'subtitle' => trim((string) ($settings['subtitle'] ?? '')),
            'address' => trim((string) ($settings['address'] ?? '')) ?: (string) $this->address,
            'phone' => trim((string) ($settings['phone'] ?? '')) ?: (string) $this->phone,
            'email' => trim((string) ($settings['email'] ?? '')),
            'logo' => ($settings['show_logo'] ?? true) ? WebpImage::url($this->logo_path) : null,
        ];
    }

    /**
     * What stands on top of a money receipt.
     *
     * @return array{name: string, subtitle: string, address: string, phone: string, email: string, logo: ?string}
     */
    public function receiptHead(): array
    {
        return $this->letterhead() ?? ['name' => $this->name, 'subtitle' => '', 'address' => (string) $this->address, 'phone' => (string) $this->phone, 'email' => '', 'logo' => null];
    }

    /** @return HasOne<OrganizationPage, $this> */
    public function page(): HasOne
    {
        return $this->hasOne(OrganizationPage::class);
    }

    public function isActive(): bool
    {
        return $this->status === OrganizationStatus::Active;
    }

    public function owner(): ?User
    {
        return $this->users()->wherePivot('role', OrgRole::Owner->value)->oldest('organization_members.id')->first();
    }

    public function isSuspended(): bool
    {
        return $this->status === OrganizationStatus::Suspended;
    }
}
