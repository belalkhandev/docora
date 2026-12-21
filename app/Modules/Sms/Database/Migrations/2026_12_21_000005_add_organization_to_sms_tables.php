<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array OWNED = ['sms_wallets', 'sms_purchases', 'sms_transactions', 'sms_templates'];

    public function up(): void
    {
        foreach (self::OWNED as $name) {
            Schema::table($name, function (Blueprint $table) use ($name): void {
                $table->unsignedBigInteger('doctor_id')->nullable()->change();
                $table->foreignId('organization_id')->nullable()->after('doctor_id')->constrained()->cascadeOnDelete();

                match ($name) {
                    'sms_wallets' => $table->unique('organization_id'),
                    'sms_templates' => $table->index(['organization_id', 'kind']),
                    default => $table->index(['organization_id', 'created_at']),
                };
            });
        }

        Schema::table('sms_logs', function (Blueprint $table): void {
            $table->unsignedBigInteger('organization_id')->nullable()->after('doctor_id');
            $table->index(['organization_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('sms_logs', function (Blueprint $table): void {
            $table->dropIndex(['organization_id', 'created_at']);
            $table->dropColumn('organization_id');
        });

        foreach (self::OWNED as $name) {
            DB::table($name)->whereNull('doctor_id')->delete();

            Schema::table($name, function (Blueprint $table) use ($name): void {
                $table->dropForeign(['organization_id']);

                match ($name) {
                    'sms_wallets' => $table->dropUnique(['organization_id']),
                    'sms_templates' => $table->dropIndex(['organization_id', 'kind']),
                    default => $table->dropIndex(['organization_id', 'created_at']),
                };

                $table->dropColumn('organization_id');
                $table->unsignedBigInteger('doctor_id')->nullable(false)->change();
            });
        }
    }
};
