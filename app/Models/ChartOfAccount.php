<?php

namespace App\Models;

use App\Enums\AccountGroupType;
use App\Enums\CashFlowCategory;
use App\Enums\NormalBalance;
use App\Enums\RestrictionClass;
use Database\Factories\ChartOfAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'entity_id',
    'code',
    'name',
    'group_type',
    'normal_balance',
    'restriction_class',
    'cash_flow_category',
    'is_system_default',
    'is_active',
])]
class ChartOfAccount extends Model
{
    /** @use HasFactory<ChartOfAccountFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'group_type' => AccountGroupType::class,
            'normal_balance' => NormalBalance::class,
            'restriction_class' => RestrictionClass::class,
            'cash_flow_category' => CashFlowCategory::class,
            'is_system_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the entity that owns this account.
     *
     * @return BelongsTo<Entity, $this>
     */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /**
     * Get all funds that use this account as their default cash account.
     *
     * @return HasMany<Fund, $this>
     */
    public function funds(): HasMany
    {
        return $this->hasMany(Fund::class, 'cash_account_id');
    }

    /**
     * Get all journal detail lines referencing this account.
     *
     * @return HasMany<JournalDetail, $this>
     */
    public function journalDetails(): HasMany
    {
        return $this->hasMany(JournalDetail::class, 'account_id');
    }

    /**
     * Scope accounts to a specific entity.
     *
     * @param  Builder<ChartOfAccount>  $query
     * @return Builder<ChartOfAccount>
     */
    public function scopeForEntity(Builder $query, int $entityId): Builder
    {
        return $query->where('entity_id', $entityId);
    }

    /**
     * Scope accounts by ISAK 335 group type.
     *
     * @param  Builder<ChartOfAccount>  $query
     * @return Builder<ChartOfAccount>
     */
    public function scopeOfGroupType(Builder $query, AccountGroupType $groupType): Builder
    {
        return $query->where('group_type', $groupType);
    }

    /**
     * Scope only active accounts.
     *
     * @param  Builder<ChartOfAccount>  $query
     * @return Builder<ChartOfAccount>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
