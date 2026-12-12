<?php

use App\Http\Middleware\EnsureGoogleIdentity;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\SavingsAllocation;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

beforeEach(function () {
    $this->withoutVite();
});

function budgetSavingsSignIn(TestCase $test, WorkspaceMembership $membership): void
{
    $test->actingAs($membership->user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $membership->user_id]);
}

function recordBudgetActivity(TestCase $test, Account $account, Category $category, array $overrides = []): Transaction
{
    $test->post(route('workspaces.transactions.store', $account->workspace_id), array_replace([
        'account_id' => $account->id, 'kind' => $category->kind, 'category_id' => $category->id,
        'amount' => '100', 'occurred_on' => '2026-12-08',
    ], $overrides))->assertSessionHasNoErrors()->assertRedirect();

    return Transaction::query()->latest('id')->firstOrFail();
}

test('both partners set one shared expense category budget per month and can replace it', function () {
    $workspace = Workspace::factory()->create();
    $members = WorkspaceMembership::factory()->count(2)->for($workspace)->create();
    $category = Category::factory()->for($workspace)->create();

    foreach ($members as $index => $membership) {
        budgetSavingsSignIn($this, $membership);
        $this->post(route('workspaces.budgets.store', $workspace), ['category_id' => $category->id, 'month' => '2026-12', 'limit' => $index === 0 ? '100' : '150.25', 'workspace_id' => 999])->assertSessionHasNoErrors()->assertRedirect();
    }

    $this->assertDatabaseCount('budgets', 1);
    $this->assertDatabaseHas('budgets', ['workspace_id' => $workspace->id, 'category_id' => $category->id, 'limit_minor' => 15025]);
    $this->post(route('workspaces.budgets.store', $workspace), ['category_id' => $category->id, 'month' => '2027-01', 'limit' => '0'])->assertSessionHasNoErrors();
    $this->assertDatabaseCount('budgets', 2);
    $this->get(route('dashboard', ['month' => '2026-12']))->assertOk()->assertInertia(fn (Assert $page) => $page->has('budgets', 1)->where('budgets.0.limit_minor', 15025)->where('budgets.0.remaining_minor', 15025));
});

test('budgets expose exact remaining and excess at and above the limit', function (string $limit, string $expense, int $remaining, int $over) {
    $membership = WorkspaceMembership::factory()->create();
    $workspace = $membership->workspace;
    $account = Account::factory()->for($workspace)->create(['opening_balance_minor' => 100000]);
    $category = Category::factory()->for($workspace)->create();
    budgetSavingsSignIn($this, $membership);
    $this->post(route('workspaces.budgets.store', $workspace), ['category_id' => $category->id, 'month' => '2026-12', 'limit' => $limit])->assertSessionHasNoErrors();
    recordBudgetActivity($this, $account, $category, ['amount' => $expense]);

    $this->get(route('dashboard', ['month' => '2026-12']))->assertOk()->assertInertia(fn (Assert $page) => $page->where('budgets.0.remaining_minor', $remaining)->where('budgets.0.over_minor', $over));
})->with(['below' => ['100', '99.99', 1, 0], 'exact' => ['100', '100', 0, 0], 'above' => ['100', '100.01', -1, 1], 'zero' => ['0', '0.01', -1, 1]]);

test('month boundaries and edits recalculate category expenses and single counted transfer fees', function () {
    $this->travelTo(now()->setDate(2026, 12, 31)->setTime(16, 1));
    $membership = WorkspaceMembership::factory()->create();
    $workspace = $membership->workspace;
    $source = Account::factory()->for($workspace)->create(['opening_balance_minor' => 100000]);
    $destination = Account::factory()->for($workspace)->create(['opening_balance_minor' => 20000]);
    $decemberCategory = Category::factory()->for($workspace)->create();
    $januaryCategory = Category::factory()->for($workspace)->create();
    $income = Category::factory()->for($workspace)->create(['kind' => 'income']);
    Budget::factory()->for($workspace)->create(['category_id' => $decemberCategory->id, 'month' => '2026-12', 'limit_minor' => 10000]);
    Budget::factory()->for($workspace)->create(['category_id' => $januaryCategory->id, 'month' => '2027-01', 'limit_minor' => 5000]);
    budgetSavingsSignIn($this, $membership);
    $expense = recordBudgetActivity($this, $source, $decemberCategory, ['amount' => '40', 'occurred_on' => '2026-12-31']);
    $transferPayload = ['kind' => 'transfer', 'account_id' => $source->id, 'destination_account_id' => $destination->id, 'amount' => '300', 'fee' => '10', 'fee_category_id' => $decemberCategory->id, 'occurred_on' => '2026-12-31'];
    $transfer = recordBudgetActivity($this, $source, $decemberCategory, $transferPayload);
    recordBudgetActivity($this, $source, $income, ['amount' => '20', 'occurred_on' => '2027-01-31']);
    recordBudgetActivity($this, $source, $januaryCategory, ['amount' => '1', 'occurred_on' => '2027-02-01']);

    $this->get(route('dashboard', ['month' => '2026-12']))->assertOk()->assertInertia(fn (Assert $page) => $page->where('budgets.0.spent_minor', 5000)->where('summary.expense_minor', 5000)->where('summary.income_minor', 0));
    $this->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('month', '2027-01')->where('summary.income_minor', 2000)->where('summary.expense_minor', 0));
    $this->patch(route('workspaces.transactions.update', [$workspace, $expense]), ['kind' => 'expense', 'account_id' => $source->id, 'category_id' => $januaryCategory->id, 'amount' => '30', 'occurred_on' => '2027-01-01'])->assertSessionHasNoErrors();
    $this->patch(route('workspaces.transactions.update', [$workspace, $transfer]), array_replace($transferPayload, ['amount' => '250', 'fee' => '5', 'fee_category_id' => $januaryCategory->id, 'occurred_on' => '2027-01-01']))->assertSessionHasNoErrors();
    $this->get(route('dashboard', ['month' => '2026-12']))->assertOk()->assertInertia(fn (Assert $page) => $page->where('budgets.0.spent_minor', 0)->where('summary.expense_minor', 0));
    $this->get(route('dashboard', ['month' => '2027-01']))->assertOk()->assertInertia(fn (Assert $page) => $page->where('budgets.0.spent_minor', 3500)->where('summary.expense_minor', 3500)->where('summary.income_minor', 2000)->where('budgets.0.remaining_minor', 1500));
    $this->get(route('finance.show', [$workspace, 'month' => '2027-01']))->assertOk()->assertInertia(fn (Assert $page) => $page->where('summary.expense_minor', 3500)->where('summary.income_minor', 2000));
});

test('allocation and release change availability without changing money or reports', function () {
    $membership = WorkspaceMembership::factory()->create();
    $workspace = $membership->workspace;
    $account = Account::factory()->for($workspace)->create(['opening_balance_minor' => 100000]);
    budgetSavingsSignIn($this, $membership);
    $this->post(route('workspaces.savings-goals.store', $workspace), ['name' => 'Emergency', 'target' => '500'])->assertSessionHasNoErrors();
    $goal = SavingsGoal::query()->sole();
    $this->get(route('dashboard', ['month' => '2026-12']))->assertOk()->assertInertia(fn (Assert $page) => $page->where('summary.available_minor', 100000)->where('goals.0.saved_minor', 0));

    $this->post(route('workspaces.savings-goals.allocations.store', [$workspace, $goal]), ['account_id' => $account->id, 'amount' => '300'])->assertSessionHasNoErrors();
    $this->get(route('dashboard', ['month' => '2026-12']))->assertOk()->assertInertia(fn (Assert $page) => $page->where('summary.balance_minor', 100000)->where('summary.available_minor', 70000)->where('summary.income_minor', 0)->where('summary.expense_minor', 0)->where('goals.0.saved_minor', 30000)->where('goals.0.remaining_minor', 20000)->where('goals.0.progress_percent', 60));
    $this->post(route('workspaces.savings-goals.allocations.store', [$workspace, $goal]), ['account_id' => $account->id, 'amount' => '200'])->assertSessionHasNoErrors();
    $this->get(route('dashboard', ['month' => '2026-12']))->assertOk()->assertInertia(fn (Assert $page) => $page->where('summary.balance_minor', 100000)->where('summary.available_minor', 80000)->where('goals.0.saved_minor', 20000));
    $this->post(route('workspaces.savings-goals.allocations.store', [$workspace, $goal]), ['account_id' => $account->id, 'amount' => '0'])->assertSessionHasNoErrors();
    $this->assertDatabaseCount('savings_allocations', 0);
    $this->assertDatabaseCount('transactions', 0);
    $this->assertDatabaseCount('transaction_entries', 0);
    $this->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('summary.balance_minor', 100000)->where('summary.available_minor', 100000));
});

test('multiple goals and holding accounts share funds without double reservation and assignment is idempotent', function () {
    $membership = WorkspaceMembership::factory()->create();
    $workspace = $membership->workspace;
    $first = Account::factory()->for($workspace)->create(['opening_balance_minor' => 100000]);
    $second = Account::factory()->for($workspace)->create(['opening_balance_minor' => 50000]);
    $goal = SavingsGoal::factory()->for($workspace)->create(['target_minor' => 10000]);
    $otherGoal = SavingsGoal::factory()->for($workspace)->create();
    budgetSavingsSignIn($this, $membership);
    foreach (range(1, 2) as $attempt) {
        $this->post(route('workspaces.savings-goals.allocations.store', [$workspace, $goal]), ['account_id' => $first->id, 'amount' => '700'])->assertSessionHasNoErrors();
    }
    $this->assertDatabaseCount('savings_allocations', 1);
    $this->post(route('workspaces.savings-goals.allocations.store', [$workspace, $otherGoal]), ['account_id' => $first->id, 'amount' => '300.01'])->assertSessionHasErrors('amount');
    $this->assertDatabaseCount('savings_allocations', 1);
    $this->post(route('workspaces.savings-goals.allocations.store', [$workspace, $otherGoal]), ['account_id' => $first->id, 'amount' => '300'])->assertSessionHasNoErrors();
    $this->post(route('workspaces.savings-goals.allocations.store', [$workspace, $goal]), ['account_id' => $second->id, 'amount' => '200'])->assertSessionHasNoErrors();
    $this->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('summary.balance_minor', 150000)->where('summary.available_minor', 30000)->where('summary.reserved_minor', 120000)->where('summary.savings_saved_minor', 120000)->where('goals.0.saved_minor', 90000)->where('goals.0.remaining_minor', 0)->where('goals.0.progress_percent', 100)->has('goals.0.allocations', 2));
    $this->patch(route('workspaces.savings-goals.update', [$workspace, $goal]), ['name' => 'Renamed', 'target' => '50'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('savings_goals', ['id' => $goal->id, 'name' => 'Renamed', 'target_minor' => 5000]);
    $this->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('summary.available_minor', 30000)->where('goals.0.saved_minor', 90000));
});

test('spending transfers and opening balance edits cannot consume reserved savings', function (string $operation) {
    $membership = WorkspaceMembership::factory()->create();
    $workspace = $membership->workspace;
    $source = Account::factory()->for($workspace)->create(['opening_balance_minor' => 100000]);
    $destination = Account::factory()->for($workspace)->create();
    $category = Category::factory()->for($workspace)->create();
    $goal = SavingsGoal::factory()->for($workspace)->create();
    SavingsAllocation::factory()->for($goal)->create(['workspace_id' => $workspace->id, 'account_id' => $source->id, 'amount_minor' => 30000]);
    budgetSavingsSignIn($this, $membership);
    if ($operation === 'opening') {
        $this->patch(route('workspaces.accounts.update', [$workspace, $source]), ['provider' => 'Cash', 'nickname' => 'Wallet', 'opening_balance' => '299.99'])->assertSessionHasErrors('opening_balance');
    } else {
        $payload = ['kind' => 'expense', 'account_id' => $source->id, 'category_id' => $category->id, 'amount' => '700.01', 'occurred_on' => '2026-12-08'];
        if ($operation === 'transfer fee') {
            $payload = array_replace($payload, ['kind' => 'transfer', 'destination_account_id' => $destination->id, 'amount' => '700', 'fee' => '0.01', 'fee_category_id' => $category->id]);
        }
        $this->post(route('workspaces.transactions.store', $workspace), $payload)->assertSessionHasErrors(['amount' => 'This change would spend reserved savings. Release an allocation first.']);
    }
    $this->assertDatabaseCount('transactions', 0);
    $this->assertDatabaseCount('transaction_entries', 0);
    $this->assertDatabaseHas('accounts', ['id' => $source->id, 'opening_balance_minor' => 100000]);
    $this->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('summary.balance_minor', 100000)->where('summary.available_minor', 70000));
})->with(['expense', 'transfer fee', 'opening']);

test('spending exactly the unreserved balance succeeds and a release allows later transfers', function () {
    $membership = WorkspaceMembership::factory()->create();
    $workspace = $membership->workspace;
    $source = Account::factory()->for($workspace)->create(['opening_balance_minor' => 100000]);
    $destination = Account::factory()->for($workspace)->create();
    $category = Category::factory()->for($workspace)->create();
    $goal = SavingsGoal::factory()->for($workspace)->create();
    SavingsAllocation::factory()->for($goal)->create(['workspace_id' => $workspace->id, 'account_id' => $source->id, 'amount_minor' => 30000]);
    budgetSavingsSignIn($this, $membership);
    recordBudgetActivity($this, $source, $category, ['kind' => 'transfer', 'destination_account_id' => $destination->id, 'amount' => '690', 'fee' => '10', 'fee_category_id' => $category->id]);
    $this->get(route('dashboard', ['month' => '2026-12']))->assertOk()->assertInertia(fn (Assert $page) => $page->where('summary.balance_minor', 99000)->where('summary.available_minor', 69000)->where('summary.expense_minor', 1000));
    $this->post(route('workspaces.savings-goals.allocations.store', [$workspace, $goal]), ['account_id' => $source->id, 'amount' => '0'])->assertSessionHasNoErrors();
    recordBudgetActivity($this, $source, $category, ['kind' => 'transfer', 'destination_account_id' => $destination->id, 'amount' => '300']);
    $this->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('summary.balance_minor', 99000)->where('summary.available_minor', 99000));
});

test('editing income cannot remove backing from an allocated account but date changes are allowed', function () {
    $membership = WorkspaceMembership::factory()->create();
    $workspace = $membership->workspace;
    $account = Account::factory()->for($workspace)->create();
    $other = Account::factory()->for($workspace)->create();
    $income = Category::factory()->for($workspace)->create(['kind' => 'income']);
    $goal = SavingsGoal::factory()->for($workspace)->create();
    budgetSavingsSignIn($this, $membership);
    $record = recordBudgetActivity($this, $account, $income, ['amount' => '500']);
    $this->post(route('workspaces.savings-goals.allocations.store', [$workspace, $goal]), ['account_id' => $account->id, 'amount' => '400'])->assertSessionHasNoErrors();
    $payload = ['kind' => 'income', 'account_id' => $account->id, 'category_id' => $income->id, 'amount' => '300', 'occurred_on' => '2026-12-08'];
    $this->patch(route('workspaces.transactions.update', [$workspace, $record]), $payload)->assertSessionHasErrors('amount');
    $this->patch(route('workspaces.transactions.update', [$workspace, $record]), array_replace($payload, ['amount' => '500', 'account_id' => $other->id]))->assertSessionHasErrors('amount');
    $this->assertDatabaseHas('transactions', ['id' => $record->id, 'account_id' => $account->id, 'amount_minor' => 50000]);
    $this->assertDatabaseCount('transaction_entries', 1);
    $this->patch(route('workspaces.transactions.update', [$workspace, $record]), array_replace($payload, ['amount' => '500', 'occurred_on' => '2027-01-01']))->assertSessionHasNoErrors();
    $this->get(route('dashboard', ['month' => '2026-12']))->assertOk()->assertInertia(fn (Assert $page) => $page->where('summary.income_minor', 0)->where('summary.available_minor', 10000));
    $this->get(route('dashboard', ['month' => '2027-01']))->assertOk()->assertInertia(fn (Assert $page) => $page->where('summary.income_minor', 50000)->where('summary.available_minor', 10000));
});

test('editing a transfer protects savings at its old destination and rolls back all fee effects', function () {
    $membership = WorkspaceMembership::factory()->create();
    $workspace = $membership->workspace;
    $source = Account::factory()->for($workspace)->create(['opening_balance_minor' => 100000]);
    $destination = Account::factory()->for($workspace)->create(['opening_balance_minor' => 20000]);
    $third = Account::factory()->for($workspace)->create();
    $expense = Category::factory()->for($workspace)->create();
    $goal = SavingsGoal::factory()->for($workspace)->create();
    budgetSavingsSignIn($this, $membership);
    $payload = ['kind' => 'transfer', 'account_id' => $source->id, 'destination_account_id' => $destination->id, 'amount' => '300', 'fee' => '10', 'fee_category_id' => $expense->id, 'occurred_on' => '2026-12-08'];
    $record = recordBudgetActivity($this, $source, $expense, $payload);
    $this->post(route('workspaces.savings-goals.allocations.store', [$workspace, $goal]), ['account_id' => $destination->id, 'amount' => '400'])->assertSessionHasNoErrors();
    $this->patch(route('workspaces.transactions.update', [$workspace, $record]), array_replace($payload, ['amount' => '250', 'fee' => '5']))->assertSessionHasNoErrors();
    $this->patch(route('workspaces.transactions.update', [$workspace, $record]), array_replace($payload, ['amount' => '100', 'fee' => '0']))->assertSessionHasErrors('amount');
    $this->patch(route('workspaces.transactions.update', [$workspace, $record]), array_replace($payload, ['destination_account_id' => $third->id]))->assertSessionHasErrors('amount');
    $this->assertDatabaseCount('transaction_entries', 3);
    $this->assertDatabaseHas('transactions', ['id' => $record->id, 'amount_minor' => 25000, 'fee_minor' => 500, 'destination_account_id' => $destination->id]);
    $this->get(route('dashboard', ['month' => '2026-12']))->assertOk()->assertInertia(fn (Assert $page) => $page->where('summary.balance_minor', 119500)->where('summary.available_minor', 79500)->where('summary.expense_minor', 500));
});

test('budget and savings references and dashboard records stay inside the signed in workspace', function () {
    $membership = WorkspaceMembership::factory()->create();
    $foreignMember = WorkspaceMembership::factory()->create();
    $foreignWorkspace = $foreignMember->workspace;
    $foreignGoal = SavingsGoal::factory()->for($foreignWorkspace)->create();
    $foreignAccount = Account::factory()->for($foreignWorkspace)->create(['opening_balance_minor' => 100000]);
    $foreignCategory = Category::factory()->for($foreignWorkspace)->create();
    Budget::factory()->for($foreignWorkspace)->create(['category_id' => $foreignCategory->id]);
    $ownGoal = SavingsGoal::factory()->create(['workspace_id' => $membership->workspace_id]);
    budgetSavingsSignIn($this, $membership);

    $this->post(route('workspaces.budgets.store', $foreignWorkspace), [])->assertNotFound();
    $this->post(route('workspaces.savings-goals.store', $foreignWorkspace), [])->assertNotFound();
    $this->patch(route('workspaces.savings-goals.update', [$foreignWorkspace, $foreignGoal]), [])->assertNotFound();
    $this->post(route('workspaces.savings-goals.allocations.store', [$foreignWorkspace, $foreignGoal]), [])->assertNotFound();
    $this->patch(route('workspaces.savings-goals.update', [$membership->workspace_id, $foreignGoal]), [])->assertNotFound();
    $this->post(route('workspaces.savings-goals.allocations.store', [$membership->workspace_id, $foreignGoal]), [])->assertNotFound();
    $this->post(route('workspaces.budgets.store', $membership->workspace_id), ['category_id' => $foreignCategory->id, 'month' => '2026-12', 'limit' => '100'])->assertSessionHasErrors('category_id');
    $this->post(route('workspaces.savings-goals.allocations.store', [$membership->workspace_id, $ownGoal]), ['account_id' => $foreignAccount->id, 'amount' => '100'])->assertSessionHasErrors('account_id');
    $this->get(route('dashboard', ['workspace_id' => $foreignWorkspace->id, 'month' => '2026-12']))->assertOk()->assertInertia(fn (Assert $page) => $page->where('workspace.id', $membership->workspace_id)->has('accounts', 0)->has('budgets', 0)->has('goals', 1)->has('recentTransactions', 0)->where('summary.balance_minor', 0));
    $this->assertDatabaseCount('budgets', 1);
    $this->assertDatabaseCount('savings_allocations', 0);
});

test('increasing an existing allocation beyond availability restores its prior value', function () {
    $membership = WorkspaceMembership::factory()->create();
    $workspace = $membership->workspace;
    $account = Account::factory()->for($workspace)->create(['opening_balance_minor' => 100000]);
    $goal = SavingsGoal::factory()->for($workspace)->create();
    $otherGoal = SavingsGoal::factory()->for($workspace)->create();
    SavingsAllocation::factory()->for($goal)->create(['workspace_id' => $workspace->id, 'account_id' => $account->id, 'amount_minor' => 30000]);
    SavingsAllocation::factory()->for($otherGoal)->create(['workspace_id' => $workspace->id, 'account_id' => $account->id, 'amount_minor' => 60000]);
    budgetSavingsSignIn($this, $membership);

    $this->post(route('workspaces.savings-goals.allocations.store', [$workspace, $goal]), ['account_id' => $account->id, 'amount' => '400.01'])->assertSessionHasErrors('amount');

    $this->assertDatabaseCount('savings_allocations', 2);
    $this->assertDatabaseHas('savings_allocations', ['savings_goal_id' => $goal->id, 'account_id' => $account->id, 'amount_minor' => 30000]);
    $this->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('summary.balance_minor', 100000)->where('summary.reserved_minor', 90000)->where('summary.available_minor', 10000));
    $this->post(route('workspaces.savings-goals.allocations.store', [$workspace, $goal]), ['account_id' => $account->id, 'amount' => '400'])->assertSessionHasNoErrors();
    $this->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('summary.balance_minor', 100000)->where('summary.available_minor', 0)->where('goals.0.saved_minor', 40000));
});

test('expense edits that would spend savings retain the old record budget and ledger', function () {
    $membership = WorkspaceMembership::factory()->create();
    $workspace = $membership->workspace;
    $account = Account::factory()->for($workspace)->create(['opening_balance_minor' => 100000]);
    $category = Category::factory()->for($workspace)->create();
    $otherCategory = Category::factory()->for($workspace)->create();
    $goal = SavingsGoal::factory()->for($workspace)->create();
    Budget::factory()->for($workspace)->create(['category_id' => $category->id, 'month' => '2026-12', 'limit_minor' => 20000]);
    budgetSavingsSignIn($this, $membership);
    $record = recordBudgetActivity($this, $account, $category, ['amount' => '100']);
    $this->post(route('workspaces.savings-goals.allocations.store', [$workspace, $goal]), ['account_id' => $account->id, 'amount' => '300'])->assertSessionHasNoErrors();

    $this->patch(route('workspaces.transactions.update', [$workspace, $record]), ['kind' => 'expense', 'account_id' => $account->id, 'category_id' => $otherCategory->id, 'amount' => '700.01', 'occurred_on' => '2027-01-01'])->assertSessionHasErrors('amount');

    $this->assertDatabaseHas('transactions', ['id' => $record->id, 'amount_minor' => 10000, 'category_id' => $category->id, 'occurred_on' => '2026-12-08']);
    $this->assertDatabaseCount('transaction_entries', 1);
    $this->get(route('dashboard', ['month' => '2026-12']))->assertOk()->assertInertia(fn (Assert $page) => $page->where('summary.balance_minor', 90000)->where('summary.available_minor', 60000)->where('summary.expense_minor', 10000)->where('budgets.0.spent_minor', 10000));
});

test('f4 endpoints reject unauthenticated writes without creating records', function () {
    $goal = SavingsGoal::factory()->create();
    $this->post(route('workspaces.budgets.store', $goal->workspace_id), [])->assertRedirect(route('login'));
    $this->post(route('workspaces.savings-goals.store', $goal->workspace_id), [])->assertRedirect(route('login'));
    $this->post(route('workspaces.savings-goals.allocations.store', [$goal->workspace_id, $goal]), [])->assertRedirect(route('login'));
    $this->assertDatabaseCount('budgets', 0);
    $this->assertDatabaseCount('savings_allocations', 0);
});

test('financial planning inputs reject malformed precision months categories and targets', function (string $case, string $field) {
    $membership = WorkspaceMembership::factory()->create();
    $workspace = $membership->workspace;
    $category = Category::factory()->for($workspace)->create(['kind' => $case === 'income category' ? 'income' : 'expense']);
    $account = Account::factory()->for($workspace)->create(['opening_balance_minor' => 100000]);
    $goal = SavingsGoal::factory()->for($workspace)->create();
    budgetSavingsSignIn($this, $membership);

    if (str_starts_with($case, 'goal')) {
        $payload = ['name' => 'Trip', 'target' => '100'];
        $payload[$field] = match ($case) {
            'goal zero' => '0', 'goal empty' => '', 'goal precision' => '1.001'
        };
        $this->post(route('workspaces.savings-goals.store', $workspace), $payload)->assertSessionHasErrors($field);
        $this->assertDatabaseCount('savings_goals', 1);
    } elseif (str_starts_with($case, 'allocation')) {
        $amount = match ($case) {
            'allocation negative' => '-1', 'allocation precision' => '0.001', 'allocation oversized' => '1000000000', 'allocation unavailable' => '1000.01'
        };
        $this->post(route('workspaces.savings-goals.allocations.store', [$workspace, $goal]), ['account_id' => $account->id, 'amount' => $amount])->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('savings_allocations', 0);
    } else {
        $payload = ['category_id' => $category->id, 'month' => '2026-12', 'limit' => '100'];
        if ($case !== 'income category') {
            $payload[$field] = match ($case) {
                'negative limit' => '-1', 'precision' => '1.001', 'scientific' => '1e3', 'invalid month' => '2026-13'
            };
        }
        $this->post(route('workspaces.budgets.store', $workspace), $payload)->assertSessionHasErrors($field);
        $this->assertDatabaseCount('budgets', 0);
    }
})->with([
    ['negative limit', 'limit'], ['precision', 'limit'], ['scientific', 'limit'], ['invalid month', 'month'], ['income category', 'category_id'],
    ['goal zero', 'target'], ['goal empty', 'name'], ['goal precision', 'target'],
    ['allocation negative', 'amount'], ['allocation precision', 'amount'], ['allocation oversized', 'amount'], ['allocation unavailable', 'amount'],
]);

test('both partners share goal writes while dashboard recent activity is scoped and limited', function () {
    $workspace = Workspace::factory()->create();
    $first = WorkspaceMembership::factory()->for($workspace)->create();
    $partner = WorkspaceMembership::factory()->for($workspace)->create();
    $account = Account::factory()->for($workspace)->create(['opening_balance_minor' => 100000]);
    $category = Category::factory()->for($workspace)->create();
    budgetSavingsSignIn($this, $first);
    $this->post(route('workspaces.savings-goals.store', $workspace), ['name' => 'Trip', 'target' => '500', 'workspace_id' => 999])->assertSessionHasNoErrors();
    $goal = SavingsGoal::query()->sole();
    budgetSavingsSignIn($this, $partner);
    $this->patch(route('workspaces.savings-goals.update', [$workspace, $goal]), ['name' => 'Shared trip', 'target' => '600'])->assertSessionHasNoErrors();
    $this->post(route('workspaces.savings-goals.allocations.store', [$workspace, $goal]), ['account_id' => $account->id, 'amount' => '100'])->assertSessionHasNoErrors();
    foreach (range(1, 6) as $index) {
        recordBudgetActivity($this, $account, $category, ['amount' => '1', 'note' => 'Record '.$index]);
    }
    $this->get(route('dashboard', ['month' => '2026-12']))->assertOk()->assertInertia(fn (Assert $page) => $page->has('recentTransactions', 5)->where('recentTransactions.0.note', 'Record 6')->where('recentTransactions.4.note', 'Record 2')->where('summary.balance_minor', 99400)->where('summary.available_minor', 89400)->where('summary.expense_minor', 600)->where('goals.0.name', 'Shared trip'));
});
