<?php

use App\Modules\Organizations\Http\Controllers\ApplicationController;
use App\Modules\Organizations\Http\Controllers\AppointmentController;
use App\Modules\Organizations\Http\Controllers\BillingController;
use App\Modules\Organizations\Http\Controllers\CatalogController;
use App\Modules\Organizations\Http\Controllers\ChamberController;
use App\Modules\Organizations\Http\Controllers\DoctorController;
use App\Modules\Organizations\Http\Controllers\DoctorLabReportController;
use App\Modules\Organizations\Http\Controllers\DoctorOrganizationController;
use App\Modules\Organizations\Http\Controllers\JoinController;
use App\Modules\Organizations\Http\Controllers\LabCatalogController;
use App\Modules\Organizations\Http\Controllers\LabController;
use App\Modules\Organizations\Http\Controllers\LabPrintSettingsController;
use App\Modules\Organizations\Http\Controllers\LabReportController;
use App\Modules\Organizations\Http\Controllers\LabTestController;
use App\Modules\Organizations\Http\Controllers\MedicineController;
use App\Modules\Organizations\Http\Controllers\OverviewController;
use App\Modules\Organizations\Http\Controllers\PageController;
use App\Modules\Organizations\Http\Controllers\PatientBillController;
use App\Modules\Organizations\Http\Controllers\QueueController;
use App\Modules\Organizations\Http\Controllers\ReportController;
use App\Modules\Organizations\Http\Controllers\SettingsController;
use App\Modules\Organizations\Http\Controllers\SmsController;
use App\Modules\Organizations\Http\Controllers\SmsSettingsController;
use App\Modules\Organizations\Http\Controllers\StaffController;
use App\Modules\Organizations\Http\Controllers\SwitchController;
use App\Modules\Organizations\Http\Controllers\Web\OrganizationPageController;
use App\Modules\Organizations\Http\Controllers\Web\WaitingRoomScreenController;
use Illuminate\Support\Facades\Route;

Route::localized(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('register/organization', [ApplicationController::class, 'create'])->name('organizations.apply');
        Route::post('register/organization', [ApplicationController::class, 'store'])->middleware('throttle:5,1')->name('organizations.apply.store');
    });
});

Route::localized(function (): void {
    Route::get('organizations', [OrganizationPageController::class, 'index'])->name('organizations.index');
    Route::get('organizations/{organization}', [OrganizationPageController::class, 'show'])->name('organizations.show');
    Route::get('organizations/{organization}/doctors', [OrganizationPageController::class, 'doctors'])->name('organizations.doctors');

    Route::middleware('throttle:120,1,queue')->where(['token' => '[A-Za-z0-9]{40}'])->group(function (): void {
        Route::get('q/all/{token}', [WaitingRoomScreenController::class, 'show'])->name('organizations.screen');
        Route::get('q/all/{token}/state', [WaitingRoomScreenController::class, 'state'])->name('organizations.screen.state');
    });
});

Route::get('join/org/{token}', JoinController::class)->where('token', '[A-Za-z0-9]{40}')->name('organizations.join');

Route::post('org/switch', SwitchController::class)->middleware(['auth', 'role:organization'])->name('org.switch');

Route::middleware(['auth', 'role:organization', 'org', 'inertia'])
    ->prefix('org')
    ->name('org.')
    ->group(function (): void {
        Route::get('/', OverviewController::class)->name('index');

        Route::get('doctors', [DoctorController::class, 'index'])->name('doctors.index');
        Route::get('reports', ReportController::class)->middleware('org.can:reports.view')->name('reports.index');

        Route::middleware('org.can:doctors.manage')->group(function (): void {
            Route::post('doctors', [DoctorController::class, 'store'])->middleware('throttle:20,1')->name('doctors.store');
            Route::post('doctors/invitations', [DoctorController::class, 'invite'])->middleware('throttle:30,1')->name('doctors.invite');
            Route::post('doctors/invitations/{id}/resend', [DoctorController::class, 'resend'])->whereNumber('id')->middleware('throttle:10,1')->name('doctors.resend');
            Route::delete('doctors/invitations/{id}', [DoctorController::class, 'cancel'])->whereNumber('id')->name('doctors.cancel');
            Route::delete('doctors/{id}', [DoctorController::class, 'remove'])->whereNumber('id')->name('doctors.remove');
        });

        Route::middleware(['org.capability:appointments', 'org.can:doctors.manage'])->prefix('doctors/{membershipId}/chambers')->whereNumber(['membershipId', 'id'])->name('doctors.chambers.')->group(function (): void {
            Route::get('/', [ChamberController::class, 'index'])->name('index');
            Route::post('/', [ChamberController::class, 'store'])->name('store');
            Route::put('{id}', [ChamberController::class, 'update'])->name('update');
            Route::patch('{id}/active', [ChamberController::class, 'active'])->name('active');
            Route::delete('{id}', [ChamberController::class, 'destroy'])->name('destroy');
        });

        Route::middleware(['org.capability:sms', 'org.can:sms.manage'])->prefix('sms')->name('sms.')->group(function (): void {
            Route::get('/', [SmsController::class, 'overview'])->name('index');
            Route::get('logs', [SmsController::class, 'logs'])->name('logs');
            Route::get('send', [SmsController::class, 'compose'])->name('compose');
            Route::post('send', [SmsController::class, 'send'])->name('send');
            Route::get('buy', [SmsController::class, 'buy'])->name('buy');
            Route::post('buy', [SmsController::class, 'purchase'])->name('purchase');
            Route::post('buy/online', [SmsController::class, 'purchaseOnline'])->middleware('throttle:10,1')->name('purchase.online');

            Route::prefix('settings')->name('settings.')->group(function (): void {
                Route::get('/', [SmsSettingsController::class, 'edit'])->name('edit');
                Route::put('/', [SmsSettingsController::class, 'update'])->name('update');
                Route::patch('switches', [SmsSettingsController::class, 'switches'])->name('switches');
                Route::put('templates/{kind}', [SmsSettingsController::class, 'template'])->name('template');
                Route::post('custom', [SmsSettingsController::class, 'storeCustom'])->name('custom.store');
                Route::put('custom/{id}', [SmsSettingsController::class, 'updateCustom'])->whereNumber('id')->name('custom.update');
                Route::delete('custom/{id}', [SmsSettingsController::class, 'destroyCustom'])->whereNumber('id')->name('custom.destroy');
            });
        });

        Route::middleware('org.capability:appointments')->prefix('appointments')->name('appointments.')->group(function (): void {
            Route::get('/', [AppointmentController::class, 'index'])->middleware('org.can:appointments.view')->name('index');

            Route::middleware('org.can:appointments.manage')->group(function (): void {
                Route::post('/', [AppointmentController::class, 'store'])->name('store');
                Route::get('{id}/edit', [AppointmentController::class, 'edit'])->whereNumber('id')->name('edit');
                Route::put('{id}', [AppointmentController::class, 'update'])->whereNumber('id')->name('update');
            });

            Route::patch('{id}/status', [AppointmentController::class, 'status'])->whereNumber('id')->middleware('org.can:appointments.view')->name('status');

            Route::middleware('org.can:appointments.status')->prefix('queue')->whereNumber(['chamber', 'appointment'])->name('queue.')->group(function (): void {
                Route::get('/', [QueueController::class, 'index'])->name('index');
                Route::post('screen', [QueueController::class, 'screen'])->name('screen');
                Route::post('{chamber}/next', [QueueController::class, 'next'])->name('next');
                Route::post('{chamber}/call/{appointment}', [QueueController::class, 'call'])->name('call');
                Route::post('{chamber}/recall', [QueueController::class, 'recall'])->name('recall');
                Route::post('{chamber}/token', [QueueController::class, 'token'])->name('token');
            });
        });

        Route::get('day-closing', [PatientBillController::class, 'closing'])->middleware('org.capability:patient_bills')->name('closing');

        Route::middleware('org.capability:patient_bills')->prefix('bills')->whereNumber('id')->name('bills.')->group(function (): void {
            Route::middleware('org.can:bills.manage')->group(function (): void {
                Route::get('/', [PatientBillController::class, 'index'])->name('index');
                Route::get('new', [PatientBillController::class, 'create'])->name('create');
                Route::get('patients', [PatientBillController::class, 'patients'])->middleware('org.capability:pathology')->name('patients');
                Route::post('/', [PatientBillController::class, 'store'])->name('store');
                Route::get('{id}', [PatientBillController::class, 'show'])->name('show');
                Route::get('{id}/receipt', [PatientBillController::class, 'receipt'])->name('receipt');
                Route::post('{id}/payments', [PatientBillController::class, 'pay'])->name('pay');
            });

            Route::middleware('org.can:bills.adjust')->group(function (): void {
                Route::post('{id}/refunds', [PatientBillController::class, 'refund'])->name('refund');
                Route::post('{id}/discount', [PatientBillController::class, 'discount'])->name('discount');
                Route::post('{id}/cancel', [PatientBillController::class, 'cancel'])->name('cancel');
            });
        });

        Route::middleware('org.capability:lab')->prefix('lab')->whereNumber('id')->name('lab.')->group(function (): void {
            Route::middleware('org.can:lab.manage')->group(function (): void {
                Route::get('/', [LabController::class, 'index'])->name('index');
                Route::patch('{id}/status', [LabController::class, 'status'])->name('status');
                Route::post('{id}/report', [LabController::class, 'upload'])->name('report.store');
                Route::get('{id}/report', [LabController::class, 'report'])->name('report');
            });

            Route::middleware('org.can:lab.prices')->prefix('tests')->name('tests.')->group(function (): void {
                Route::get('/', [LabTestController::class, 'index'])->name('index');
                Route::get('names', [LabTestController::class, 'names'])->name('names');
                Route::post('/', [LabTestController::class, 'store'])->name('store');
                Route::put('{id}', [LabTestController::class, 'update'])->name('update');
            });

            Route::middleware('org.capability:pathology')->group(function (): void {
                Route::middleware('org.can:lab.manage')->group(function (): void {
                    Route::get('bills/{id}', [LabReportController::class, 'bill'])->name('bill');
                    Route::post('bills/{id}/collect', [LabReportController::class, 'collect'])->name('bill.collect');
                    Route::get('bills/{id}/print', [LabReportController::class, 'printBill'])->name('bill.print');
                    Route::get('{id}/results', [LabReportController::class, 'edit'])->name('results');
                    Route::put('{id}/results', [LabReportController::class, 'save'])->name('results.save');
                    Route::delete('{id}/results', [LabReportController::class, 'discard'])->name('results.discard');
                    Route::get('{id}/print', [LabReportController::class, 'print'])->name('print');
                });

                Route::middleware('org.can:lab.verify')->group(function (): void {
                    Route::post('{id}/results/return', [LabReportController::class, 'sendBack'])->name('results.return');
                    Route::post('{id}/results/correct', [LabReportController::class, 'correct'])->name('results.correct');
                });

                Route::middleware('org.can:lab.prices')->prefix('setup')->name('setup.')->group(function (): void {
                    Route::get('tests/new', [LabCatalogController::class, 'create'])->name('tests.create');
                    Route::post('tests', [LabCatalogController::class, 'store'])->name('tests.store');
                    Route::get('tests/{id}', [LabCatalogController::class, 'edit'])->name('tests.edit');
                    Route::put('tests/{id}', [LabCatalogController::class, 'update'])->name('tests.update');
                    Route::get('library', [LabCatalogController::class, 'library'])->name('library');
                    Route::post('library', [LabCatalogController::class, 'adopt'])->name('library.adopt');
                    Route::get('packages', [LabCatalogController::class, 'packages'])->name('packages');
                    Route::post('packages', [LabCatalogController::class, 'savePackage'])->name('packages.store');
                    Route::put('packages/{id}', [LabCatalogController::class, 'savePackage'])->name('packages.update');
                    Route::get('accessories', [LabCatalogController::class, 'accessories'])->name('accessories');
                    Route::post('accessories', [LabCatalogController::class, 'saveAccessory'])->name('accessories.store');
                    Route::put('accessories/{id}', [LabCatalogController::class, 'saveAccessory'])->name('accessories.update');
                    Route::get('print', [LabPrintSettingsController::class, 'edit'])->name('print');
                    Route::put('print', [LabPrintSettingsController::class, 'update'])->name('print.update');
                    Route::post('signatories', [LabPrintSettingsController::class, 'saveSignatory'])->middleware('throttle:30,1')->name('signatories.store');
                    Route::post('signatories/{id}', [LabPrintSettingsController::class, 'saveSignatory'])->middleware('throttle:30,1')->name('signatories.update');
                });
            });
        });

        Route::patch('doctors/{id}/seat', [DoctorController::class, 'seat'])->whereNumber('id')->middleware(['org.capability:seats', 'org.can:seats.manage'])->name('doctors.seat');

        Route::middleware(['org.capability:seats', 'org.can:billing.manage'])->prefix('billing')->name('billing.')->group(function (): void {
            Route::get('/', [BillingController::class, 'index'])->name('index');
            Route::get('quote', [BillingController::class, 'quote'])->name('quote');
            Route::post('/', [BillingController::class, 'store'])->middleware('throttle:10,1')->name('store');
            Route::post('online', [BillingController::class, 'online'])->middleware('throttle:10,1')->name('online');
        });

        Route::middleware('org.capability:medicines')->prefix('medicines')->name('medicines.')->group(function (): void {
            Route::get('/', [MedicineController::class, 'index'])->name('index');

            Route::middleware('org.can:medicines.manage')->group(function (): void {
                Route::post('/', [MedicineController::class, 'store'])->name('store');
                Route::put('{id}', [MedicineController::class, 'update'])->whereNumber('id')->name('update');
                Route::patch('{id}/active', [MedicineController::class, 'active'])->whereNumber('id')->name('active');
                Route::delete('{id}', [MedicineController::class, 'destroy'])->whereNumber('id')->name('destroy');
                Route::get('generics', [MedicineController::class, 'generics'])->name('generics');
                Route::post('import/preview', [MedicineController::class, 'preview'])->middleware('throttle:20,1')->name('import.preview');
                Route::post('import', [MedicineController::class, 'import'])->middleware('throttle:10,1')->name('import');
            });
        });

        Route::middleware('org.capability:terms')->prefix('catalog')->name('catalog.')->group(function (): void {
            Route::get('{kind?}', [CatalogController::class, 'index'])->name('index');

            Route::middleware('org.can:catalog.manage')->group(function (): void {
                Route::post('{kind}', [CatalogController::class, 'store'])->name('store');
                Route::put('{kind}/{id}', [CatalogController::class, 'update'])->whereNumber('id')->name('update');
                Route::delete('{kind}/{id}', [CatalogController::class, 'destroy'])->whereNumber('id')->name('destroy');
            });
        });

        Route::middleware(['org.capability:landing_page', 'org.can:page.edit'])->prefix('page')->name('page.')->group(function (): void {
            Route::get('/', [PageController::class, 'edit'])->name('edit');
            Route::put('/', [PageController::class, 'update'])->name('update');
            Route::patch('publish', [PageController::class, 'publish'])->name('publish');
            Route::post('images/{kind}', [PageController::class, 'image'])->whereIn('kind', ['cover', 'logo', 'gallery'])->middleware('throttle:30,1')->name('image');
            Route::delete('gallery/{index}', [PageController::class, 'removePhoto'])->whereNumber('index')->name('gallery.remove');
        });

        Route::middleware('org.can:staff.manage')->group(function (): void {
            Route::get('staff', [StaffController::class, 'index'])->name('staff.index');
            Route::post('staff', [StaffController::class, 'store'])->name('staff.store');
            Route::patch('staff/{id}', [StaffController::class, 'update'])->whereNumber('id')->name('staff.update');
            Route::delete('staff/{id}', [StaffController::class, 'destroy'])->whereNumber('id')->name('staff.destroy');
        });

        Route::middleware('org.can:profile.edit')->group(function (): void {
            Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
            Route::put('settings/letterhead', [SettingsController::class, 'letterhead'])->name('settings.letterhead');
        });
    });

Route::middleware(['auth', 'role:doctor', 'contacts.verified', 'inertia'])
    ->prefix('dashboard/lab-reports')
    ->name('dashboard.lab-reports.')
    ->group(function (): void {
        Route::get('/', [DoctorLabReportController::class, 'index'])->name('index');
        Route::get('{id}', [DoctorLabReportController::class, 'show'])->whereNumber('id')->name('show');
    });

Route::middleware(['auth', 'role:doctor', 'contacts.verified', 'inertia'])
    ->prefix('dashboard/organizations')
    ->name('dashboard.organizations.')
    ->group(function (): void {
        Route::get('/', [DoctorOrganizationController::class, 'index'])->name('index');
        Route::post('invitations/{id}/accept', [DoctorOrganizationController::class, 'accept'])->whereNumber('id')->name('accept');
        Route::post('invitations/{id}/decline', [DoctorOrganizationController::class, 'decline'])->whereNumber('id')->name('decline');
        Route::put('{organizationId}', [DoctorOrganizationController::class, 'preferences'])->whereNumber('organizationId')->name('preferences');
        Route::put('{organizationId}/letterhead', [DoctorOrganizationController::class, 'letterhead'])->whereNumber('organizationId')->name('letterhead');
        Route::delete('{organizationId}', [DoctorOrganizationController::class, 'leave'])->whereNumber('organizationId')->name('leave');
    });
