<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions;

use App\Modules\Prescriptions\Console\SendFollowUpRemindersCommand;
use App\Modules\Prescriptions\Sections\AdvicesSection;
use App\Modules\Prescriptions\Sections\BodyMetricsSection;
use App\Modules\Prescriptions\Sections\BreastExaminationSection;
use App\Modules\Prescriptions\Sections\ComplaintsSection;
use App\Modules\Prescriptions\Sections\CustomSection;
use App\Modules\Prescriptions\Sections\DiagnosesSection;
use App\Modules\Prescriptions\Sections\ExaminationsSection;
use App\Modules\Prescriptions\Sections\FollowUpSection;
use App\Modules\Prescriptions\Sections\GynaeExaminationSection;
use App\Modules\Prescriptions\Sections\GynecologyHistorySection;
use App\Modules\Prescriptions\Sections\HistoryAllergiesSection;
use App\Modules\Prescriptions\Sections\HistoryConditionsSection;
use App\Modules\Prescriptions\Sections\HistoryFamilySection;
use App\Modules\Prescriptions\Sections\HistoryInvestigationsSection;
use App\Modules\Prescriptions\Sections\HistoryLifestylesSection;
use App\Modules\Prescriptions\Sections\HistoryMedicationsSection;
use App\Modules\Prescriptions\Sections\HistorySurgeriesSection;
use App\Modules\Prescriptions\Sections\InvestigationsSection;
use App\Modules\Prescriptions\Sections\MedicinesSection;
use App\Modules\Prescriptions\Sections\ObservationsSection;
use App\Modules\Prescriptions\Sections\ReferralsSection;
use App\Modules\Prescriptions\Sections\SpecialNoteSection;
use App\Modules\Prescriptions\Sections\VitalsSection;
use App\Modules\Prescriptions\Services\PrescriptionComposer;
use App\Modules\Prescriptions\Services\SpecialtyPacks;
use App\Support\Modules\ModuleServiceProvider;

final class PrescriptionsServiceProvider extends ModuleServiceProvider
{
    private const array SECTIONS = [
        ComplaintsSection::class,
        HistoryConditionsSection::class,
        HistoryMedicationsSection::class,
        HistoryInvestigationsSection::class,
        HistoryFamilySection::class,
        HistoryLifestylesSection::class,
        HistorySurgeriesSection::class,
        HistoryAllergiesSection::class,
        GynecologyHistorySection::class,
        GynaeExaminationSection::class,
        BreastExaminationSection::class,
        VitalsSection::class,
        BodyMetricsSection::class,
        ObservationsSection::class,
        ExaminationsSection::class,
        DiagnosesSection::class,
        InvestigationsSection::class,
        MedicinesSection::class,
        AdvicesSection::class,
        FollowUpSection::class,
        ReferralsSection::class,
        SpecialNoteSection::class,
        CustomSection::class,
    ];

    protected function module(): string
    {
        return 'Prescriptions';
    }

    public function register(): void
    {
        $this->app->tag(self::SECTIONS, 'prescription.sections');

        $this->app->singleton(PrescriptionComposer::class, fn ($app): PrescriptionComposer => new PrescriptionComposer($app->tagged('prescription.sections'), $app->make(SpecialtyPacks::class)));
    }

    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([SendFollowUpRemindersCommand::class]);
        }
    }
}
