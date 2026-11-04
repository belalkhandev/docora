<?php

declare(strict_types=1);

namespace App\Modules\Ai\Services;

use App\Modules\Ai\Data\SymptomInputData;
use App\Modules\Ai\Data\SymptomSuggestionData;
use App\Modules\Catalog\Data\SpecialtyData;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Doctors\Data\DoctorSearchData;
use App\Modules\Doctors\Services\DoctorDirectoryService;

final readonly class SymptomTriageService
{
    public function __construct(
        private ClaudeTriageEngine $claude,
        private RuleBasedTriageEngine $rules,
        private DoctorDirectoryService $doctors,
    ) {}

    public function suggest(SymptomInputData $input): SymptomSuggestionData
    {
        $names = Specialty::query()->orderBy('name')->pluck('name')->all();
        $result = $this->claude->triage($input->symptoms, $names) ?? $this->rules->triage($input->symptoms, $names);

        $specialty = Specialty::query()->where('name', $result->specialty)->firstOrFail();

        $doctors = $this->doctors->search(new DoctorSearchData(specialty: $specialty->slug, near: $input->near, per_page: 4))->items();

        return new SymptomSuggestionData(
            specialty: SpecialtyData::fromModel($specialty),
            summary: $result->summary,
            urgency: $result->urgency,
            advice: $result->advice,
            doctors: $doctors,
            source: $result->source,
        );
    }
}
