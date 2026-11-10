<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sms_logs', function (Blueprint $table): void {
            $table->unsignedBigInteger('doctor_id')->nullable()->after('id');
            $table->string('type', 12)->default('masking')->after('kind');
            $table->unsignedSmallInteger('segments')->default(1)->after('body');
            $table->decimal('cost', 10, 2)->default(0)->after('segments');
            $table->timestamp('refunded_at')->nullable()->after('error');

            $table->index(['doctor_id', 'created_at']);
        });

        Schema::create('sms_wallets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('balance', 12, 2)->default(0);
            $table->string('type', 12)->default('non_masking');
            $table->timestamps();
        });

        Schema::create('sms_purchases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('method', 20);
            $table->string('transaction_ref', 60);
            $table->string('status', 10)->default('pending');
            $table->string('note', 255)->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['doctor_id', 'created_at']);
        });

        Schema::create('sms_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->string('type', 12);
            $table->decimal('amount', 12, 2);
            $table->decimal('balance_after', 12, 2);
            $table->unsignedBigInteger('sms_log_id')->nullable()->index();
            $table->unsignedBigInteger('sms_purchase_id')->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['doctor_id', 'created_at']);
        });

        Schema::create('sms_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('name', 80)->nullable();
            $table->string('body', 1000);
            $table->timestamps();

            $table->index(['doctor_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_templates');
        Schema::dropIfExists('sms_transactions');
        Schema::dropIfExists('sms_purchases');
        Schema::dropIfExists('sms_wallets');

        Schema::table('sms_logs', function (Blueprint $table): void {
            $table->dropIndex(['doctor_id', 'created_at']);
            $table->dropColumn(['doctor_id', 'type', 'segments', 'cost', 'refunded_at']);
        });
    }
};
