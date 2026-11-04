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
        Schema::create('doctors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('slug', 140)->unique();
            $table->foreignId('specialty_id')->constrained()->restrictOnDelete();
            $table->string('title', 20)->default('Dr.');
            $table->string('first_name', 60);
            $table->string('last_name', 60);
            $table->string('degrees');
            $table->string('headline')->nullable();
            $table->text('bio')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('profile_photo_url', 500)->nullable();
            $table->string('registration_number', 40)->nullable();
            $table->unsignedSmallInteger('years_of_experience')->default(0);
            $table->char('currency', 3)->default('BDT');
            $table->json('languages');
            $table->json('services');
            $table->json('education');
            $table->json('experience');
            $table->json('social');
            $table->decimal('rating', 2, 1)->default(0);
            $table->unsignedInteger('reviews_count')->default(0);
            $table->unsignedInteger('min_fee')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamp('published_at')->nullable();
            $table->text('search_text')->nullable();
            $table->timestamps();

            $table->index(['status', 'specialty_id', 'rating']);
            $table->index(['status', 'rating', 'reviews_count']);
            $table->index(['status', 'min_fee']);
            $table->index(['status', 'years_of_experience']);
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            Schema::table('doctors', fn (Blueprint $table) => $table->fullText('search_text'));
        }

        Schema::create('doctor_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('full_name');
            $table->string('headline')->nullable();
            $table->text('bio')->nullable();
            $table->json('services')->nullable();
            $table->timestamps();

            $table->unique(['doctor_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_translations');
        Schema::dropIfExists('doctors');
    }
};
