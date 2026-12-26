<?php

namespace App\Modules\Organizations\Services;

use App\Modules\Appointments\Services\QueueService;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Organizations\Enums\OrgCapability;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * One public screen with the live serials of every doctor an organization runs today. Serial numbers only: anyone with
 * the link can open it.
 */
final readonly class WaitingRoomScreen
{
    private const int TTL = 3;

    public function __construct(private ManagedChambers $chambers, private QueueService $queue) {}

    public function url(Organization $organization): string
    {
        if ($organization->screen_token === null) {
            Organization::query()->whereKey($organization->id)->whereNull('screen_token')->toBase()->update(['screen_token' => Str::random(40)]);
            $organization->refresh();
        }

        return route('organizations.screen', $organization->screen_token);
    }

    public function rotate(Organization $organization): void
    {
        Organization::query()->whereKey($organization->id)->toBase()->update(['screen_token' => Str::random(40)]);
    }

    public function find(string $token): ?Organization
    {
        $organization = Organization::query()->where('screen_token', $token)->first();

        return $organization !== null
            && hash_equals((string) $organization->screen_token, $token)
            && $organization->isActive()
            && $organization->type->can(OrgCapability::Appointments) ? $organization : null;
    }

    /**
     * Chambers with a serial today, in a fixed order so a doctor never jumps around the screen.
     *
     * @return list<array<string, mixed>>
     */
    public function rows(Organization $organization): array
    {
        return Cache::remember("org-screen.{$organization->id}.".app()->getLocale(), self::TTL, fn (): array => $this->chambers->of($organization)->loadMissing('doctor.translations')
            ->map(fn (Chamber $chamber): array => [
                'id' => $chamber->id,
                'doctor' => $chamber->doctor->localizedName(),
                'chamber' => $chamber->name,
                ...$this->queue->state($chamber),
            ])
            ->filter(fn (array $row): bool => $row['waiting'] + $row['served'] > 0)
            ->values()
            ->all());
    }
}
