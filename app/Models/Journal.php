<?php

namespace App\Models;

use App\Enums\JournalType;
use Database\Factories\JournalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'entity_id',
    'period_id',
    'transaction_id',
    'journal_number',
    'journal_date',
    'type',
    'description',
    'is_reversed',
    'reversed_journal_id',
    'created_by',
])]
class Journal extends Model
{
    /** @use HasFactory<JournalFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'journal_date' => 'date',
            'type' => JournalType::class,
            'is_reversed' => 'boolean',
        ];
    }

    /**
     * Get the entity that owns this journal.
     *
     * @return BelongsTo<Entity, $this>
     */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /**
     * Get the accounting period for this journal.
     *
     * @return BelongsTo<Period, $this>
     */
    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    /**
     * Get the source daily transaction if this journal was auto-generated.
     *
     * @return BelongsTo<Transaction, $this>
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /**
     * Get the original journal that this reversing journal reverses.
     *
     * @return BelongsTo<Journal, $this>
     */
    public function reversedJournal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'reversed_journal_id');
    }

    /**
     * Get reversing journals that reference this journal.
     *
     * @return HasMany<Journal, $this>
     */
    public function reversingJournals(): HasMany
    {
        return $this->hasMany(Journal::class, 'reversed_journal_id');
    }

    /**
     * Get the user who created this journal entry.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the debit and credit detail lines for this journal.
     *
     * @return HasMany<JournalDetail, $this>
     */
    public function details(): HasMany
    {
        return $this->hasMany(JournalDetail::class, 'journal_id');
    }

    /**
     * Scope journals to a specific entity.
     *
     * @param  Builder<Journal>  $query
     * @return Builder<Journal>
     */
    public function scopeForEntity(Builder $query, int $entityId): Builder
    {
        return $query->where('entity_id', $entityId);
    }

    /**
     * Scope journals created by a specific user.
     *
     * @param  Builder<Journal>  $query
     * @return Builder<Journal>
     */
    public function scopeCreatedBy(Builder $query, int $userId): Builder
    {
        return $query->where('created_by', $userId);
    }

    /**
     * Determine whether the journal's total debit equals its total credit in whole Rupiah.
     */
    public function isBalanced(): bool
    {
        $totalDebit = (int) $this->details->sum('debit');
        $totalCredit = (int) $this->details->sum('credit');

        return $totalDebit > 0 && $totalDebit === $totalCredit;
    }
}
