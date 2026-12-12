<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\SavingsGoalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $workspace_id
 * @property string $name
 * @property int $target_minor
 * @property int|null $allocations_sum_amount_minor
 * @property int|null $entries_sum_amount_minor
 * @property string|null $achievement_id
 * @property CarbonImmutable|null $achieved_at
 * @property string|null $achievement_source
 * @property-read Collection<int, SavingsAllocation> $allocations
 */
#[Fillable(['name', 'target_minor'])]
class SavingsGoal extends Model
{
    /** @use HasFactory<SavingsGoalFactory> */
    use HasFactory;

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return HasMany<SavingsAllocation, $this> */
    public function allocations(): HasMany
    {
        return $this->hasMany(SavingsAllocation::class);
    }

    /** @return HasMany<TransactionEntry, $this> */
    public function entries(): HasMany
    {
        return $this->hasMany(TransactionEntry::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['target_minor' => 'integer', 'achieved_at' => 'immutable_datetime'];
    }
}
