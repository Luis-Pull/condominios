<?php

namespace App\Auth\Http\Controllers;

use App\Auth\Http\Resources\AuthenticatedUserResource;
use App\Auth\Models\User;
use App\Http\Controllers\ApiController;
use App\Registry\Access\RolesInForce;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\AccessToken;

/**
 * The user of the token of the request. The OpenAPI contract of these routes is in App\Auth\Swagger\AuthEndpoints:
 * update both together.
 */
class AuthController extends ApiController
{
    public function me(#[CurrentUser] User $user): JsonResponse
    {
        return $this->success(new AuthenticatedUserResource($user, RolesInForce::for($user)));
    }

    /**
     * Revoke the token of the request and its refresh token. The other tokens of the user, which are of other
     * devices, and the session of the login page stay as they are.
     */
    public function logout(#[CurrentUser] User $user): JsonResponse
    {
        $token = $user->currentAccessToken();

        if ($token instanceof AccessToken) {
            // Both or none: with only the refresh token left, the portal could get a new pair.
            DB::transaction(function () use ($token): void {
                $token->refreshToken?->revoke();
                $token->revoke();
            });
        }

        return $this->noContent();
    }
}
