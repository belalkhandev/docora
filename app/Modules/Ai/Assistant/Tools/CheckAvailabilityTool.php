<?php

namespace App\Modules\Ai\Assistant\Tools;

use App\Modules\Appointments\Services\AppointmentService;
use App\Modules\Doctors\Services\DoctorDirectoryService;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class CheckAvailabilityTool implements AssistantTool
{
    public function __construct(private DoctorDirectoryService $directory, private AppointmentService $appointments) {}

    public function name(): string
    {
        return 'check_availability';
    }

    public function description(): string
    {
        return 'Check whether a doctor is open for online appointments and on which upcoming dates a serial is still available, per chamber. Call this before offering to book.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => ['slug' => ['type' => 'string', 'description' => 'The doctor slug.']],
            'required' => ['slug'],
        ];
    }

    public function handle(array $arguments, ToolContext $context): ToolResult
    {
        try {
            $doctor = $this->directory->profile((string) ($arguments['slug'] ?? ''));
        } catch (ModelNotFoundException) {
            return ToolResult::error('doctor_not_found', 'No published doctor has that slug.');
        }

        if (! $doctor->is_claimed) {
            return new ToolResult([
                'doctor' => $doctor->name,
                'slug' => $doctor->slug,
                'open_for_appointments' => false,
                'chambers' => array_map(fn ($chamber): array => [
                    'name' => $chamber->name,
                    'area' => $chamber->area?->name,
                    'phone' => $chamber->phone,
                ], $doctor->chambers),
                'note' => 'This doctor does not run their Docora profile, so nothing can be booked online. Tell the patient to call the chamber and give the phone number if there is one.',
            ]);
        }

        if (! $doctor->accepts_appointments) {
            return new ToolResult([
                'doctor' => $doctor->name,
                'slug' => $doctor->slug,
                'open_for_appointments' => false,
                'chambers' => [],
                'note' => 'This doctor is not taking online appointments right now. Share the profile page or offer another doctor.',
            ]);
        }

        $chambers = [];

        foreach ($doctor->chambers as $chamber) {
            $dates = collect($this->appointments->availability($chamber->id))->where('full', false)->pluck('date')->take(5)->values()->all();

            $chambers[] = [
                'chamber_id' => $chamber->id,
                'name' => $chamber->name,
                'area' => $chamber->area?->name,
                'fee' => $chamber->fee === null ? null : ui_currency($chamber->fee, $doctor->currency),
                'available_dates' => $dates,
                'booking_url' => $dates === [] ? null : locale_route('doctors.book', ['doctor' => $doctor->slug]).'?chamber='.$chamber->id,
            ];
        }

        $bookable = collect($chambers)->contains(fn (array $chamber): bool => $chamber['available_dates'] !== []);

        return new ToolResult([
            'doctor' => $doctor->name,
            'slug' => $doctor->slug,
            'open_for_appointments' => $bookable,
            'chambers' => $chambers,
            'note' => $bookable ? 'Offer the booking link; the patient confirms details on the booking page.' : 'No serial is open right now. Offer another doctor or the profile page.',
        ]);
    }
}
