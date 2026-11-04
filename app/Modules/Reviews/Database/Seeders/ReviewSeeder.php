<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Database\Seeders;

use App\Modules\Doctors\Models\Doctor;
use App\Modules\Reviews\Models\Review;
use App\Modules\Reviews\Services\ReviewService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

final class ReviewSeeder extends Seeder
{
    public function run(ReviewService $reviews): void
    {
        $mock = json_decode(file_get_contents(database_path('seeders/data/mock.json')), true, flags: JSON_THROW_ON_ERROR);
        $slugs = collect($mock['doctors'])->pluck('slug', 'id');
        $doctorIds = Doctor::query()->pluck('id', 'slug');
        $rows = [];

        foreach ($mock['reviews'] as $row) {
            $doctorId = $doctorIds[$slugs[$row['doctorId']] ?? ''] ?? null;

            if ($doctorId === null) {
                continue;
            }

            $phone = preg_replace('/\D/', '', $row['phone']);
            $created = CarbonImmutable::parse($row['createdAt'])->toDateTimeString();

            $rows[] = [
                'doctor_id' => $doctorId,
                'patient_name' => $row['patientName'],
                'phone' => str_starts_with($phone, '880') ? '0'.substr($phone, 3) : $phone,
                'rating' => $row['rating'],
                'comment' => $row['comment'],
                'verified' => $row['verified'],
                'status' => 'published',
                'created_at' => $created,
                'updated_at' => $created,
            ];
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            Review::query()->upsert($chunk, ['doctor_id', 'phone'], ['rating', 'comment', 'verified']);
        }

        foreach ($doctorIds as $doctorId) {
            $reviews->recalculate($doctorId);
        }
    }
}
