<?php

declare(strict_types=1);

namespace App\Modules\Ai\Assistant\Tools;

use App\Modules\Doctors\Services\DoctorDirectoryService;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Opens a page of the site in the patient's current tab. Only internal pages can be built.
 */
final readonly class NavigateTool implements AssistantTool
{
    public const array PAGES = ['doctor_profile', 'booking', 'specialty', 'area', 'doctors', 'home'];

    public function __construct(private DoctorDirectoryService $directory, private CatalogResolver $resolver) {}

    public function name(): string
    {
        return 'navigate';
    }

    public function description(): string
    {
        return 'Open a page on Docora for the patient in this same tab: a doctor profile, the booking page, a specialty list, an area list or the doctors search. Use it when the patient asks to open, see or book.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'page' => ['type' => 'string', 'enum' => self::PAGES, 'description' => 'Which page to open.'],
                'slug' => ['type' => 'string', 'description' => 'Doctor slug for doctor_profile and booking.'],
                'specialty' => ['type' => 'string', 'description' => 'Specialty name or slug for specialty and doctors.'],
                'location' => ['type' => 'string', 'description' => 'Area or city for area and doctors.'],
                'chamber_id' => ['type' => 'integer', 'description' => 'Optional chamber for booking.'],
            ],
            'required' => ['page'],
        ];
    }

    public function handle(array $arguments, ToolContext $context): ToolResult
    {
        $page = (string) ($arguments['page'] ?? '');
        $url = null;
        $label = '';

        if (in_array($page, ['doctor_profile', 'booking'], true)) {
            try {
                $doctor = $this->directory->profile((string) ($arguments['slug'] ?? ''));
            } catch (ModelNotFoundException) {
                return ToolResult::error('doctor_not_found', 'No published doctor has that slug.');
            }

            if ($page === 'booking' && $doctor->accepts_appointments) {
                $url = locale_route('doctors.book', ['doctor' => $doctor->slug]);
                $url .= isset($arguments['chamber_id']) ? '?chamber='.(int) $arguments['chamber_id'] : '';
                $label = $doctor->name;
            } else {
                $url = $doctor->url;
                $label = $doctor->name;
            }
        } elseif ($page === 'specialty') {
            $specialty = $this->resolver->specialty((string) ($arguments['specialty'] ?? ''));

            if ($specialty === null) {
                return ToolResult::error('specialty_not_found', 'Unknown specialty.');
            }

            $url = locale_route('specialties.show', ['specialty' => $specialty->slug]);
            $label = $specialty->name;
        } elseif ($page === 'area') {
            $place = $this->resolver->location((string) ($arguments['location'] ?? ''));

            if ($place === null) {
                return ToolResult::error('location_not_found', 'Unknown area or city.');
            }

            $url = locale_route('doctors.index', [$place['type'] === 'area' ? 'area' : 'city' => $place['slug']]);
            $label = $place['name'];
        } elseif ($page === 'doctors') {
            $query = [];

            if (($specialty = $this->resolver->specialty((string) ($arguments['specialty'] ?? ''))) !== null) {
                $query['specialty'] = $specialty->slug;
            }

            if (($place = $this->resolver->location((string) ($arguments['location'] ?? ''))) !== null) {
                $query[$place['type'] === 'area' ? 'area' : 'city'] = $place['slug'];
            }

            $url = locale_route('doctors.index', $query);
            $label = $specialty->name ?? $place['name'] ?? 'Doctors';
        } elseif ($page === 'home') {
            $url = locale_route('home');
            $label = 'Home';
        } else {
            return ToolResult::error('unknown_page', 'Choose one of: '.implode(', ', self::PAGES).'.');
        }

        return new ToolResult(
            ['opened' => $page, 'url' => $url, 'note' => 'The page is opening in the patient\'s current tab. Say so briefly.'],
            actions: [['type' => 'navigate', 'url' => $url, 'label' => $label, 'page' => $page]],
        );
    }
}
