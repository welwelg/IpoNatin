<?php

namespace App\Models;

use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $workspace_id
 * @property string $provider
 * @property string $nickname
 * @property int $opening_balance_minor
 * @property int|null $entries_sum_amount_minor
 * @property int|null $allocations_sum_amount_minor
 */
#[Fillable(['provider', 'nickname', 'opening_balance_minor'])]
class Account extends Model
{
    public const array PROVIDERS = ['BPI', 'GoTyme', 'MariBank', 'GCash', 'Maya', 'Cash', 'Custom'];

    /** @use HasFactory<AccountFactory> */
    use HasFactory;

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return HasMany<TransactionEntry, $this> */
    public function entries(): HasMany
    {
        return $this->hasMany(TransactionEntry::class);
    }

    /** @return HasMany<SavingsAllocation, $this> */
    public function allocations(): HasMany
    {
        return $this->hasMany(SavingsAllocation::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['opening_balance_minor' => 'integer'];
    }
}
