<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $workspace_id
 * @property int|null $created_by
 * @property string $kind
 * @property int|null $account_id
 * @property int|null $destination_account_id
 * @property int|null $category_id
 * @property int|null $fee_category_id
 * @property int $amount_minor
 * @property int $fee_minor
 * @property string $occurred_on
 * @property string|null $note
 * @property int|null $savings_goal_id
 * @property int|null $allocation_id
 * @property int|null $reversal_of_id
 * @property string|null $operation_key
 * @property string|null $payload_hash
 * @property CarbonImmutable|null $effective_at
 * @property array{member?: string, source?: string|null, destination?: string|null, goal?: string, category?: string|null, provenance?: string, allocation?: array<string, mixed>}|null $audit
 * @property-read Collection<int, TransactionEntry> $entries
 * @property-read Collection<int, Transaction> $reversals
 * @property-read User|null $creator
 */
#[Fillable(['kind', 'account_id', 'destination_account_id', 'category_id', 'fee_category_id', 'amount_minor', 'fee_minor', 'occurred_on', 'note'])]
class Transaction extends Model
{
    public const array ORDINARY_KINDS = ['income', 'expense', 'transfer'];

    public const array SAVINGS_KINDS = ['savings_in', 'savings_out', 'savings_purchase'];

    public const array KINDS = [...self::ORDINARY_KINDS, ...self::SAVINGS_KINDS, 'savings_opening', 'savings_reversal'];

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

    /** @return HasMany<Transaction, $this> */
    public function reversals(): HasMany
    {
        return $this->hasMany(self::class, 'reversal_of_id');
    }

    /** @return array<string, int|string|null> */
    public function activityData(): array
    {
        return [
            'id' => $this->id, 'kind' => $this->kind, 'account_id' => $this->account_id,
            'destination_account_id' => $this->destination_account_id, 'category_id' => $this->category_id,
            'fee_category_id' => $this->fee_category_id, 'amount_minor' => $this->amount_minor,
            'fee_minor' => $this->fee_minor, 'occurred_on' => $this->occurred_on, 'note' => $this->note,
            'creator' => $this->audit['member'] ?? ($this->allocation_id !== null ? 'System migration · original member unknown' : ($this->creator->name ?? 'Former member')),
            'savings_goal_id' => $this->savings_goal_id,
            'effective_at' => $this->effective_at?->setTimezone('Asia/Manila')->format('Y-m-d H:i:s'),
            'recorded_at' => $this->created_at?->toIso8601String(),
            'source' => $this->audit['source'] ?? null,
            'destination' => $this->audit['destination'] ?? null,
            'goal_name' => $this->audit['goal'] ?? null,
            'reversal_of_id' => $this->reversal_of_id,
            'reversed_by_id' => $this->reversals->first()?->id,
        ];
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount_minor' => 'integer', 'fee_minor' => 'integer', 'audit' => 'array', 'effective_at' => 'immutable_datetime'];
    }
}
