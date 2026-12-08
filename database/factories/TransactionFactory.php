<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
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
            'created_by' => User::factory()->google(),
            'kind' => 'income',
            'account_id' => fn (array $attributes) => Account::factory()->create(['workspace_id' => $attributes['workspace_id']]),
            'category_id' => fn (array $attributes) => Category::factory()->create(['workspace_id' => $attributes['workspace_id'], 'kind' => 'income']),
            'amount_minor' => 10000,
            'fee_minor' => 0,
            'occurred_on' => '2026-12-08',
            'note' => null,
        ];
    }
}
