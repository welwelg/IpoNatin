<?php

namespace Database\Factories;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Budget>
 */
class BudgetFactory extends Factory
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
            'category_id' => fn (array $attributes) => Category::factory()->create(['workspace_id' => $attributes['workspace_id'], 'kind' => 'expense']),
            'month' => '2026-12',
            'limit_minor' => 10000,
        ];
    }
}
