<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int|null $account_id
 * @property int|null $savings_goal_id
 * @property string $kind
 * @property int $amount_minor
 */
#[Fillable(['workspace_id', 'account_id', 'savings_goal_id', 'kind', 'amount_minor'])]
class TransactionEntry extends Model
{
    public $timestamps = false;

    /** @return BelongsTo<Transaction, $this> */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount_minor' => 'integer'];
    }
}
