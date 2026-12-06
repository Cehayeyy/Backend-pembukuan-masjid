<?php

namespace App\Models;

use App\Enums\FundRestrictionType;
use Database\Factories\FundFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['entity_id', 'name', 'restriction_type', 'purpose', 'deadline_date', 'cash_account_id', 'is_active'])]
class Fund extends Model
{
    /** @use HasFactory<FundFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'restriction_type' => FundRestrictionType::class,
            'deadline_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the entity that owns this fund.
     *
     * @return BelongsTo<Entity, $this>
     */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /**
     * Get the default cash/bank account linked to this fund.
     *
     * @return BelongsTo<ChartOfAccount, $this>
     */
    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'cash_account_id');
    }

    /**
     * Get all transactions recorded under this fund.
     *
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Get all journal detail lines tagged to this fund.
     *
     * @return HasMany<JournalDetail, $this>
     */
    public function journalDetails(): HasMany
    {
        return $this->hasMany(JournalDetail::class);
    }

    /**
     * Scope funds to a specific entity.
     *
     * @param  Builder<Fund>  $query
     * @return Builder<Fund>
     */
    public function scopeForEntity(Builder $query, int $entityId): Builder
    {
        return $query->where('entity_id', $entityId);
    }

    /**
     * Scope only active funds.
     *
     * @param  Builder<Fund>  $query
     * @return Builder<Fund>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
