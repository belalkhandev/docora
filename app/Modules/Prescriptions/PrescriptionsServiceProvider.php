<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions;

use App\Modules\Prescriptions\Console\SendFollowUpRemindersCommand;
use App\Modules\Prescriptions\Sections\AdvicesSection;
use App\Modules\Prescriptions\Sections\ComplaintsSection;
use App\Modules\Prescriptions\Sections\CustomSection;
use App\Modules\Prescriptions\Sections\DiagnosesSection;
use App\Modules\Prescriptions\Sections\ExaminationsSection;
use App\Modules\Prescriptions\Sections\FollowUpSection;
use App\Modules\Prescriptions\Sections\HistorySection;
use App\Modules\Prescriptions\Sections\InvestigationsSection;
use App\Modules\Prescriptions\Sections\MedicinesSection;
use App\Modules\Prescriptions\Sections\VitalsSection;
use App\Modules\Prescriptions\Services\PrescriptionComposer;
use App\Support\Modules\ModuleServiceProvider;

final class PrescriptionsServiceProvider extends ModuleServiceProvider
{
    private const array SECTIONS = [
        ComplaintsSection::class,
        HistorySection::class,
        VitalsSection::class,
        ExaminationsSection::class,
        DiagnosesSection::class,
        InvestigationsSection::class,
        MedicinesSection::class,
        AdvicesSection::class,
        FollowUpSection::class,
        CustomSection::class,
    ];

    protected function module(): string
    {
        return 'Prescriptions';
    }

    public function register(): void
    {
        $this->app->tag(self::SECTIONS, 'prescription.sections');

        $this->app->singleton(PrescriptionComposer::class, fn ($app): PrescriptionComposer => new PrescriptionComposer($app->tagged('prescription.sections')));
    }

    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([SendFollowUpRemindersCommand::class]);
        }
    }
}
