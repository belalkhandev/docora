<?php

namespace App\Modules\Claims\Services;

use App\Modules\Auth\Actions\RegisterUserAction;
use App\Modules\Auth\Data\RegisterData;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Support\PhoneNumber;
use App\Modules\Catalog\Actions\RefreshCatalogCountsAction;
use App\Modules\Claims\Data\ClaimData;
use App\Modules\Claims\Data\ReportData;
use App\Modules\Claims\Enums\RequestKind;
use App\Modules\Claims\Enums\RequestStatus;
use App\Modules\Claims\Models\DoctorRequest;
use App\Modules\Doctors\Actions\RemoveUnclaimedDoctorAction;
use App\Modules\Doctors\Actions\SyncDoctorIndexAction;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Seo\Services\SitemapCache;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Services\PhoneOtpService;
use App\Modules\Sms\Services\SmsService;
use App\Modules\Sms\Support\SmsNumbers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class DoctorRequestService
{
    private const string OTP_PURPOSE = 'claim';

    private const string CERTIFICATES = 'doctor-requests';

    public function __construct(
        private ClaimSettings $settings,
        private PhoneOtpService $otp,
        private SmsService $sms,
        private RegisterUserAction $register,
        private RemoveUnclaimedDoctorAction $remove,
        private SyncDoctorIndexAction $index,
        private RefreshCatalogCountsAction $counts,
        private SitemapCache $sitemap,
    ) {}

    public function doctor(string $slug): Doctor
    {
        return Doctor::query()->published()->unclaimed()->where('slug', $slug)->firstOrFail();
    }

    public function claimable(string $slug): Doctor
    {
        abort_unless($this->settings->enabled(), 404);

        return $this->doctor($slug);
    }

    public function sendCode(string $slug, string $phone): int
    {
        $this->claimable($slug);

        $number = $this->number($phone);
        $wait = $this->otp->secondsUntilResend($number, self::OTP_PURPOSE);

        if ($wait > 0) {
            throw ValidationException::withMessages(['phone' => __('sms::messages.otp_wait', ['seconds' => $wait])]);
        }

        $this->otp->issue($number, self::OTP_PURPOSE, 'claim');

        return $this->otp->secondsUntilResend($number, self::OTP_PURPOSE);
    }

    public function claim(string $slug, ClaimData $data): DoctorRequest
    {
        $doctor = $this->claimable($slug);
        $phone = $this->number($data->phone);

        if (! $this->otp->check($phone, self::OTP_PURPOSE, $data->code)) {
            throw ValidationException::withMessages(['code' => __('sms::messages.otp_wrong')]);
        }

        $this->guardAccount($phone, $data->email);

        if ($this->pending($doctor, RequestKind::Claim)->where('phone', $phone)->exists()) {
            throw ValidationException::withMessages(['phone' => __('claims::messages.already_sent')]);
        }

        $path = $data->certificate->store(self::CERTIFICATES, 'local');

        if ($path === false) {
            throw ValidationException::withMessages(['certificate' => __('claims::messages.certificate_failed')]);
        }

        $request = DoctorRequest::query()->create([
            'doctor_id' => $doctor->id,
            'doctor_name' => $doctor->fullName(),
            'kind' => RequestKind::Claim,
            'status' => RequestStatus::Pending,
            'name' => $data->name,
            'phone' => $phone,
            'email' => $data->email,
            'registration_number' => trim($data->registration_number),
            'certificate_path' => $path,
        ]);

        $this->otp->consume($phone, self::OTP_PURPOSE);

        return $request;
    }

    public function report(string $slug, ReportData $data): DoctorRequest
    {
        $doctor = $this->doctor($slug);
        $kind = RequestKind::from($data->kind);
        $phone = SmsNumbers::normalize($data->phone) ?? trim($data->phone);

        return DoctorRequest::query()->updateOrCreate(
            ['doctor_id' => $doctor->id, 'kind' => $kind->value, 'phone' => $phone, 'status' => RequestStatus::Pending->value],
            ['doctor_name' => $doctor->fullName(), 'name' => $data->name, 'message' => $data->message],
        );
    }

    public function paginate(?string $status, ?string $kind, int $page, int $perPage = 20): LengthAwarePaginator
    {
        return DoctorRequest::query()
            ->with('doctor:id,slug,title,first_name,last_name,registration_number,status,is_listed')
            ->when($status, fn ($query, string $value) => $query->where('status', $value))
            ->when($kind, fn ($query, string $value) => $query->where('kind', $value))
            ->orderByRaw("status = 'pending' DESC")
            ->orderByDesc('id')
            ->paginate($perPage, page: $page);
    }

    public function waiting(): int
    {
        return DoctorRequest::query()->where('status', RequestStatus::Pending->value)->count();
    }

    public function review(int $id, int $adminId, bool $approve, ?string $note): bool
    {
        return DB::transaction(function () use ($id, $adminId, $approve, $note): bool {
            $request = DoctorRequest::query()->lockForUpdate()->findOrFail($id);

            if ($request->status !== RequestStatus::Pending) {
                return false;
            }

            if (! $approve) {
                $this->close($request, RequestStatus::Rejected, $adminId, $note);

                return true;
            }

            $doctor = Doctor::query()->lockForUpdate()->find($request->doctor_id);

            match ($request->kind) {
                RequestKind::Claim => $this->handOver($request, $doctor),
                RequestKind::Removal => $this->removeProfile($request, $doctor, $adminId),
                RequestKind::Correction => null,
            };

            $this->close($request, RequestStatus::Approved, $adminId, $note);

            if ($request->kind === RequestKind::Claim) {
                $this->closeOthers($request, $adminId, [RequestKind::Claim, RequestKind::Removal], 'Another person was accepted as the doctor of this profile.');
            }

            return true;
        });
    }

    private function handOver(DoctorRequest $request, ?Doctor $doctor): void
    {
        $this->guardUnclaimed($doctor);
        $this->guardAccount((string) $request->phone, (string) $request->email);

        if (Doctor::query()->claimed()->where('registration_number', $request->registration_number)->exists()) {
            throw ValidationException::withMessages(['action' => 'Another doctor already uses this BMDC number.']);
        }

        $user = $this->register->handle(new RegisterData(
            name: $doctor->fullName(),
            email: (string) $request->email,
            phone: (string) $request->phone,
            password: Str::password(32),
        ), UserRole::Doctor);
        $user->forceFill(['phone_verified_at' => now()])->save();

        $doctor->update([
            'user_id' => $user->id,
            'claimed_at' => now(),
            'phone' => $request->phone,
            'email' => $request->email,
            'registration_number' => $request->registration_number,
            'bmdc_certificate_path' => $request->certificate_path,
        ]);
        $this->index->handle($doctor);
        $this->sitemap->flush();
    }

    private function removeProfile(DoctorRequest $request, ?Doctor $doctor, int $adminId): void
    {
        $this->guardUnclaimed($doctor);
        $this->closeOthers($request, $adminId, RequestKind::cases(), 'The profile was removed.');
        $this->remove->handle($doctor);
        $this->counts->handle();
        $this->sitemap->flush();
    }

    /** @param list<RequestKind> $kinds */
    private function closeOthers(DoctorRequest $done, int $adminId, array $kinds, string $note): void
    {
        DoctorRequest::query()
            ->where('doctor_id', $done->doctor_id)
            ->whereKeyNot($done->id)
            ->whereIn('kind', array_column($kinds, 'value'))
            ->where('status', RequestStatus::Pending->value)
            ->get()
            ->each(fn (DoctorRequest $other) => $this->close($other, RequestStatus::Rejected, $adminId, $note));
    }

    private function close(DoctorRequest $request, RequestStatus $status, int $adminId, ?string $note): void
    {
        $path = $request->certificate_path;
        $drop = $path !== null && $status === RequestStatus::Rejected;

        $request->update([
            'status' => $status,
            'note' => $note,
            'reviewed_by' => $adminId,
            'reviewed_at' => now(),
            ...($drop ? ['certificate_path' => null] : []),
        ]);

        if ($drop) {
            DB::afterCommit(fn () => Storage::disk('local')->delete($path));
        }

        if ($request->kind !== RequestKind::Claim) {
            return;
        }

        $approved = $status === RequestStatus::Approved;

        $this->sms->queue($request->phone, $approved ? SmsKind::Invitation : SmsKind::Custom, trim(__($approved ? 'claims::messages.sms_approved' : 'claims::messages.sms_rejected', [
            'doctor' => $request->doctor_name,
            'url' => url('/start'),
            'note' => $note === null ? '' : "Reason: {$note}",
        ], 'en')));
    }

    private function guardUnclaimed(?Doctor $doctor): void
    {
        if ($doctor === null || ! $doctor->isUnclaimed()) {
            throw ValidationException::withMessages(['action' => 'This profile was already claimed or removed.']);
        }
    }

    private function guardAccount(string $phone, string $email): void
    {
        $errors = [];

        if (User::query()->whereIn('phone', PhoneNumber::variants($phone))->exists()) {
            $errors['phone'] = __('claims::messages.phone_taken');
        }

        if (User::query()->where('email', $email)->exists()) {
            $errors['email'] = __('claims::messages.email_taken');
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function pending(Doctor $doctor, RequestKind $kind): mixed
    {
        return DoctorRequest::query()->where('doctor_id', $doctor->id)->where('kind', $kind->value)->where('status', RequestStatus::Pending->value);
    }

    private function number(string $phone): string
    {
        return SmsNumbers::normalize($phone)
            ?? throw ValidationException::withMessages(['phone' => __('sms::messages.otp_phone')]);
    }
}
