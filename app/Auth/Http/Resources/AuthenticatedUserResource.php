<?php

namespace App\Auth\Http\Resources;

use App\Auth\Models\User;
use App\Registry\Access\RolesInForce;
use App\Registry\Models\SiteRole;
use App\Registry\Models\TenantRole;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What a user reads about their own account: never use it for another user.
 *
 * @mixin User
 */
class AuthenticatedUserResource extends JsonResource
{
    public function __construct(User $user, private readonly RolesInForce $roles)
    {
        parent::__construct($user);
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'     => $this->id,
            'name'   => $this->name,
            'email'  => $this->email,
            'person' => $this->person === null ? null : [
                'id'              => $this->person->id,
                'name'            => $this->person->name,
                'document_number' => $this->person->document_number,
                'email'           => $this->person->email,
                'phone'           => $this->person->phone,
            ],
            'tenant_roles' => array_map(fn (TenantRole $role): array => [
                'role'      => $role->role,
                'starts_on' => $role->starts_on->toDateString(),
                'ends_on'   => $role->ends_on?->toDateString(),
            ], $this->roles->tenantRoles),
            'site_roles' => array_map(fn (SiteRole $role): array => [
                'role'          => $role->role,
                'site_id'       => $role->site_id,
                'department_id' => $role->department_id,
                'starts_on'     => $role->starts_on->toDateString(),
                'ends_on'       => $role->ends_on?->toDateString(),
            ], $this->roles->siteRoles),
        ];
    }
}
