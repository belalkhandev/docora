<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Database\Seeders;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Models\User;
use App\Modules\Doctors\Models\Doctor;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

final class AppointmentDemoSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->where('email', 'doctor@docora.test')->first();
        $doctor = $user ? Doctor::query()->where('user_id', $user->id)->with('chambers:id,doctor_id')->first() : null;
        $chamber = $doctor?->chambers->first();

        if ($chamber === null) {
            return;
        }

        $mock = json_decode(file_get_contents(database_path('seeders/data/mock.json')), true, flags: JSON_THROW_ON_ERROR);
        $today = CarbonImmutable::now()->startOfDay();

        foreach ($mock['appointments'] as $row) {
            $offset = (int) CarbonImmutable::parse(substr($row['createdAt'], 0, 10))->diffInDays(CarbonImmutable::parse($row['date']), false);

            Appointment::query()->updateOrCreate(['reference' => $row['reference']], [
                'doctor_id' => $doctor->id,
                'chamber_id' => $chamber->id,
                'patient_name' => $row['patientName'],
                'patient_phone' => $this->localPhone($row['patientPhone']),
                'patient_age' => $row['patientAge'],
                'patient_gender' => $row['patientGender'],
                'reason' => $row['reason'],
                'date' => $today->addDays($offset)->toDateString(),
                'serial' => $row['serial'],
                'expected_time' => $row['expectedTime'] ? $row['expectedTime'].':00' : null,
                'status' => $row['status'],
                'source' => 'dashboard',
            ]);
        }
    }

    private function localPhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        return str_starts_with($digits, '880') && strlen($digits) === 13 ? '0'.substr($digits, 3) : $digits;
    }
}
