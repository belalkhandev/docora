<?php

namespace App\Modules\Ai\Assistant\Tools;

use App\Modules\Doctors\Services\DoctorDirectoryService;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class GetDoctorTool implements AssistantTool
{
    public function __construct(private DoctorDirectoryService $directory) {}

    public function name(): string
    {
        return 'get_doctor';
    }

    public function description(): string
    {
        return 'Get the full public profile of one doctor: qualifications, languages, services, chambers with address, fee and weekly schedule.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => ['slug' => ['type' => 'string', 'description' => 'The doctor slug returned by search_doctors.']],
            'required' => ['slug'],
        ];
    }

    public function handle(array $arguments, ToolContext $context): ToolResult
    {
        try {
            $doctor = $this->directory->profile((string) ($arguments['slug'] ?? ''));
        } catch (ModelNotFoundException) {
            return ToolResult::error('doctor_not_found', 'No published doctor has that slug. Use search_doctors first.');
        }

        $chambers = array_map(fn ($chamber): array => [
            'id' => $chamber->id,
            'name' => $chamber->name,
            'address' => trim("{$chamber->address}, {$chamber->area?->name}, {$chamber->area?->city}", ', '),
            'fee' => $chamber->fee === null ? null : ui_currency($chamber->fee, $doctor->currency),
            'phone' => $chamber->phone,
            'open_days' => collect($chamber->schedule)->where('is_open', true)->map(
                fn (array $day): string => ucfirst((string) $day['day']).' '.ui_time($day['opens_at']).' – '.ui_time($day['closes_at']),
            )->values()->all(),
            'hours_note' => $chamber->hours_note,
        ], $doctor->chambers);
        $years = $doctor->is_claimed || $doctor->years_of_experience > 0 ? $doctor->years_of_experience : null;
        $rating = $doctor->is_claimed ? $doctor->rating : null;

        $summary = [
            'slug' => $doctor->slug,
            'name' => $doctor->name,
            'specialty' => $doctor->specialtyNames(),
            'degrees' => $doctor->degrees,
            'headline' => $doctor->headline,
            'experience_years' => $years,
            'rating' => $rating,
            'reviews' => $doctor->reviews_count,
            'languages' => $doctor->languages,
            'services' => array_slice($doctor->services, 0, 8),
            'chambers' => $chambers,
            'run_by_doctor' => $doctor->is_claimed,
            'profile_url' => $doctor->url,
        ];

        $open = $doctor->accepts_appointments && collect($chambers)->contains(fn (array $chamber): bool => $chamber['open_days'] !== []);
        $card = [
            'slug' => $doctor->slug,
            'name' => $doctor->name,
            'specialty' => $doctor->specialtyNames(),
            'degrees' => $doctor->degrees,
            'rating' => $rating,
            'reviews' => $doctor->reviews_count,
            'experience_years' => $years,
            'fee' => $doctor->min_fee !== null ? ui_currency($doctor->min_fee, $doctor->currency) : null,
            'areas' => collect($doctor->chambers)->map(fn ($chamber): ?string => $chamber->area ? "{$chamber->area->name}, {$chamber->area->city}" : null)->filter()->unique()->values()->all(),
            'visiting_hours' => $chambers[0]['open_days'] ?? [],
            'distance_km' => null,
            'photo_url' => $doctor->photo_url,
            'profile_url' => $doctor->url,
            'run_by_doctor' => $doctor->is_claimed,
            'call_phone' => $doctor->is_claimed ? null : collect($doctor->chambers)->pluck('phone')->filter()->first(),
            'accepting_appointments' => $open,
            'booking_url' => $open ? locale_route('doctors.book', ['doctor' => $doctor->slug]) : null,
        ];

        return new ToolResult($summary, cards: [$card]);
    }
}
