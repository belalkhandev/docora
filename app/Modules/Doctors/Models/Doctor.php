<?php

namespace App\Modules\Doctors\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Database\Factories\DoctorFactory;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Enums\DoctorType;
use App\Modules\Doctors\Services\DoctorDegrees;
use App\Modules\Media\Models\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Doctor extends Model
{
    use HasFactory;

    public const array LISTING_COLUMNS = [
        'id', 'slug', 'title', 'first_name', 'last_name', 'gender', 'degrees', 'headline',
        'profile_photo_url', 'social', 'rating', 'reviews_count', 'years_of_experience', 'currency', 'min_fee', 'status', 'accepts_appointments',
        'imported_at', 'claimed_at',
    ];

    protected $guarded = [];

    protected $hidden = ['bmdc_certificate_path', 'signature_path'];

    protected $casts = [
        'languages' => 'array',
        'services' => 'array',
        'education' => 'array',
        'experience' => 'array',
        'faqs' => 'array',
        'social' => 'array',
        'rating' => 'float',
        'status' => DoctorStatus::class,
        'type' => DoctorType::class,
        'accepts_appointments' => 'boolean',
        'is_listed' => 'boolean',
        'notification_settings' => 'array',
        'published_at' => 'datetime',
        'imported_at' => 'datetime',
        'claimed_at' => 'datetime',
        'profile_paid_at' => 'datetime',
        'appointments_until' => 'datetime',
        'prescriptions_until' => 'datetime',
        'trial_requested_at' => 'datetime',
        'trial_started_at' => 'datetime',
        'trial_days' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(function (Doctor $doctor): void {
            if ($doctor->wasRecentlyCreated || $doctor->wasChanged('degrees')) {
                app(DoctorDegrees::class)->sync($doctor);
            }
        });
    }

    protected static function newFactory(): DoctorFactory
    {
        return DoctorFactory::new();
    }

    /** What visitors may find. An unlisted doctor uses Docora like everybody else but is not shown or booked in public. */
    public function scopePublished(Builder $query): void
    {
        $query->where('doctors.status', DoctorStatus::Published->value)->where('doctors.is_listed', true);
    }

    public function scopeUnclaimed(Builder $query): void
    {
        $query->whereNotNull('doctors.imported_at')->whereNull('doctors.claimed_at');
    }

    public function scopeClaimed(Builder $query): void
    {
        $query->where(fn (Builder $inner) => $inner->whereNull('doctors.imported_at')->orWhereNotNull('doctors.claimed_at'));
    }

    public function isUnclaimed(): bool
    {
        return $this->imported_at !== null && $this->claimed_at === null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function specialties(): BelongsToMany
    {
        return $this->belongsToMany(Specialty::class, 'doctor_specialty')->withPivot('position')->orderByPivot('position');
    }

    public function syncSpecialties(array $ids): void
    {
        $this->specialties()->sync(collect(array_values(array_unique($ids)))
            ->mapWithKeys(fn (int $id, int $position): array => [$id => ['position' => $position]])
            ->all());

        $this->unsetRelation('specialties');
    }

    public function specialtyNames(): string
    {
        return $this->specialties->implode('name', ', ');
    }

    public function degreeList(): BelongsToMany
    {
        return $this->belongsToMany(Degree::class, 'doctor_degree')->withPivot('position')->orderByPivot('position');
    }

    public function photos(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable')->where('collection', 'photo');
    }

    public function chambers(): HasMany
    {
        return $this->hasMany(Chamber::class)->orderBy('position');
    }

    public function activeChambers(): HasMany
    {
        return $this->hasMany(Chamber::class)->where('is_active', true)->orderBy('position');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(DoctorTranslation::class);
    }

    public function fullName(): string
    {
        return trim("{$this->title} {$this->first_name} {$this->last_name}");
    }

    public function localizedName(): string
    {
        return $this->translation()?->full_name ?: $this->fullName();
    }

    public function localizedHeadline(): ?string
    {
        return $this->translation()?->headline ?: $this->headline;
    }

    public function localizedBio(): ?string
    {
        return $this->translation()?->bio ?: $this->bio;
    }

    public function localizedServices(): array
    {
        return $this->translation()?->services ?: $this->services;
    }

    /** @return list<array{question: string, answer: string}> */
    public function localizedFaqs(): array
    {
        return array_values($this->translation()?->faqs ?: $this->faqs ?? []);
    }

    private function translation(): ?DoctorTranslation
    {
        if (app()->getLocale() === config('docora.base_locale') || ! $this->relationLoaded('translations')) {
            return null;
        }

        return $this->translations->firstWhere('locale', app()->getLocale());
    }
}
