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
            $table->string('form', 80)->change();
            $table->string('generic', 255)->change();
            $table->string('strength', 80)->change();
            $table->string('company', 120)->nullable()->after('strength');
            $table->string('pack', 40)->nullable()->after('company');
            $table->decimal('price', 10, 2)->nullable()->after('pack');
            $table->string('source', 12)->default('manual')->after('price');
            $table->unique(['brand', 'form', 'strength'], 'drugs_identity_unique');
        });

        Schema::create('drug_generics', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 255)->unique();
            $table->json('classes');
            $table->json('sections');
        });

        Schema::create('rx_terms', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 20);
            $table->string('name', 200);
            $table->unique(['type', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rx_terms');
        Schema::dropIfExists('drug_generics');

        Schema::table('drugs', function (Blueprint $table): void {
            $table->dropUnique('drugs_identity_unique');
            $table->dropColumn(['company', 'pack', 'price', 'source']);
        });
    }
};
