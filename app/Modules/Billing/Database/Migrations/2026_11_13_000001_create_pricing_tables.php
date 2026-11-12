<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_prices', function (Blueprint $table): void {
            $table->id();
            $table->string('product', 20)->unique();
            $table->decimal('amount', 10, 2);
            $table->string('term', 10);
            $table->string('discount_type', 10)->nullable();
            $table->decimal('discount_value', 10, 2)->nullable();
            $table->timestamp('discount_starts_at')->nullable();
            $table->timestamp('discount_ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('billing_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('description')->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('billing_campaign_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('billing_campaign_id')->constrained()->cascadeOnDelete();
            $table->string('product', 20);
            $table->string('type', 10);
            $table->decimal('value', 10, 2)->nullable();
            $table->timestamps();

            $table->unique(['billing_campaign_id', 'product']);
        });

        $now = now();

        DB::table('billing_prices')->insert([
            ['product' => 'profile', 'amount' => config('billing.profile_fee'), 'term' => 'lifetime', 'created_at' => $now, 'updated_at' => $now],
            ['product' => 'appointments', 'amount' => config('billing.appointments_monthly'), 'term' => 'monthly', 'created_at' => $now, 'updated_at' => $now],
            ['product' => 'prescriptions', 'amount' => config('billing.prescriptions_monthly'), 'term' => 'monthly', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_campaign_items');
        Schema::dropIfExists('billing_campaigns');
        Schema::dropIfExists('billing_prices');
    }
};
