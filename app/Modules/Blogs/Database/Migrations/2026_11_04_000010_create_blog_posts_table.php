<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blog_posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->string('slug', 160);
            $table->string('title', 200);
            $table->string('excerpt', 400);
            $table->string('category', 80);
            $table->string('cover_image_url', 500)->nullable();
            $table->longText('content_html');
            $table->unsignedSmallInteger('read_minutes')->default(1);
            $table->string('status', 10)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['doctor_id', 'slug']);
            $table->index(['doctor_id', 'status', 'published_at']);
            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_posts');
    }
};
