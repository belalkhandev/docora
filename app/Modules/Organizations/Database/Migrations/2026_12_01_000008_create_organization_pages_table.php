<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_pages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('tagline', 160)->nullable();
            $table->string('tagline_bn', 160)->nullable();
            $table->text('about')->nullable();
            $table->text('about_bn')->nullable();
            $table->unsignedSmallInteger('established')->nullable();
            $table->unsignedInteger('beds')->nullable();
            $table->string('accreditation', 160)->nullable();
            $table->string('cover_path')->nullable();
            $table->json('services');
            $table->json('tests');
            $table->json('locations');
            $table->json('gallery');
            $table->json('faqs');
            $table->json('social');
            $table->json('sections');
            $table->string('meta_title', 70)->nullable();
            $table->string('meta_description', 170)->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->string('unpublished_reason')->nullable();
            $table->timestamps();

            $table->index('is_published');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_pages');
    }
};
