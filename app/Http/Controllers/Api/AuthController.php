<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterEntityRequest;
use App\Http\Resources\UserResource;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    /**
     * Register a new mosque entity, create its bendahara user, and seed ISAK 335 COA & funds.
     */
    public function registerEntity(RegisterEntityRequest $request): JsonResponse
    {
        $validated = $request->validated();

        /** @var array{user: User, token: string} $result */
        $result = DB::transaction(function () use ($validated): array {
            $entity = Entity::query()->create([
                'name' => $validated['entity_name'],
                'address' => $validated['entity_address'] ?? null,
                'phone' => $validated['entity_phone'] ?? null,
                'fiscal_year' => $validated['fiscal_year'] ?? (int) now()->format('Y'),
            ]);

            $user = User::query()->create([
                'entity_id' => $entity->id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => UserRole::Bendahara,
                'is_active' => true,
            ]);

            $tokenName = $validated['device_name'] ?? 'auth-token';
            $token = $user->createToken($tokenName)->plainTextToken;

            return [
                'user' => $user->load('entity'),
                'token' => $token,
            ];
        });

        return response()->json([
            'message' => 'Registrasi entitas masjid berhasil.',
            'token' => $result['token'],
            'token_type' => 'Bearer',
            'user' => new UserResource($result['user']),
        ], Response::HTTP_CREATED);
    }

    /**
     * Authenticate an active user and issue a Sanctum personal access token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::query()
            ->with('entity')
            ->where('email', $validated['email'])
            ->first();

        if ($user === null || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Email atau password salah.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Akun pengguna sedang dinonaktifkan.',
            ], Response::HTTP_FORBIDDEN);
        }

        $tokenName = $validated['device_name'] ?? 'auth-token';
        $token = $user->createToken($tokenName)->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ], Response::HTTP_OK);
    }

    /**
     * Revoke the currently active Sanctum access token.
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json([
            'message' => 'Logout berhasil.',
        ], Response::HTTP_OK);
    }
}
