<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Services;

use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Sections\CarriesForward;
use App\Modules\Prescriptions\Sections\PrescriptionSection;
use App\Modules\Prescriptions\Sections\SpecialtyPackSection;
use App\Modules\Prescriptions\Support\RxDefaults;
use Illuminate\Support\Facades\DB;

final class PrescriptionComposer
{
    private readonly array $sections;

    public function __construct(iterable $sections, private readonly SpecialtyPacks $packs)
    {
        $this->sections = [...$sections];
    }

    public function store(Prescription $prescription, array $content): void
    {
        $content = RxDefaults::normalize($content);

        DB::transaction(function () use ($prescription, $content): void {
            foreach ($this->available($prescription, $this->sections) as $section) {
                $section->write($prescription, $content);
            }
        });

        foreach ($this->roots() as $relation) {
            $prescription->unsetRelation($relation);
        }
    }

    public function assemble(Prescription $prescription): array
    {
        $prescription->loadMissing($this->relations());

        return array_reduce(
            $this->available($prescription, $this->sections),
            fn (array $content, PrescriptionSection $section): array => array_replace_recursive($content, $section->read($prescription)),
            RxDefaults::content(),
        );
    }

    public function carried(Prescription $prescription): array
    {
        $sections = $this->available($prescription, array_filter($this->sections, fn (PrescriptionSection $section): bool => $section instanceof CarriesForward));

        $prescription->loadMissing(array_merge(...array_map(fn (PrescriptionSection $section): array => $section->relations(), $sections)));

        $defaults = RxDefaults::content();

        return array_reduce(
            $sections,
            fn (array $content, PrescriptionSection $section): array => array_replace_recursive($content, $section->read($prescription)),
            ['history' => $defaults['history'], 'bodyMetrics' => $defaults['bodyMetrics'], 'gynaeHistory' => $defaults['gynaeHistory']],
        );
    }

    public function relations(): array
    {
        return array_merge(...array_map(fn (PrescriptionSection $section): array => $section->relations(), $this->sections));
    }

    private function available(Prescription $prescription, array $sections): array
    {
        return array_values(array_filter(
            $sections,
            fn (PrescriptionSection $section): bool => ! $section instanceof SpecialtyPackSection
                || $this->packs->enabled($prescription->doctor_id, $section->pack()),
        ));
    }

    private function roots(): array
    {
        return array_values(array_unique(array_map(fn (string $relation): string => explode('.', $relation)[0], $this->relations())));
    }
}
