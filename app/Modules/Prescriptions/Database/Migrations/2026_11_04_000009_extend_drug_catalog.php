<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drugs', function (Blueprint $table): void {
            $table->string('brand', 150)->change();
            $table->string('form', 80)->change();
            $table->string('generic', 255)->change();
            $table->string('strength', 80)->change();
            $table->string('company', 120)->nullable()->after('strength');
            $table->string('pack', 40)->nullable()->after('company');
            $table->decimal('price', 10, 2)->nullable()->after('pack');
            $table->string('source', 12)->default('manual')->after('price');
            $table->foreignId('doctor_id')->nullable()->after('source')->constrained()->cascadeOnDelete();
            $table->boolean('is_sanitized')->default(false)->after('doctor_id');
            $table->string('display_name', 300)->storedAs("TRIM(CONCAT_WS(' ', NULLIF(form, ''), brand, NULLIF(strength, '')))")->after('is_sanitized');
            $table->unique(['brand', 'form', 'strength', 'doctor_id'], 'drugs_owner_unique');
            $table->index(['doctor_id', 'is_sanitized']);
            $table->index('display_name');
        });

        Schema::create('drug_generics', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 255)->unique();
            $table->json('classes');
            $table->json('sections');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drug_generics');

        Schema::table('drugs', function (Blueprint $table): void {
            $table->dropUnique('drugs_owner_unique');
            $table->dropIndex(['doctor_id', 'is_sanitized']);
            $table->dropIndex(['display_name']);
            $table->dropConstrainedForeignId('doctor_id');
            $table->dropColumn(['company', 'pack', 'price', 'source', 'is_sanitized', 'display_name']);
        });
    }
};
