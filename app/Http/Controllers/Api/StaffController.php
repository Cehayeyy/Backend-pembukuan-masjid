<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\StoreStaffRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class StaffController extends Controller
{
    /**
     * List all users belonging to the authenticated admin's entity (excluding self).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $users = User::query()
            ->where('entity_id', $request->user()->entity_id)
            ->where('id', '!=', $request->user()->id)
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return UserResource::collection($users);
    }

    /**
     * Create a new entity user bound to the authenticated admin's entity.
     */
    public function store(StoreStaffRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $staff = User::query()->create([
            'entity_id' => $request->user()->entity_id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'] ?? UserRole::Pembaca->value,
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Akun pengurus/pengguna berhasil ditambahkan.',
            'data' => new UserResource($staff),
        ], Response::HTTP_CREATED);
    }

    /**
     * Update an existing entity user's profile, role, active status, or password.
     */
    public function update(Request $request, int $staff): JsonResponse
    {
        $member = User::query()
            ->where('entity_id', $request->user()->entity_id)
            ->where('id', '!=', $request->user()->id)
            ->findOrFail($staff);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'role' => ['sometimes', 'required', Rule::enum(UserRole::class)],
            'is_active' => ['sometimes', 'boolean'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        DB::transaction(function () use ($member, $validated): void {
            $payload = [];
            if (isset($validated['name'])) {
                $payload['name'] = $validated['name'];
            }
            if (isset($validated['role'])) {
                $payload['role'] = $validated['role'];
            }
            if (array_key_exists('is_active', $validated)) {
                $payload['is_active'] = (bool) $validated['is_active'];
            }
            if (! empty($validated['password'])) {
                $payload['password'] = $validated['password'];
            }

            $member->update($payload);

            if (array_key_exists('is_active', $validated) && ! $validated['is_active']) {
                $member->tokens()->delete();
            }
        });

        return response()->json([
            'message' => 'Data akun pengurus berhasil diperbarui.',
            'data' => new UserResource($member->fresh()),
        ]);
    }

    /**
     * Toggle active status of an entity user.
     */
    public function toggleActive(Request $request, int $staff): JsonResponse
    {
        $member = User::query()
            ->where('entity_id', $request->user()->entity_id)
            ->where('id', '!=', $request->user()->id)
            ->findOrFail($staff);

        $targetState = ! $member->is_active;

        DB::transaction(function () use ($member, $targetState): void {
            $member->update(['is_active' => $targetState]);
            if (! $targetState) {
                $member->tokens()->delete();
            }
        });

        return response()->json([
            'message' => $targetState
                ? 'Akun pengguna berhasil diaktifkan.'
                : 'Akun pengguna berhasil dinonaktifkan.',
            'data' => new UserResource($member->fresh()),
        ]);
    }

    /**
     * Revoke tokens and remove an entity user if they have no accounting records.
     */
    public function destroy(Request $request, int $staff): JsonResponse
    {
        $member = User::query()
            ->where('entity_id', $request->user()->entity_id)
            ->where('id', '!=', $request->user()->id)
            ->findOrFail($staff);

        if ($member->transactions()->exists() || $member->journals()->exists()) {
            return response()->json([
                'message' => 'Pengguna yang sudah memiliki riwayat transaksi atau jurnal tidak dapat dihapus. Nonaktifkan akun sebagai gantinya.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        DB::transaction(function () use ($member): void {
            $member->tokens()->delete();
            $member->delete();
        });

        return response()->json([
            'message' => 'Akun pengguna berhasil dihapus.',
        ], Response::HTTP_OK);
    }
}
