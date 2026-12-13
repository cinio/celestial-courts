<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\AuthController\ChangePasswordRequest;
use App\Http\Requests\AuthController\LoginRequest;
use App\Http\Requests\AuthController\RegisterRequest;
use App\Http\Requests\AuthController\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = DB::transaction(function () use ($request) {
            $user = User::create($request->only(['name', 'email', 'phone', 'password']));
            $user->assignRole(UserRole::Customer);

            return $user;
        });

        return ApiResponse::success('Registration successful.', $this->withToken($user), 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        return $this->attemptLogin($request);
    }

    /**
     * Login for the owner side of the app: facility owners and their staff.
     */
    public function facilityOwnerLogin(LoginRequest $request): JsonResponse
    {
        return $this->attemptLogin($request, [UserRole::FacilityOwner, UserRole::FacilityStaff]);
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(
            'Authenticated user retrieved successfully.',
            new UserResource($request->user()->load('roles')),
        );
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update($request->validated());

        return ApiResponse::success(
            'Profile updated successfully.',
            new UserResource($user->load('roles')),
        );
    }

    /**
     * Changing the password signs out every other device.
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update(['password' => $request->validated('password')]);

        $current = $user->currentAccessToken();

        $user->tokens()
            ->when($current instanceof PersonalAccessToken, fn ($query) => $query->whereKeyNot($current->getKey()))
            ->delete();

        return ApiResponse::success('Password changed successfully.');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return ApiResponse::success('Logout successful.');
    }

    /**
     * @param  UserRole[]  $allowedRoles  empty = any role
     */
    private function attemptLogin(LoginRequest $request, array $allowedRoles = []): JsonResponse
    {
        $identifier = $request->identifier();

        // An email has an "@"; usernames cannot (see the staff StoreRequest).
        $user = User::where(str_contains($identifier, '@') ? 'email' : 'username', $identifier)->first();

        if (!$user || !Hash::check($request->validated('password'), $user->password)) {
            return ApiResponse::error('Invalid email, username or password.', null, 401);
        }

        if (!$user->is_active) {
            return ApiResponse::error('This account has been deactivated.', null, 403);
        }

        if ($allowedRoles !== [] && !$user->hasRole(...$allowedRoles)) {
            return ApiResponse::error('This account cannot sign in here.', null, 403);
        }

        return ApiResponse::success('Login successful.', $this->withToken($user));
    }

    private function withToken(User $user): array
    {
        return [
            'user' => (new UserResource($user->load('roles')))->resolve(),
            'token' => $user->createToken('mobile')->plainTextToken,
        ];
    }
}
