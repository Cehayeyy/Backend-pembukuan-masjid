<?php

namespace App\Models;

use App\Enums\FunctionTag;
use Database\Factories\JournalDetailFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['journal_id', 'account_id', 'fund_id', 'function_tag', 'debit', 'credit', 'memo'])]
class JournalDetail extends Model
{
    /** @use HasFactory<JournalDetailFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'function_tag' => FunctionTag::class,
            'debit' => 'integer',
            'credit' => 'integer',
        ];
    }

    /**
     * Get the parent journal header.
     *
     * @return BelongsTo<Journal, $this>
     */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'journal_id');
    }

    /**
     * Get the chart of account associated with this line.
     *
     * @return BelongsTo<ChartOfAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'account_id');
    }

    /**
     * Get the ISAK 335 fund associated with this journal line.
     *
     * @return BelongsTo<Fund, $this>
     */
    public function fund(): BelongsTo
    {
        return $this->belongsTo(Fund::class, 'fund_id');
    }
}
