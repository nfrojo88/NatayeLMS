<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Access\Models\Role;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Personal access tokens for the mobile apps: one token per device,
 * expiring after config('sanctum.expiration') minutes.
 */
class AuthController extends Controller
{
    public function token(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['required', 'string', 'max:100'],
        ]);

        $user = User::where('email', mb_strtolower($data['email']))->first();

        if ($user === null || $user->password === null || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if (! $user->isActive()) {
            throw ValidationException::withMessages(['email' => __('Your account has been suspended.')]);
        }

        $token = $user->createToken($data['device_name'], ['*'], now()->addMinutes((int) config('sanctum.expiration')));

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'user' => $this->profile($user),
        ], 201);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json(['message' => __('Signed out.')]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->profile($request->user())]);
    }

    /**
     * @return array<string, mixed>
     */
    private function profile(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'schools' => $user->accessibleMemberships()->with(['school', 'roles'])->get()
                ->map(fn (SchoolMembership $m) => [
                    'id' => $m->school_id,
                    'name' => $m->school->name,
                    'roles' => $m->roles->map(fn (Role $r) => $r->code)->values(),
                ])->values(),
        ];
    }
}
