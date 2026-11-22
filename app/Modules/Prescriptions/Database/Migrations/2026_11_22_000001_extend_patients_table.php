<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table): void {
            $table->date('date_of_birth')->nullable()->after('age');
            $table->string('height', 10)->nullable()->after('weight');
            $table->json('allergies')->nullable()->after('blood_group');
            $table->json('conditions')->nullable()->after('allergies');
            $table->string('email')->nullable()->after('conditions');
            $table->string('city', 80)->nullable()->after('email');
            $table->string('address')->nullable()->after('city');
            $table->string('guardian_name', 120)->nullable()->after('address');
            $table->string('guardian_phone', 20)->nullable()->after('guardian_name');
            $table->text('notes')->nullable()->after('guardian_phone');
        });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table): void {
            $table->dropColumn([
                'date_of_birth', 'height', 'allergies', 'conditions', 'email', 'city',
                'address', 'guardian_name', 'guardian_phone', 'notes',
            ]);
        });
    }
};
