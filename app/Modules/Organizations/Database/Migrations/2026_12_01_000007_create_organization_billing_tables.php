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
        Schema::create('organization_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('feature', 16);
            $table->unsignedInteger('seats');
            $table->boolean('covers_profile_fee')->default(false);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamps();

            $table->index(['organization_id', 'feature', 'ends_at']);
        });

        Schema::table('organization_doctor', function (Blueprint $table): void {
            $table->foreign('subscription_id')->references('id')->on('organization_subscriptions')->nullOnDelete();
        });

        Schema::create('organization_invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained('organization_subscriptions')->nullOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('number', 24)->unique();
            $table->string('kind', 12);
            $table->string('status', 12)->default('pending');
            $table->json('items');
            $table->json('meta');
            $table->decimal('total', 12, 2);
            $table->string('method', 12);
            $table->string('transaction_ref', 60);
            $table->string('sender_phone', 20)->nullable();
            $table->string('bank_name', 80)->nullable();
            $table->string('account_name', 120)->nullable();
            $table->string('account_no', 40)->nullable();
            $table->string('note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status']);
            $table->index('status');
        });

        Schema::create('org_price_tiers', function (Blueprint $table): void {
            $table->id();
            $table->string('product', 24);
            $table->unsignedInteger('min_seats');
            $table->decimal('price_per_seat', 10, 2);
            $table->timestamps();

            $table->unique(['product', 'min_seats']);
        });

        // Starting prices: the doctor list price for 1 to 9 seats, 10% off from 10, 20% off from 50. Admins change them in /admin/org-pricing.
        $now = now();
        $rows = [];
        foreach (['seat_appointments' => 500, 'seat_prescriptions' => 1000, 'profile_fee_cover' => 1000] as $product => $price) {
            foreach ([1 => 1.0, 10 => 0.9, 50 => 0.8] as $min => $factor) {
                $rows[] = ['product' => $product, 'min_seats' => $min, 'price_per_seat' => $price * $factor, 'created_at' => $now, 'updated_at' => $now];
            }
        }
        DB::table('org_price_tiers')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('org_price_tiers');
        Schema::dropIfExists('organization_invoices');

        Schema::table('organization_doctor', function (Blueprint $table): void {
            $table->dropForeign(['subscription_id']);
        });

        Schema::dropIfExists('organization_subscriptions');
    }
};
