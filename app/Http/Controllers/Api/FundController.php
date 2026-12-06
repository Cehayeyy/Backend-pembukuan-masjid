<?php

namespace App\Http\Controllers\Api;

use App\Enums\FundRestrictionType;
use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use App\Models\Fund;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class FundController extends Controller
{
    /**
     * List all funds belonging to the authenticated user's entity with live cash summary.
     */
    public function index(Request $request): JsonResponse
    {
        $entityId = $request->user()->entity_id;

        $funds = Fund::query()
            ->with('cashAccount:id,code,name')
            ->forEntity($entityId)
            ->when(
                $request->has('is_active'),
                fn ($query) => $query->where('is_active', $request->boolean('is_active'))
            )
            ->orderByDesc('is_active')
            ->orderBy('restriction_type')
            ->orderBy('name')
            ->get();

        $cashMovements = DB::table('journal_details as jd')
            ->join('journals as j', 'j.id', '=', 'jd.journal_id')
            ->join('chart_of_accounts as coa', 'coa.id', '=', 'jd.account_id')
            ->where('j.entity_id', $entityId)
            ->whereIn('coa.code', ['1-101', '1-111', '1-112'])
            ->groupBy('jd.fund_id')
            ->select(
                'jd.fund_id',
                DB::raw('COALESCE(SUM(jd.debit), 0) as cash_in'),
                DB::raw('COALESCE(SUM(jd.credit), 0) as cash_out')
            )
            ->get()
            ->keyBy('fund_id');

        $data = $funds->map(function (Fund $fund) use ($cashMovements): array {
            $mov = $cashMovements->get($fund->id);
            $cashIn = (int) ($mov->cash_in ?? 0);
            $cashOut = (int) ($mov->cash_out ?? 0);

            return [
                'id' => $fund->id,
                'entity_id' => $fund->entity_id,
                'name' => $fund->name,
                'restriction_type' => $fund->restriction_type->value,
                'purpose' => $fund->purpose,
                'deadline_date' => $fund->deadline_date?->toDateString(),
                'cash_account_id' => $fund->cash_account_id,
                'cash_account_code' => $fund->cashAccount?->code,
                'cash_account_name' => $fund->cashAccount?->name,
                'is_active' => $fund->is_active,
                'cash_in' => $cashIn,
                'cash_out' => $cashOut,
                'cash_balance' => $cashIn - $cashOut,
            ];
        });

        return response()->json(['data' => $data]);
    }

    /**
     * Create a new fund (e.g., temporary restricted program/committee fund).
     */
    public function store(Request $request): JsonResponse
    {
        $entityId = $request->user()->entity_id;

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('funds', 'name')->where(
                    fn (Builder $query): Builder => $query->where('entity_id', $entityId)
                ),
            ],
            'restriction_type' => ['required', Rule::enum(FundRestrictionType::class)],
            'purpose' => ['nullable', 'string', 'max:1000'],
            'deadline_date' => ['nullable', 'date'],
            'cash_account_id' => [
                'required',
                'integer',
                Rule::exists('chart_of_accounts', 'id')->where(
                    fn (Builder $query): Builder => $query->where('entity_id', $entityId)
                ),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $cashAccount = ChartOfAccount::query()
            ->forEntity($entityId)
            ->findOrFail($validated['cash_account_id']);

        $fund = Fund::query()->create([
            'entity_id' => $entityId,
            'name' => $validated['name'],
            'restriction_type' => $validated['restriction_type'],
            'purpose' => $validated['purpose'] ?? null,
            'deadline_date' => $validated['deadline_date'] ?? null,
            'cash_account_id' => $cashAccount->id,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'message' => 'Kantong dana berhasil ditambahkan.',
            'data' => $fund->load('cashAccount:id,code,name'),
        ], Response::HTTP_CREATED);
    }

    /**
     * Update an existing fund.
     */
    public function update(Request $request, int $fund): JsonResponse
    {
        $entityId = $request->user()->entity_id;

        $fundModel = Fund::query()
            ->forEntity($entityId)
            ->findOrFail($fund);

        $validated = $request->validate([
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('funds', 'name')
                    ->where(fn (Builder $query): Builder => $query->where('entity_id', $entityId))
                    ->ignore($fundModel->id),
            ],
            'restriction_type' => ['sometimes', 'required', Rule::enum(FundRestrictionType::class)],
            'purpose' => ['nullable', 'string', 'max:1000'],
            'deadline_date' => ['nullable', 'date'],
            'cash_account_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('chart_of_accounts', 'id')->where(
                    fn (Builder $query): Builder => $query->where('entity_id', $entityId)
                ),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['is_active']) && ! $validated['is_active'] && $fundModel->restriction_type === FundRestrictionType::Unrestricted) {
            $otherActiveUnrestricted = Fund::query()
                ->forEntity($entityId)
                ->where('id', '!=', $fundModel->id)
                ->where('restriction_type', FundRestrictionType::Unrestricted)
                ->where('is_active', true)
                ->exists();

            if (! $otherActiveUnrestricted) {
                return response()->json([
                    'message' => 'Minimal harus ada satu kantong dana umum (tanpa pembatasan) yang aktif.',
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        $fundModel->update($validated);

        return response()->json([
            'message' => 'Kantong dana berhasil diperbarui.',
            'data' => $fundModel->fresh('cashAccount:id,code,name'),
        ]);
    }

    /**
     * Toggle active status of a fund.
     */
    public function toggleActive(Request $request, int $fund): JsonResponse
    {
        $entityId = $request->user()->entity_id;

        $fundModel = Fund::query()
            ->forEntity($entityId)
            ->findOrFail($fund);

        $targetState = ! $fundModel->is_active;

        if (! $targetState && $fundModel->restriction_type === FundRestrictionType::Unrestricted) {
            $otherActiveUnrestricted = Fund::query()
                ->forEntity($entityId)
                ->where('id', '!=', $fundModel->id)
                ->where('restriction_type', FundRestrictionType::Unrestricted)
                ->where('is_active', true)
                ->exists();

            if (! $otherActiveUnrestricted) {
                return response()->json([
                    'message' => 'Minimal harus ada satu kantong dana umum (tanpa pembatasan) yang aktif.',
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        $fundModel->update(['is_active' => $targetState]);

        return response()->json([
            'message' => $targetState
                ? 'Kantong dana berhasil diaktifkan kembali.'
                : 'Kantong dana berhasil dinonaktifkan.',
            'data' => $fundModel->fresh('cashAccount:id,code,name'),
        ]);
    }
}
