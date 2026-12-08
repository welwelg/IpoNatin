<?php

namespace App\Models;

use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $workspace_id
 * @property int|null $created_by
 * @property string $kind
 * @property int $account_id
 * @property int|null $destination_account_id
 * @property int|null $category_id
 * @property int|null $fee_category_id
 * @property int $amount_minor
 * @property int $fee_minor
 * @property string $occurred_on
 * @property string|null $note
 * @property-read User|null $creator
 */
#[Fillable(['kind', 'account_id', 'destination_account_id', 'category_id', 'fee_category_id', 'amount_minor', 'fee_minor', 'occurred_on', 'note'])]
class Transaction extends Model
{
    public const array KINDS = ['income', 'expense', 'transfer'];

    /** @use HasFactory<TransactionFactory> */
    use HasFactory;

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<TransactionEntry, $this> */
    public function entries(): HasMany
    {
        return $this->hasMany(TransactionEntry::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount_minor' => 'integer', 'fee_minor' => 'integer'];
    }
}
