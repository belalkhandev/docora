<?php

use App\Modules\Admin\Http\Controllers\AiSettingsController;
use App\Modules\Admin\Http\Controllers\CampaignController;
use App\Modules\Admin\Http\Controllers\CatalogController;
use App\Modules\Admin\Http\Controllers\CatalogTermController;
use App\Modules\Admin\Http\Controllers\ClaimController;
use App\Modules\Admin\Http\Controllers\DashboardController;
use App\Modules\Admin\Http\Controllers\DoctorController;
use App\Modules\Admin\Http\Controllers\GenericController;
use App\Modules\Admin\Http\Controllers\HospitalController;
use App\Modules\Admin\Http\Controllers\ImpersonationController;
use App\Modules\Admin\Http\Controllers\InvoiceController;
use App\Modules\Admin\Http\Controllers\MedicineController;
use App\Modules\Admin\Http\Controllers\ModerationController;
use App\Modules\Admin\Http\Controllers\OrganizationController;
use App\Modules\Admin\Http\Controllers\OrgInvoiceController;
use App\Modules\Admin\Http\Controllers\OrgPricingController;
use App\Modules\Admin\Http\Controllers\PricingController;
use App\Modules\Admin\Http\Controllers\SmsBillingController;
use App\Modules\Admin\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin', 'inertia'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', DashboardController::class)->name('index');

    Route::get('doctors', [DoctorController::class, 'index'])->name('doctors.index');
    Route::get('doctors/{id}/edit', [DoctorController::class, 'edit'])->whereNumber('id')->name('doctors.edit');
    Route::put('doctors/{id}', [DoctorController::class, 'update'])->whereNumber('id')->name('doctors.update');
    Route::get('doctors/{id}/bmdc-certificate', [DoctorController::class, 'bmdcCertificate'])->whereNumber('id')->name('doctors.bmdc-certificate');
    Route::post('doctors/{id}/photo', [DoctorController::class, 'photo'])->whereNumber('id')->name('doctors.photo');
    Route::post('doctors/{id}/chambers', [DoctorController::class, 'storeChamber'])->whereNumber('id')->name('doctors.chambers.store');
    Route::put('doctors/{id}/chambers/{chamber}', [DoctorController::class, 'updateChamber'])->whereNumber(['id', 'chamber'])->name('doctors.chambers.update');
    Route::patch('doctors/{id}/chambers/{chamber}/active', [DoctorController::class, 'activeChamber'])->whereNumber(['id', 'chamber'])->name('doctors.chambers.active');
    Route::delete('doctors/{id}/chambers/{chamber}', [DoctorController::class, 'destroyChamber'])->whereNumber(['id', 'chamber'])->name('doctors.chambers.destroy');
    Route::patch('doctors/{id}/status', [DoctorController::class, 'status'])->whereNumber('id')->name('doctors.status');
    Route::patch('doctors/{id}/listed', [DoctorController::class, 'listed'])->whereNumber('id')->name('doctors.listed');

    Route::get('claims', [ClaimController::class, 'index'])->name('claims.index');
    Route::put('claims/settings', [ClaimController::class, 'settings'])->name('claims.settings');
    Route::get('claims/{id}/certificate', [ClaimController::class, 'certificate'])->whereNumber('id')->name('claims.certificate');
    Route::patch('claims/{id}', [ClaimController::class, 'review'])->whereNumber('id')->name('claims.review');

    Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::patch('invoices/{id}', [InvoiceController::class, 'review'])->whereNumber('id')->name('invoices.review');
    Route::get('invoices/{id}/attachment', [InvoiceController::class, 'attachment'])->whereNumber('id')->name('invoices.attachment');

    Route::get('pricing', [PricingController::class, 'index'])->name('pricing.index');
    Route::put('pricing', [PricingController::class, 'update'])->name('pricing.update');
    Route::get('campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::post('campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
    Route::put('campaigns/{id}', [CampaignController::class, 'update'])->whereNumber('id')->name('campaigns.update');
    Route::patch('campaigns/{id}/active', [CampaignController::class, 'active'])->whereNumber('id')->name('campaigns.active');
    Route::delete('campaigns/{id}', [CampaignController::class, 'destroy'])->whereNumber('id')->name('campaigns.destroy');

    Route::get('reviews', [ModerationController::class, 'reviews'])->name('reviews.index');
    Route::patch('reviews/{id}', [ModerationController::class, 'review'])->whereNumber('id')->name('reviews.update');
    Route::get('articles', [ModerationController::class, 'articles'])->name('articles.index');
    Route::patch('articles/{id}', [ModerationController::class, 'article'])->whereNumber('id')->name('articles.update');

    Route::get('specialties', [CatalogController::class, 'index'])->name('specialties.index');
    Route::post('specialties', [CatalogController::class, 'store'])->name('specialties.store');
    Route::put('specialties/{id}', [CatalogController::class, 'update'])->whereNumber('id')->name('specialties.update');
    Route::delete('specialties/{id}', [CatalogController::class, 'destroy'])->whereNumber('id')->name('specialties.destroy');

    Route::get('medicines', [MedicineController::class, 'index'])->name('medicines.index');
    Route::post('medicines', [MedicineController::class, 'store'])->name('medicines.store');
    Route::get('medicines/generics', [MedicineController::class, 'generics'])->name('medicines.generics');
    Route::put('medicines/{id}', [MedicineController::class, 'update'])->whereNumber('id')->name('medicines.update');
    Route::patch('medicines/{id}/active', [MedicineController::class, 'active'])->whereNumber('id')->name('medicines.active');
    Route::post('medicines/{id}/everyone', [MedicineController::class, 'openToEveryone'])->whereNumber('id')->name('medicines.everyone');
    Route::delete('medicines/{id}', [MedicineController::class, 'destroy'])->whereNumber('id')->name('medicines.destroy');

    Route::get('generics', [GenericController::class, 'index'])->name('generics.index');
    Route::post('generics', [GenericController::class, 'store'])->name('generics.store');
    Route::put('generics/{id}', [GenericController::class, 'update'])->whereNumber('id')->name('generics.update');
    Route::delete('generics/{id}', [GenericController::class, 'destroy'])->whereNumber('id')->name('generics.destroy');

    Route::get('catalog/{kind?}', [CatalogTermController::class, 'index'])->name('catalog.index');
    Route::post('catalog/{kind}', [CatalogTermController::class, 'store'])->name('catalog.store');
    Route::put('catalog/{kind}/{id}', [CatalogTermController::class, 'update'])->whereNumber('id')->name('catalog.update');
    Route::post('catalog/{kind}/{id}/everyone', [CatalogTermController::class, 'openToEveryone'])->whereNumber('id')->name('catalog.everyone');
    Route::delete('catalog/{kind}/{id}', [CatalogTermController::class, 'destroy'])->whereNumber('id')->name('catalog.destroy');

    Route::get('hospitals', [HospitalController::class, 'index'])->name('hospitals.index');
    Route::get('hospitals/new', [HospitalController::class, 'create'])->name('hospitals.create');
    Route::post('hospitals', [HospitalController::class, 'store'])->name('hospitals.store');
    Route::get('hospitals/{id}/edit', [HospitalController::class, 'edit'])->whereNumber('id')->name('hospitals.edit');
    Route::put('hospitals/{id}', [HospitalController::class, 'update'])->whereNumber('id')->name('hospitals.update');
    Route::delete('hospitals/{id}', [HospitalController::class, 'destroy'])->whereNumber('id')->name('hospitals.destroy');

    Route::get('organizations', [OrganizationController::class, 'index'])->name('organizations.index');
    Route::get('organizations/new', [OrganizationController::class, 'create'])->name('organizations.create');
    Route::post('organizations', [OrganizationController::class, 'store'])->name('organizations.store');
    Route::patch('organizations/{id}/status', [OrganizationController::class, 'status'])->whereNumber('id')->name('organizations.status');
    Route::patch('organizations/{id}/unpublish', [OrganizationController::class, 'unpublish'])->whereNumber('id')->name('organizations.unpublish');
    Route::patch('organizations/{id}/hospital', [OrganizationController::class, 'hospital'])->whereNumber('id')->name('organizations.hospital');
    Route::get('org-invoices', [OrgInvoiceController::class, 'index'])->name('org-invoices.index');
    Route::patch('org-invoices/{id}', [OrgInvoiceController::class, 'review'])->whereNumber('id')->name('org-invoices.review');
    Route::get('org-pricing', [OrgPricingController::class, 'index'])->name('org-pricing.index');
    Route::put('org-pricing', [OrgPricingController::class, 'update'])->name('org-pricing.update');

    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::patch('users/{id}', [UserController::class, 'active'])->whereNumber('id')->name('users.update');
    Route::post('users/{id}/impersonate', [ImpersonationController::class, 'start'])->whereNumber('id')->middleware('throttle:20,1')->name('users.impersonate');
    Route::get('sms', [UserController::class, 'sms'])->name('sms.index');
    Route::get('sms/settings', [SmsBillingController::class, 'settings'])->name('sms.settings');
    Route::put('sms/settings', [SmsBillingController::class, 'updateSettings'])->name('sms.settings.update');
    Route::get('sms/purchases', [SmsBillingController::class, 'purchases'])->name('sms.purchases');
    Route::patch('sms/purchases/{id}', [SmsBillingController::class, 'review'])->whereNumber('id')->name('sms.purchases.review');
    Route::post('sms/credit', [SmsBillingController::class, 'credit'])->name('sms.credit');

    Route::get('ai', [AiSettingsController::class, 'edit'])->name('ai.index');
    Route::put('ai', [AiSettingsController::class, 'update'])->name('ai.update');
});

Route::post('admin/impersonate/stop', [ImpersonationController::class, 'stop'])->middleware(['auth', 'throttle:20,1'])->name('admin.impersonate.stop');
