<?php

namespace App\Modules\Organizations\Actions;

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\ContactVerificationService;
use App\Modules\Organizations\Data\OrganizationApplicationData;
use App\Modules\Organizations\Enums\OrganizationStatus;
use App\Modules\Organizations\Enums\OrganizationType;
use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Services\OrgActivityLogger;
use App\Modules\Organizations\Services\OrganizationAdminService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;

/**
 * A public application: a pending organization and its owner login, reviewed by a Docora admin before it can invite anyone.
 */
final readonly class ApplyForOrganization
{
    public function __construct(
        private OrganizationAdminService $organizations,
        private OrgActivityLogger $activity,
        private ContactVerificationService $verification,
    ) {}

    public function handle(OrganizationApplicationData $data): User
    {
        $owner = DB::transaction(function () use ($data): User {
            $organization = Organization::query()->create([
                'type' => $data->type,
                'name' => $data->name,
                'slug' => $this->organizations->uniqueSlug($data->name),
                'status' => OrganizationStatus::Pending,
                'phone' => $data->phone,
                'email' => $data->email,
                'address' => $data->address,
                'trade_license_no' => $data->trade_license_no,
                'dgda_license_no' => OrganizationType::from($data->type)->needsDrugLicense() ? $data->dgda_license_no : null,
            ]);

            $owner = User::query()->create([
                'name' => $data->owner_name,
                'email' => $data->owner_email,
                'phone' => $data->owner_phone,
                'password' => $data->password,
                'role' => UserRole::Organization,
            ]);

            $organization->members()->create(['user_id' => $owner->id, 'role' => OrgRole::Owner]);
            $this->activity->log($organization->id, $owner->id, 'organization.applied', $organization);

            event(new Registered($owner));

            return $owner;
        });

        $this->verification->issue($owner);

        return $owner;
    }
}
