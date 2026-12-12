<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\SavingsAllocation;
use App\Models\SavingsGoal;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SavingsAllocation>
 */
class SavingsAllocationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'savings_goal_id' => fn (array $attributes) => SavingsGoal::factory()->create(['workspace_id' => $attributes['workspace_id']]),
            'account_id' => fn (array $attributes) => Account::factory()->create(['workspace_id' => $attributes['workspace_id'], 'opening_balance_minor' => 100000]),
            'amount_minor' => 10000,
        ];
    }
}
