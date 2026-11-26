<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Services;

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Billing\Services\DoctorBillingService;
use App\Modules\Organizations\Data\OrganizationInputData;
use App\Modules\Organizations\Enums\OrganizationStatus;
use App\Modules\Organizations\Enums\OrganizationType;
use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Jobs\OrgDrugFanout;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Services\SmsService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class OrganizationAdminService
{
    public function __construct(
        private OrgActivityLogger $activity,
        private SmsService $sms,
        private OrganizationDirectory $directory,
        private DoctorBillingService $billing,
        private OrgPublicPages $pages,
    ) {}

    public function paginate(?string $search, ?string $status, ?string $type, int $page, int $perPage = 20): LengthAwarePaginator
    {
        return Organization::query()
            ->with(['members' => fn ($query) => $query->where('role', OrgRole::Owner->value)->with('user:id,name,email,phone'), 'page:id,organization_id,is_published'])
            ->when($search, fn ($query, string $term) => $query->where(fn ($inner) => $inner->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")))
            ->when(OrganizationStatus::tryFrom((string) $status), fn ($query, OrganizationStatus $value) => $query->where('status', $value->value))
            ->when(OrganizationType::tryFrom((string) $type), fn ($query, OrganizationType $value) => $query->where('type', $value->value))
            ->latest('id')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    public function create(OrganizationInputData $data, int $adminId): Organization
    {
        $password = Str::password(10, symbols: false);

        return DB::transaction(function () use ($data, $adminId, $password): Organization {
            $organization = Organization::query()->create([
                'type' => $data->type,
                'name' => $data->name,
                'name_bn' => $data->name_bn,
                'slug' => $this->uniqueSlug($data->name),
                'status' => $data->verified ? OrganizationStatus::Active : OrganizationStatus::Pending,
                'verified_at' => $data->verified ? now() : null,
                'phone' => $data->phone,
                'email' => $data->email,
                'address' => $data->address,
                'trade_license_no' => $data->trade_license_no,
                'dgda_license_no' => $data->dgda_license_no,
            ]);

            $owner = User::query()->create([
                'name' => $data->owner_name,
                'email' => $data->owner_email,
                'phone' => $data->owner_phone,
                'password' => $password,
                'role' => UserRole::Organization,
            ]);

            $organization->members()->create(['user_id' => $owner->id, 'role' => OrgRole::Owner]);

            $this->activity->log($organization->id, $adminId, 'organization.created', $organization, ['status' => $organization->status->value]);

            $this->sms->queue(
                $data->owner_phone,
                SmsKind::Invitation,
                "{$organization->name} is set up on Docora. Log in at ".url('/login')." with {$data->owner_email} and password {$password}",
            );

            return $organization;
        });
    }

    public function setStatus(int $id, OrganizationStatus $status, int $adminId): Organization
    {
        $wasActive = false;

        $organization = DB::transaction(function () use ($id, $status, $adminId, &$wasActive): Organization {
            $organization = Organization::query()->lockForUpdate()->findOrFail($id);
            $from = $organization->status;
            $wasActive = $organization->isActive();

            $organization->update([
                'status' => $status,
                'verified_at' => $status === OrganizationStatus::Active ? ($organization->verified_at ?? now()) : $organization->verified_at,
            ]);

            $this->activity->log($organization->id, $adminId, 'organization.status', $organization, ['from' => $from->value, 'to' => $status->value]);

            return $organization;
        });

        $this->directory->forgetOrganization($organization->id);
        $this->pages->forget($organization);

        // Suspension hides the catalog on member devices; reactivation brings it back.
        if ($wasActive !== $organization->isActive()) {
            OrgDrugFanout::dispatch($organization->id, $organization->isActive() ? 'upsert' : 'delete');
        }

        // A suspended organization's seats stop counting at once.
        if ($wasActive && ! $organization->isActive()) {
            OrganizationDoctor::query()->where('organization_id', $organization->id)->whereNotNull('subscription_id')->pluck('doctor_id')
                ->each(fn ($doctorId) => $this->billing->recheck((int) $doctorId));
        }

        return $organization;
    }

    public function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'organization';
        $slug = $base;

        for ($counter = 2; Organization::query()->where('slug', $slug)->exists(); $counter++) {
            $slug = "{$base}-{$counter}";
        }

        return $slug;
    }
}
