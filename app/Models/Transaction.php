<?php

namespace App\Models;

use App\Enums\FunctionTag;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'entity_id',
    'period_id',
    'transaction_date',
    'reference_number',
    'type',
    'fund_id',
    'party_id',
    'source_account_id',
    'destination_account_id',
    'expense_account_id',
    'function_tag',
    'amount',
    'description',
    'attachment_path',
    'status',
    'created_by',
    'approved_by',
])]
class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'type' => TransactionType::class,
            'function_tag' => FunctionTag::class,
            'amount' => 'integer',
            'status' => TransactionStatus::class,
        ];
    }

    /**
     * Get the entity that owns this transaction.
     *
     * @return BelongsTo<Entity, $this>
     */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /**
     * Get the accounting period for this transaction.
     *
     * @return BelongsTo<Period, $this>
     */
    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    /**
     * Get the ISAK 335 fund associated with this transaction.
     *
     * @return BelongsTo<Fund, $this>
     */
    public function fund(): BelongsTo
    {
        return $this->belongsTo(Fund::class);
    }

    /**
     * Get the party (donor, supplier, or staff) associated with this transaction.
     *
     * @return BelongsTo<Party, $this>
     */
    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    /**
     * Get the source cash/bank or revenue account.
     *
     * @return BelongsTo<ChartOfAccount, $this>
     */
    public function sourceAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'source_account_id');
    }

    /**
     * Get the destination cash/bank account.
     *
     * @return BelongsTo<ChartOfAccount, $this>
     */
    public function destinationAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'destination_account_id');
    }

    /**
     * Get the expense or allocation account.
     *
     * @return BelongsTo<ChartOfAccount, $this>
     */
    public function expenseAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'expense_account_id');
    }

    /**
     * Get the user who created this transaction.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who approved this transaction.
     *
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Get all journals generated from this transaction (including reversing journals).
     *
     * @return HasMany<Journal, $this>
     */
    public function journals(): HasMany
    {
        return $this->hasMany(Journal::class);
    }

    /**
     * Scope transactions to a specific entity.
     *
     * @param  Builder<Transaction>  $query
     * @return Builder<Transaction>
     */
    public function scopeForEntity(Builder $query, int $entityId): Builder
    {
        return $query->where('entity_id', $entityId);
    }
}
