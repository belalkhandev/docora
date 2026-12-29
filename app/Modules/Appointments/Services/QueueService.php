<?php

namespace App\Modules\Appointments\Services;

use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Enums\VisitType;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Support\DoctorScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class QueueService
{
    private const int TTL = 5;

    private const int UPCOMING = 3;

    private const int TOKEN_LENGTH = 40;

    private const string MOMENT = 'Y-m-d H:i:s.v';

    public static function blank(): array
    {
        return ['now' => null, 'next' => [], 'next_reports' => [], 'waiting' => 0, 'served' => 0, 'called_at' => null];
    }

    public function state(Chamber $chamber, ?string $date = null): array
    {
        $date ??= $this->today();

        return Cache::remember($this->key($chamber->id, $date), self::TTL, fn (): array => $this->build($chamber->id, $date));
    }

    /**
     * The chambers where the patient called last is still inside. The serial on the screens stays until the next call.
     *
     * @param  list<int>  $chamberIds
     * @return list<int>
     */
    public function occupied(array $chamberIds): array
    {
        return Appointment::query()
            ->whereIn('chamber_id', $chamberIds)
            ->where('date', $this->today())
            ->where('status', '!=', AppointmentStatus::Cancelled)
            ->whereNotNull('called_at')
            ->orderByDesc('called_at')->orderByDesc('id')
            ->get(['id', 'chamber_id', 'status', 'called_at'])
            ->unique('chamber_id')
            ->where('status', AppointmentStatus::Confirmed)
            ->pluck('chamber_id')
            ->all();
    }

    public function chambers(DoctorScope $scope): array
    {
        return Chamber::query()
            ->where('doctor_id', $scope->doctorId)
            ->when($scope->chamberIds !== null, fn (Builder $query) => $query->whereIn('id', $scope->chamberIds))
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->all();
    }

    public function roster(Chamber $chamber, ?string $date = null): array
    {
        return Appointment::query()
            ->queueable($chamber->id, $date ?? $this->today())
            ->orderBy('serial_series')
            ->orderBy('serial')
            ->get(['id', 'serial', 'visit_type', 'patient_name', 'status', 'expected_time', 'called_at'])
            ->map(fn (Appointment $appointment): array => [
                'id' => $appointment->id,
                'serial' => $appointment->serialLabel(),
                'visit_type' => $appointment->visit_type->value,
                'patient_name' => $appointment->patient_name,
                'status' => $appointment->status->value,
                'expected_time' => $this->clock($appointment->expected_time),
                'called_at' => $appointment->called_at?->toIso8601String(),
            ])
            ->all();
    }

    /** Calls the next patient of one series, or, when none is named, regular visits first and then reports. */
    public function callNext(DoctorScope $scope, int $chamberId, ?string $series = null): array
    {
        $chamber = $this->owned($scope, $chamberId);
        $date = $this->today();

        DB::transaction(function () use ($chamber, $date, $series): void {
            $next = Appointment::query()
                ->queueable($chamber->id, $date)
                ->where('status', AppointmentStatus::Confirmed->value)
                ->whereNull('called_at')
                ->when($series, fn (Builder $query, string $value) => $query->where('serial_series', $value))
                ->orderBy('serial_series')
                ->orderBy('serial')
                ->lockForUpdate()
                ->first(['id']);

            if ($next !== null) {
                $this->stamp($next->id);
            }
        });

        return $this->fresh($chamber, $date);
    }

    public function call(DoctorScope $scope, int $chamberId, int $appointmentId): array
    {
        $chamber = $this->owned($scope, $chamberId);
        $date = $this->today();

        DB::transaction(function () use ($chamber, $date, $appointmentId): void {
            $appointment = Appointment::query()
                ->where('chamber_id', $chamber->id)
                ->where('date', $date)
                ->lockForUpdate()
                ->findOrFail($appointmentId);

            if ($appointment->serial === null || ! $appointment->status->hasSerial()) {
                throw ValidationException::withMessages(['appointment' => __('appointments::messages.queue_not_callable')]);
            }

            $this->stamp($appointment->id);
        });

        return $this->fresh($chamber, $date);
    }

    public function recall(DoctorScope $scope, int $chamberId): array
    {
        $chamber = $this->owned($scope, $chamberId);
        $date = $this->today();

        DB::transaction(function () use ($chamber, $date): void {
            $current = Appointment::query()
                ->queueable($chamber->id, $date)
                ->whereNotNull('called_at')
                ->orderByDesc('called_at')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first(['id']);

            if ($current !== null) {
                $this->stamp($current->id);
            }
        });

        return $this->fresh($chamber, $date);
    }

    /**
     * Calls made without internet, each at its own time. One that no longer fits is passed over: the visit was cancelled, is
     * on another day, or was called again since.
     *
     * @param  list<array{appointment: int, called_at: string}>  $calls
     */
    public function takeCalls(DoctorScope $scope, array $calls): int
    {
        return collect($calls)->filter(function (array $call) use ($scope): bool {
            $at = CarbonImmutable::parse($call['called_at'])->setTimezone(config('app.timezone'))->min(now());
            $date = $at->toDateString();
            $chamberId = Appointment::query()->whereKey($call['appointment'])->where('doctor_id', $scope->doctorId)->value('chamber_id');

            if ($chamberId === null || ! $scope->allows($chamberId)) {
                return false;
            }

            $saved = Appointment::query()
                ->queueable($chamberId, $date)
                ->whereKey($call['appointment'])
                ->where(fn (Builder $query) => $query->whereNull('called_at')->orWhere('called_at', '<', $at->format(self::MOMENT)))
                ->toBase()
                ->update(['called_at' => $at->format(self::MOMENT)]);

            Cache::forget($this->key($chamberId, $date));

            return $saved > 0;
        })->count();
    }

    public function token(Chamber $chamber): string
    {
        $token = $chamber->queue_token;

        if ($token === null) {
            Chamber::query()->whereKey($chamber->id)->whereNull('queue_token')->toBase()->update(['queue_token' => $this->generate()]);

            $token = (string) Chamber::query()->whereKey($chamber->id)->value('queue_token');
            $chamber->setAttribute('queue_token', $token);
            $chamber->syncOriginalAttribute('queue_token');
        }

        return $token;
    }

    public function rotateToken(DoctorScope $scope, int $chamberId): string
    {
        $chamber = $this->owned($scope, $chamberId);
        $token = $this->generate();

        Chamber::query()->whereKey($chamber->id)->toBase()->update(['queue_token' => $token]);

        return $token;
    }

    public function findByToken(string $token): ?Chamber
    {
        $chamber = Chamber::query()->where('queue_token', $token)->first();

        return $chamber !== null && hash_equals((string) $chamber->queue_token, $token) ? $chamber : null;
    }

    public function lookup(string $reference): ?Appointment
    {
        return Appointment::query()
            ->where('reference', $reference)
            ->where('date', '>=', $this->today())
            ->with('chamber.doctor')
            ->first();
    }

    public function patient(Appointment $appointment): array
    {
        $date = $appointment->date->toDateString();
        $today = $date === $this->today();

        $ahead = ! $today || $appointment->serial === null ? 0 : Appointment::query()
            ->where('chamber_id', $appointment->chamber_id)
            ->where('date', $date)
            ->where('status', AppointmentStatus::Confirmed->value)
            ->whereNull('called_at')
            ->where('serial_series', $appointment->visit_type->series())
            ->where('serial', '<', $appointment->serial)
            ->count();

        return [
            'serial' => $appointment->serialLabel(),
            'status' => $appointment->status->value,
            'expected_time' => $this->clock($appointment->expected_time),
            'called' => $today && $appointment->called_at !== null,
            'ahead' => $ahead,
            'today' => $today,
            'day' => $appointment->date->locale(app()->getLocale())->isoFormat('dddd, D MMMM'),
            'queue' => $today && $appointment->chamber !== null ? $this->state($appointment->chamber, $date) : self::blank(),
        ];
    }

    private function build(int $chamberId, string $date): array
    {
        $rows = Appointment::query()->queueable($chamberId, $date)->get(['id', 'serial', 'visit_type', 'status', 'called_at']);

        $called = $rows->whereNotNull('called_at');
        $latest = $called->sortBy([['called_at', 'desc'], ['id', 'desc']])->first();
        $waiting = $rows
            ->filter(fn (Appointment $row): bool => $row->status === AppointmentStatus::Confirmed && $row->called_at === null)
            ->sortBy('serial');
        [$regular, $reports] = $waiting->partition(fn (Appointment $row): bool => $row->visit_type === VisitType::New);
        $labels = fn (Collection $list): array => $list->take(self::UPCOMING)->map(fn (Appointment $row): int|string => $row->serialLabel())->values()->all();

        return [
            'now' => $latest === null ? null : $latest->serialLabel(),
            'next' => $labels($regular),
            'next_reports' => $labels($reports),
            'waiting' => $waiting->count(),
            'served' => $called->count(),
            'called_at' => $latest?->called_at->toIso8601String(),
        ];
    }

    private function owned(DoctorScope $scope, int $chamberId): Chamber
    {
        abort_unless($scope->allows($chamberId), 403);

        return Chamber::query()->where('doctor_id', $scope->doctorId)->findOrFail($chamberId);
    }

    private function stamp(int $appointmentId): void
    {
        Appointment::query()->whereKey($appointmentId)->toBase()->update(['called_at' => now()->format(self::MOMENT)]);
    }

    private function fresh(Chamber $chamber, string $date): array
    {
        Cache::forget($this->key($chamber->id, $date));

        return $this->state($chamber, $date);
    }

    private function key(int $chamberId, string $date): string
    {
        return "queue.{$chamberId}.{$date}";
    }

    private function today(): string
    {
        return now()->toDateString();
    }

    private function clock(?string $time): ?string
    {
        return $time === null ? null : substr($time, 0, 5);
    }

    private function generate(): string
    {
        return Str::random(self::TOKEN_LENGTH);
    }
}
