<?php

namespace App\Http\Controllers\Api;

use App\Enums\AccountGroupType;
use App\Enums\CashFlowCategory;
use App\Enums\RestrictionClass;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\StoreChartOfAccountRequest;
use App\Http\Requests\Account\UpdateChartOfAccountRequest;
use App\Http\Resources\ChartOfAccountResource;
use App\Models\ChartOfAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class AccountController extends Controller
{
    /**
     * List all Chart of Accounts belonging to the authenticated user's entity.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'group_type' => ['nullable', Rule::enum(AccountGroupType::class)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $accounts = ChartOfAccount::query()
            ->forEntity($request->user()->entity_id)
            ->when(
                isset($validated['group_type']),
                fn (Builder $query): Builder => $query->where('group_type', $validated['group_type']),
            )
            ->when(
                array_key_exists('is_active', $validated),
                fn (Builder $query): Builder => $query->where('is_active', (bool) $validated['is_active']),
            )
            ->orderBy('code')
            ->get();

        return ChartOfAccountResource::collection($accounts);
    }

    /**
     * Create a new custom Chart of Account entry for the bendahara's entity.
     */
    public function store(StoreChartOfAccountRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $account = ChartOfAccount::query()->create([
            'entity_id' => $request->user()->entity_id,
            'code' => $validated['code'],
            'name' => $validated['name'],
            'group_type' => $validated['group_type'],
            'normal_balance' => $validated['normal_balance'],
            'restriction_class' => $validated['restriction_class'] ?? RestrictionClass::None->value,
            'cash_flow_category' => $validated['cash_flow_category'] ?? CashFlowCategory::None->value,
            'is_system_default' => false,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'message' => 'Akun berhasil ditambahkan.',
            'data' => new ChartOfAccountResource($account),
        ], Response::HTTP_CREATED);
    }

    /**
     * Update an existing Chart of Account entry belonging to the bendahara's entity.
     */
    public function update(UpdateChartOfAccountRequest $request, int $account): JsonResponse
    {
        $chartOfAccount = ChartOfAccount::query()
            ->forEntity($request->user()->entity_id)
            ->findOrFail($account);

        $chartOfAccount->update($request->validated());

        return response()->json([
            'message' => 'Akun berhasil diperbarui.',
            'data' => new ChartOfAccountResource($chartOfAccount->fresh()),
        ], Response::HTTP_OK);
    }

    /**
     * Delete a custom Chart of Account entry if not system-default and unused in journals.
     */
    public function destroy(Request $request, int $account): JsonResponse
    {
        $chartOfAccount = ChartOfAccount::query()
            ->forEntity($request->user()->entity_id)
            ->findOrFail($account);

        if ($chartOfAccount->is_system_default) {
            return response()->json([
                'message' => 'Akun bawaan sistem (is_system_default) tidak boleh dihapus.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($chartOfAccount->journalDetails()->exists()) {
            return response()->json([
                'message' => 'Akun yang sudah memiliki transaksi jurnal tidak boleh dihapus.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $chartOfAccount->delete();

        return response()->json([
            'message' => 'Akun berhasil dihapus.',
        ], Response::HTTP_OK);
    }
}
