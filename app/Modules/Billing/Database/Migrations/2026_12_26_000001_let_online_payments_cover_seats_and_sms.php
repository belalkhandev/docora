<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('online_payments', function (Blueprint $table): void {
            $table->unsignedBigInteger('doctor_id')->nullable()->change();
            $table->foreignId('organization_id')->nullable()->after('doctor_id')->constrained()->cascadeOnDelete();
            $table->string('purpose', 12)->default('plan')->after('organization_id');
            $table->json('meta')->nullable()->after('items');
            $table->foreignId('organization_invoice_id')->nullable()->after('doctor_invoice_id')->constrained()->nullOnDelete();
            $table->foreignId('sms_purchase_id')->nullable()->after('organization_invoice_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        DB::table('online_payments')->where('purpose', '!=', 'plan')->delete();

        Schema::table('online_payments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('sms_purchase_id');
            $table->dropConstrainedForeignId('organization_invoice_id');
            $table->dropConstrainedForeignId('organization_id');
            $table->dropColumn(['purpose', 'meta']);
            $table->unsignedBigInteger('doctor_id')->nullable(false)->change();
        });
    }
};
