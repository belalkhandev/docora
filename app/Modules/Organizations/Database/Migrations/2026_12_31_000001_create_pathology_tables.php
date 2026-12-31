<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_tests', function (Blueprint $table): void {
            $table->string('code', 20)->nullable()->after('name');
            $table->string('department', 20)->nullable()->after('code');
            $table->string('sample', 60)->nullable()->after('department');
            $table->string('room', 60)->nullable()->after('sample');
            $table->unsignedSmallInteger('report_hours')->nullable()->after('room');
            $table->string('report_kind', 10)->default('file')->after('report_hours');
            $table->text('findings_template')->nullable()->after('report_kind');
            $table->text('note')->nullable()->after('findings_template');
        });

        Schema::create('lab_test_parameters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lab_test_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('section', 80)->nullable();
            $table->string('name', 120);
            $table->string('kind', 10);
            $table->string('unit', 30)->nullable();
            $table->decimal('low', 14, 4)->nullable();
            $table->decimal('high', 14, 4)->nullable();
            $table->decimal('female_low', 14, 4)->nullable();
            $table->decimal('female_high', 14, 4)->nullable();
            $table->json('choices')->nullable();
            $table->string('normal_text', 60)->nullable();
            $table->string('reference', 160)->nullable();
            $table->timestamps();

            $table->index(['lab_test_id', 'position']);
        });

        Schema::create('lab_accessories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->decimal('price', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['organization_id', 'name']);
        });

        Schema::create('lab_accessory_lab_test', function (Blueprint $table): void {
            $table->foreignId('lab_accessory_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lab_test_id')->constrained()->cascadeOnDelete();

            $table->primary(['lab_accessory_id', 'lab_test_id']);
        });

        Schema::create('lab_packages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->decimal('price', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['organization_id', 'name']);
        });

        Schema::create('lab_package_lab_test', function (Blueprint $table): void {
            $table->foreignId('lab_package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lab_test_id')->constrained()->cascadeOnDelete();

            $table->primary(['lab_package_id', 'lab_test_id']);
        });

        Schema::create('lab_signatories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('designation', 120)->nullable();
            $table->string('qualification', 255)->nullable();
            $table->string('signature_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('lab_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lab_order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('kind', 10);
            $table->string('status', 12);
            $table->unsignedInteger('version')->default(1);
            $table->string('department', 20)->nullable();
            $table->string('sample', 60)->nullable();
            $table->json('results')->nullable();
            $table->text('findings')->nullable();
            $table->text('impression')->nullable();
            $table->text('note')->nullable();
            $table->json('signatories')->nullable();
            $table->string('returned_reason')->nullable();
            $table->json('corrections')->nullable();
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('entered_at')->nullable();
            $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status']);
        });

        Schema::table('lab_orders', function (Blueprint $table): void {
            $table->index('patient_bill_item_id');
        });

        Schema::table('lab_orders', function (Blueprint $table): void {
            $table->dropUnique(['patient_bill_item_id']);
        });

        Schema::table('patient_bills', function (Blueprint $table): void {
            $table->string('referred_by', 150)->nullable()->after('doctor_name');
            $table->timestamp('delivery_at')->nullable()->after('referred_by');
            $table->string('note')->nullable()->after('delivery_at');
        });
    }

    public function down(): void
    {
        Schema::table('patient_bills', function (Blueprint $table): void {
            $table->dropColumn(['referred_by', 'delivery_at', 'note']);
        });

        Schema::table('lab_orders', function (Blueprint $table): void {
            $table->unique('patient_bill_item_id');
        });

        Schema::table('lab_orders', function (Blueprint $table): void {
            $table->dropIndex(['patient_bill_item_id']);
        });

        Schema::dropIfExists('lab_reports');
        Schema::dropIfExists('lab_signatories');
        Schema::dropIfExists('lab_package_lab_test');
        Schema::dropIfExists('lab_packages');
        Schema::dropIfExists('lab_accessory_lab_test');
        Schema::dropIfExists('lab_accessories');
        Schema::dropIfExists('lab_test_parameters');

        Schema::table('lab_tests', function (Blueprint $table): void {
            $table->dropColumn(['code', 'department', 'sample', 'room', 'report_hours', 'report_kind', 'findings_template', 'note']);
        });
    }
};
