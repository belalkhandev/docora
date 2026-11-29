<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Services;

use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Models\User;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Reviews\Data\ReviewData;
use App\Modules\Reviews\Data\ReviewInputData;
use App\Modules\Reviews\Models\Review;
use App\Modules\Sms\Services\PhoneOtpService;
use App\Modules\Sms\Support\SmsNumbers;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReviewService
{
    private const string OTP_PURPOSE = 'review';

    public function __construct(private readonly PhoneOtpService $otp) {}

    public function forDoctor(int $doctorId, int $page = 1, int $perPage = 10, ?int $rating = null): LengthAwarePaginator
    {
        return Review::query()
            ->published()
            ->where('doctor_id', $doctorId)
            ->when($rating, fn (Builder $query, int $value) => $query->where('rating', $value))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate($perPage, ['id', 'patient_name', 'rating', 'comment', 'verified', 'created_at'], 'reviews_page', $page)
            ->through(ReviewData::fromModel(...));
    }

    public function forDoctorSlug(string $slug, int $page = 1): LengthAwarePaginator
    {
        $doctorId = Doctor::query()->published()->where('slug', $slug)->value('id');

        abort_if($doctorId === null, 404);

        return $this->forDoctor($doctorId, $page);
    }

    public function summary(int $doctorId): array
    {
        $counts = Review::query()
            ->published()
            ->where('doctor_id', $doctorId)
            ->groupBy('rating')
            ->selectRaw('rating, COUNT(*) AS total')
            ->pluck('total', 'rating');

        $distribution = [];
        $sum = 0;
        $count = 0;

        foreach ([5, 4, 3, 2, 1] as $stars) {
            $distribution[$stars] = (int) ($counts[$stars] ?? 0);
            $sum += $stars * $distribution[$stars];
            $count += $distribution[$stars];
        }

        return [
            'average' => $count > 0 ? round($sum / $count, 1) : 0.0,
            'count' => $count,
            'distribution' => $distribution,
        ];
    }

    public function sendCode(string $doctorSlug, string $phone): int
    {
        Doctor::query()->where('slug', $doctorSlug)->where('status', DoctorStatus::Published->value)->firstOrFail(['id']);

        $number = $this->bangladeshNumber($phone);
        $wait = $this->otp->secondsUntilResend($number, self::OTP_PURPOSE);

        if ($wait > 0) {
            throw ValidationException::withMessages(['phone' => __('sms::messages.otp_wait', ['seconds' => $wait])]);
        }

        $this->otp->issue($number, self::OTP_PURPOSE, 'review');

        return $this->otp->secondsUntilResend($number, self::OTP_PURPOSE);
    }

    public function submit(string $doctorSlug, ReviewInputData $data, ?User $user = null): ReviewData
    {
        $doctor = Doctor::query()->where('slug', $doctorSlug)->where('status', DoctorStatus::Published->value)->firstOrFail();
        $phone = $this->bangladeshNumber($data->phone);
        $codeNeeded = ! $this->alreadyVerified($user, $phone);

        if ($codeNeeded) {
            $this->checkCode($phone, $data->code);
        }

        $review = DB::transaction(function () use ($doctor, $data, $user, $phone): ReviewData {
            if (Review::query()->where('doctor_id', $doctor->id)->where('phone', $phone)->exists()) {
                throw ValidationException::withMessages(['phone' => __('reviews::messages.duplicate')]);
            }

            $verified = Appointment::query()
                ->where('doctor_id', $doctor->id)
                ->where('patient_phone', $phone)
                ->where('status', AppointmentStatus::Completed->value)
                ->exists();

            $review = Review::query()->create([
                'doctor_id' => $doctor->id,
                'user_id' => $user?->id,
                'patient_name' => $data->patient_name,
                'phone' => $phone,
                'rating' => $data->rating,
                'comment' => $data->comment ?? '',
                'verified' => $verified,
            ]);

            $this->recalculate($doctor->id);

            return ReviewData::fromModel($review);
        });

        if ($codeNeeded) {
            $this->otp->consume($phone, self::OTP_PURPOSE);
        }

        return $review;
    }

    private function alreadyVerified(?User $user, string $phone): bool
    {
        return $user !== null && $user->phone_verified_at !== null && SmsNumbers::normalize((string) $user->phone) === $phone;
    }

    private function checkCode(string $phone, ?string $code): void
    {
        if (blank($code)) {
            throw ValidationException::withMessages(['code' => __('sms::messages.otp_required')]);
        }

        if (! $this->otp->check($phone, self::OTP_PURPOSE, (string) $code)) {
            throw ValidationException::withMessages(['code' => __('sms::messages.otp_wrong')]);
        }
    }

    private function bangladeshNumber(string $phone): string
    {
        return SmsNumbers::normalize($phone)
            ?? throw ValidationException::withMessages(['phone' => __('sms::messages.otp_phone')]);
    }

    public function setVisibility(int $reviewId, bool $visible): void
    {
        $review = Review::query()->findOrFail($reviewId);
        $review->update(['status' => $visible ? 'published' : 'hidden']);

        $this->recalculate($review->doctor_id);
    }

    public function adminList(?string $search, ?string $status, int $page, int $perPage = 20): LengthAwarePaginator
    {
        return Review::query()
            ->join('doctors', 'doctors.id', '=', 'reviews.doctor_id')
            ->when($status, fn (Builder $query, string $value) => $query->where('reviews.status', $value))
            ->when($search, fn (Builder $query, string $term) => $query->where(fn (Builder $inner) => $inner
                ->where('reviews.patient_name', 'like', "%{$term}%")
                ->orWhere('doctors.last_name', 'like', "%{$term}%")
                ->orWhere('doctors.first_name', 'like', "%{$term}%")))
            ->orderByDesc('reviews.id')
            ->paginate($perPage, ['reviews.id', 'reviews.patient_name', 'reviews.rating', 'reviews.comment', 'reviews.status', 'reviews.verified', 'reviews.created_at', 'doctors.first_name', 'doctors.last_name', 'doctors.slug as doctor_slug'], 'page', $page);
    }

    public function dashboard(DoctorScope $scope, int $page, ?int $rating, int $perPage = 15): array
    {
        return [
            'reviews' => $this->forDoctor($scope->doctorId, $page, $perPage, $rating),
            'summary' => $this->summary($scope->doctorId),
        ];
    }

    public function recalculate(int $doctorId): void
    {
        DB::update(
            "UPDATE doctors SET
                rating = COALESCE((SELECT ROUND(AVG(rating), 1) FROM reviews WHERE reviews.doctor_id = doctors.id AND reviews.status = 'published'), 0),
                reviews_count = (SELECT COUNT(*) FROM reviews WHERE reviews.doctor_id = doctors.id AND reviews.status = 'published')
             WHERE doctors.id = ?",
            [$doctorId],
        );
    }
}
