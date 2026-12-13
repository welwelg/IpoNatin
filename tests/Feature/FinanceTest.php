<?php

use App\Http\Middleware\EnsureGoogleIdentity;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

beforeEach(function () {
    $this->withoutVite();
});

function financeSignIn(TestCase $test, WorkspaceMembership $membership): void
{
    $test->actingAs($membership->user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $membership->user_id]);
}

/** @return array<string, mixed> */
function financePayload(Account $account, Category $category, array $overrides = []): array
{
    return array_replace([
        'kind' => $category->kind,
        'account_id' => $account->id,
        'category_id' => $category->id,
        'amount' => '100.00',
        'occurred_on' => '2026-12-08',
        'note' => 'Shared record',
    ], $overrides);
}

function assertFinanceTotals(TestCase $test, Workspace $workspace, array $balances, int $income, int $expenses, string $month = '2026-12'): void
{
    $test->get(route('finance.show', [$workspace, 'month' => $month]))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('finance/show')
            ->where('accounts', fn ($accounts) => collect($accounts)->pluck('balance_minor', 'id')->all() == $balances)
            ->where('summary.income_minor', $income)->where('summary.expense_minor', $expenses));
}

test('finance requires a google session and redirects members without a workspace to onboarding', function () {
    $workspace = Workspace::factory()->create();
    $this->get(route('finance.index'))->assertRedirect(route('login'));
    $this->post(route('workspaces.accounts.store', $workspace), [])->assertRedirect(route('login'));
    $this->post(route('workspaces.transactions.store', $workspace), [])->assertRedirect(route('login'));
    $user = User::factory()->google()->create();
    $this->actingAs($user)->get(route('finance.index'))->assertRedirect(route('google.redirect'));
    $this->withSession([EnsureGoogleIdentity::SESSION_KEY => $user->id])->get(route('finance.index'))->assertRedirect(route('workspaces.create'));
    $this->assertDatabaseCount('accounts', 0);
});

test('either equal member can create every provider with exact opening balances', function (string $provider) {
    $workspace = Workspace::factory()->create();
    $members = WorkspaceMembership::factory()->count(2)->for($workspace)->create();

    foreach ($members as $index => $member) {
        financeSignIn($this, $member);
        $this->post(route('workspaces.accounts.store', $workspace), [
            'provider' => $provider, 'nickname' => 'Everyday '.$index, 'opening_balance' => '1000.01',
            'workspace_id' => 9999, 'balance_minor' => 999999,
        ])->assertRedirect(route('finance.show', $workspace));
    }

    $this->assertDatabaseCount('accounts', 2);
    $this->assertDatabaseHas('accounts', ['workspace_id' => $workspace->id, 'provider' => $provider, 'opening_balance_minor' => 100001]);
    financeSignIn($this, $members->first());
    $this->get(route('finance.index'))->assertRedirect(route('finance.show', $workspace));
    $this->get(route('finance.show', [$workspace, 'month' => '2026-12']))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('accounts', 2)->where('summary.balance_minor', 200002)->where('summary.income_minor', 0));
})->with(['BPI', 'GoTyme', 'MariBank', 'GCash', 'Maya', 'Cash', 'Custom']);

test('invalid accounts do not save', function (array $overrides, string $field, string $message) {
    $membership = WorkspaceMembership::factory()->create();
    financeSignIn($this, $membership);

    $this->post(route('workspaces.accounts.store', $membership->workspace_id), array_replace([
        'provider' => 'Cash', 'nickname' => 'Wallet', 'opening_balance' => '0',
    ], $overrides))->assertSessionHasErrors([$field => $message]);
    $this->assertDatabaseCount('accounts', 0);
})->with([
    'unknown provider' => [['provider' => 'Other bank'], 'provider', 'The selected provider is invalid.'],
    'missing nickname' => [['nickname' => ''], 'nickname', 'The nickname field is required.'],
    'long nickname' => [['nickname' => str_repeat('x', 101)], 'nickname', 'The nickname field must not be greater than 100 characters.'],
    'fractional centavo' => [['opening_balance' => '0.001'], 'opening_balance', 'The opening balance field format is invalid.'],
    'exponent' => [['opening_balance' => '1e3'], 'opening_balance', 'The opening balance field format is invalid.'],
    'too large' => [['opening_balance' => '1000000000'], 'opening_balance', 'The opening balance field format is invalid.'],
]);

test('income expenses and account edits replace balances without float drift and preserve the creator', function () {
    $workspace = Workspace::factory()->create();
    $first = WorkspaceMembership::factory()->for($workspace)->create();
    $partner = WorkspaceMembership::factory()->for($workspace)->create();
    $source = Account::factory()->for($workspace)->create(['nickname' => 'Source', 'opening_balance_minor' => 100000]);
    $other = Account::factory()->for($workspace)->create(['nickname' => 'Other', 'opening_balance_minor' => 20000]);
    $income = Category::factory()->for($workspace)->create(['kind' => 'income']);
    $expense = Category::factory()->for($workspace)->create();
    $newExpense = Category::factory()->for($workspace)->create();
    financeSignIn($this, $first);
    $this->post(route('workspaces.transactions.store', $workspace), financePayload($source, $income, ['amount' => '0.10', 'created_by' => $partner->user_id, 'workspace_id' => 999]))->assertSessionHasNoErrors()->assertRedirect();
    $this->post(route('workspaces.transactions.store', $workspace), financePayload($source, $expense, ['amount' => '0.20']))->assertSessionHasNoErrors();
    assertFinanceTotals($this, $workspace, [$source->id => 99990, $other->id => 20000], 10, 20);
    $record = Transaction::query()->where('kind', 'income')->sole();
    financeSignIn($this, $partner);

    $this->patch(route('workspaces.transactions.update', [$workspace, $record]), financePayload($other, $newExpense, ['amount' => '25.05', 'occurred_on' => '2027-01-01', 'note' => 'Edited by partner']))->assertSessionHasNoErrors()->assertRedirect();

    $this->assertDatabaseHas('transactions', ['id' => $record->id, 'created_by' => $first->user_id, 'category_id' => $newExpense->id, 'amount_minor' => 2505, 'note' => 'Edited by partner']);
    assertFinanceTotals($this, $workspace, [$source->id => 99980, $other->id => 17495], 0, 20);
    assertFinanceTotals($this, $workspace, [$source->id => 99980, $other->id => 17495], 0, 2505, '2027-01');
    $this->patch(route('workspaces.accounts.update', [$workspace, $other]), ['provider' => 'Custom', 'nickname' => 'Renamed', 'opening_balance' => '-10.00'])->assertSessionHasNoErrors();
    assertFinanceTotals($this, $workspace, [$source->id => 99980, $other->id => -3505], 0, 2505, '2027-01');
});

test('transfer principal is neutral and only the optional source fee reduces total tracked balance', function (string $fee, int $sourceBalance, int $expenses, int $entryCount) {
    $membership = WorkspaceMembership::factory()->create();
    $workspace = $membership->workspace;
    $source = Account::factory()->for($workspace)->create(['opening_balance_minor' => 100000]);
    $destination = Account::factory()->for($workspace)->create(['opening_balance_minor' => 20000]);
    $category = Category::factory()->for($workspace)->create();
    financeSignIn($this, $membership);

    $this->post(route('workspaces.transactions.store', $workspace), financePayload($source, $category, [
        'kind' => 'transfer', 'destination_account_id' => $destination->id, 'amount' => '300.00', 'fee' => $fee, 'fee_category_id' => $category->id,
    ]))->assertSessionHasNoErrors()->assertRedirect();

    $this->assertDatabaseCount('transactions', 1);
    $this->assertDatabaseCount('transaction_entries', $entryCount);
    assertFinanceTotals($this, $workspace, [$source->id => $sourceBalance, $destination->id => 50000], 0, $expenses);
})->with(['no fee' => ['0', 70000, 0, 2], 'with fee' => ['10', 69000, 1000, 3]]);

test('editing an income or expense moves its complete effect to the new account and month', function (string $kind, int $balance, int $income, int $expense) {
    $membership = WorkspaceMembership::factory()->create();
    $workspace = $membership->workspace;
    $source = Account::factory()->for($workspace)->create(['opening_balance_minor' => 100000]);
    $destination = Account::factory()->for($workspace)->create(['opening_balance_minor' => 20000]);
    $category = Category::factory()->for($workspace)->create(['kind' => $kind]);
    $newCategory = Category::factory()->for($workspace)->create(['kind' => $kind]);
    financeSignIn($this, $membership);
    $this->post(route('workspaces.transactions.store', $workspace), financePayload($source, $category, ['amount' => '100']))->assertSessionHasNoErrors();
    $record = Transaction::query()->sole();

    $this->patch(route('workspaces.transactions.update', [$workspace, $record]), financePayload($destination, $newCategory, ['amount' => '250.25', 'occurred_on' => '2027-01-01']))->assertSessionHasNoErrors();

    assertFinanceTotals($this, $workspace, [$source->id => 100000, $destination->id => $balance], 0, 0);
    assertFinanceTotals($this, $workspace, [$source->id => 100000, $destination->id => $balance], $income, $expense, '2027-01');
    $this->assertDatabaseCount('transaction_entries', 1);
    $this->assertDatabaseHas('transactions', ['id' => $record->id, 'category_id' => $newCategory->id, 'created_by' => $membership->user_id]);
})->with(['income' => ['income', 45025, 25025, 0], 'expense and overdraft' => ['expense', -5025, 0, 25025]]);

test('changing a transfer to income clears its destination and fee effects', function () {
    $membership = WorkspaceMembership::factory()->create();
    $workspace = $membership->workspace;
    $source = Account::factory()->for($workspace)->create(['opening_balance_minor' => 100000]);
    $destination = Account::factory()->for($workspace)->create(['opening_balance_minor' => 20000]);
    $expense = Category::factory()->for($workspace)->create();
    $income = Category::factory()->for($workspace)->create(['kind' => 'income']);
    financeSignIn($this, $membership);
    $this->post(route('workspaces.transactions.store', $workspace), financePayload($source, $expense, ['kind' => 'transfer', 'destination_account_id' => $destination->id, 'amount' => '300', 'fee' => '10', 'fee_category_id' => $expense->id]))->assertSessionHasNoErrors();
    $record = Transaction::query()->sole();

    $this->patch(route('workspaces.transactions.update', [$workspace, $record]), financePayload($source, $income, ['amount' => '30', 'destination_account_id' => $destination->id, 'fee' => '10', 'fee_category_id' => $expense->id]))->assertSessionHasNoErrors();

    assertFinanceTotals($this, $workspace, [$source->id => 103000, $destination->id => 20000], 3000, 0);
    $this->assertDatabaseCount('transaction_entries', 1);
    $this->assertDatabaseHas('transactions', ['id' => $record->id, 'destination_account_id' => null, 'fee_category_id' => null, 'fee_minor' => 0]);
});

test('an invalid edit retains the saved transaction and its balances', function () {
    $membership = WorkspaceMembership::factory()->create();
    $workspace = $membership->workspace;
    $account = Account::factory()->for($workspace)->create(['opening_balance_minor' => 100000]);
    $category = Category::factory()->for($workspace)->create();
    financeSignIn($this, $membership);
    $this->post(route('workspaces.transactions.store', $workspace), financePayload($account, $category))->assertSessionHasNoErrors();
    $record = Transaction::query()->sole();

    $this->patch(route('workspaces.transactions.update', [$workspace, $record]), financePayload($account, $category, ['amount' => '-1']))->assertSessionHasErrors('amount');

    assertFinanceTotals($this, $workspace, [$account->id => 90000], 0, 10000);
    $this->assertDatabaseHas('transactions', ['id' => $record->id, 'amount_minor' => 10000]);
});

test('editing transfer amount fee date category and both accounts removes every old effect', function () {
    $membership = WorkspaceMembership::factory()->create();
    $workspace = $membership->workspace;
    $source = Account::factory()->for($workspace)->create(['opening_balance_minor' => 100000]);
    $destination = Account::factory()->for($workspace)->create(['opening_balance_minor' => 20000]);
    $third = Account::factory()->for($workspace)->create(['opening_balance_minor' => 40000]);
    $category = Category::factory()->for($workspace)->create();
    $newCategory = Category::factory()->for($workspace)->create();
    financeSignIn($this, $membership);
    $payload = financePayload($source, $category, ['kind' => 'transfer', 'destination_account_id' => $destination->id, 'amount' => '300', 'fee' => '10', 'fee_category_id' => $category->id]);
    $this->post(route('workspaces.transactions.store', $workspace), $payload)->assertSessionHasNoErrors();
    $record = Transaction::query()->sole();

    $this->patch(route('workspaces.transactions.update', [$workspace, $record]), array_replace($payload, ['amount' => '250', 'fee' => '5']))->assertSessionHasNoErrors();
    assertFinanceTotals($this, $workspace, [$source->id => 74500, $destination->id => 45000, $third->id => 40000], 0, 500);
    $this->patch(route('workspaces.transactions.update', [$workspace, $record]), array_replace($payload, ['account_id' => $destination->id, 'destination_account_id' => $third->id, 'amount' => '50', 'fee' => '2', 'fee_category_id' => $newCategory->id, 'occurred_on' => '2027-01-01']))->assertSessionHasNoErrors();
    assertFinanceTotals($this, $workspace, [$source->id => 100000, $destination->id => 14800, $third->id => 45000], 0, 0);
    assertFinanceTotals($this, $workspace, [$source->id => 100000, $destination->id => 14800, $third->id => 45000], 0, 200, '2027-01');
    $this->assertDatabaseCount('transaction_entries', 3);
    $this->patch(route('workspaces.transactions.update', [$workspace, $record]), array_replace($payload, ['fee' => '0']))->assertSessionHasNoErrors();
    assertFinanceTotals($this, $workspace, [$source->id => 70000, $destination->id => 50000, $third->id => 40000], 0, 0);
    $this->assertDatabaseCount('transaction_entries', 2);
    $this->assertDatabaseHas('transactions', ['id' => $record->id, 'fee_category_id' => null]);
});

test('outsiders cannot list create or edit another workspaces financial records', function () {
    $owner = WorkspaceMembership::factory()->create();
    $outsider = WorkspaceMembership::factory()->create();
    $account = Account::factory()->for($owner->workspace)->create();
    $category = Category::factory()->for($owner->workspace)->create();
    $record = Transaction::factory()->for($owner->workspace)->create();
    financeSignIn($this, $outsider);

    $this->get(route('finance.show', $owner->workspace_id))->assertNotFound();
    $this->post(route('workspaces.accounts.store', $owner->workspace_id), [])->assertNotFound();
    $this->patch(route('workspaces.accounts.update', [$owner->workspace_id, $account]), [])->assertNotFound();
    $this->post(route('workspaces.categories.store', $owner->workspace_id), [])->assertNotFound();
    $this->post(route('workspaces.transactions.store', $owner->workspace_id), financePayload($account, $category))->assertNotFound();
    $this->patch(route('workspaces.transactions.update', [$owner->workspace_id, $record]), [])->assertNotFound();
    $this->get(route('finance.show', [$outsider->workspace_id, 'month' => '2026-12']))->assertOk()->assertInertia(fn (Assert $page) => $page->has('accounts', 0)->has('categories', 0)->has('transactions.data', 0));
    $this->assertDatabaseCount('transactions', 1);
});

test('scoped nested binding rejects foreign accounts and transactions under an owned workspace', function () {
    $member = WorkspaceMembership::factory()->create();
    $foreignAccount = Account::factory()->create();
    $foreignTransaction = Transaction::factory()->create();
    financeSignIn($this, $member);

    $this->patch(route('workspaces.accounts.update', [$member->workspace_id, $foreignAccount]), [])->assertNotFound();
    $this->patch(route('workspaces.transactions.update', [$member->workspace_id, $foreignTransaction]), [])->assertNotFound();
});

test('cross workspace or wrong kind references and invalid transfer values are rejected without changes', function (string $case, string $field) {
    $membership = WorkspaceMembership::factory()->create();
    $workspace = $membership->workspace;
    $source = Account::factory()->for($workspace)->create(['opening_balance_minor' => 100000]);
    $destination = Account::factory()->for($workspace)->create();
    $category = Category::factory()->for($workspace)->create();
    $foreignAccount = Account::factory()->create();
    $foreignCategory = Category::factory()->create();
    $incomeCategory = Category::factory()->for($workspace)->create(['kind' => 'income']);
    $changes = match ($case) {
        'foreign source' => ['account_id' => $foreignAccount->id],
        'foreign destination' => ['destination_account_id' => $foreignAccount->id],
        'foreign fee category' => ['fee_category_id' => $foreignCategory->id],
        'income fee category' => ['fee_category_id' => $incomeCategory->id],
        'same account' => ['destination_account_id' => $source->id],
        'missing destination' => ['destination_account_id' => null],
        'missing fee category' => ['fee_category_id' => null],
        'negative fee' => ['fee' => '-1'],
        'zero amount' => ['amount' => '0'],
        'negative amount' => ['amount' => '-1'],
        'precision' => ['amount' => '1.001'],
        'exponent' => ['amount' => '1e2'],
        'invalid date' => ['occurred_on' => '2026-02-30'],
        'unknown kind' => ['kind' => 'payment'],
        'foreign category' => ['kind' => 'expense', 'category_id' => $foreignCategory->id],
        'wrong category kind' => ['kind' => 'expense', 'category_id' => $incomeCategory->id],
    };
    financeSignIn($this, $membership);

    $this->post(route('workspaces.transactions.store', $workspace), financePayload($source, $category, array_replace([
        'kind' => 'transfer', 'destination_account_id' => $destination->id, 'fee' => '10', 'fee_category_id' => $category->id,
    ], $changes)))->assertSessionHasErrors($field);

    $this->assertDatabaseCount('transactions', 0);
    $this->assertDatabaseCount('transaction_entries', 0);
    assertFinanceTotals($this, $workspace, [$source->id => 100000, $destination->id => 0], 0, 0);
})->with([
    ['foreign source', 'account_id'], ['foreign destination', 'destination_account_id'],
    ['foreign fee category', 'fee_category_id'], ['income fee category', 'fee_category_id'],
    ['same account', 'destination_account_id'], ['missing destination', 'destination_account_id'],
    ['missing fee category', 'fee_category_id'], ['negative fee', 'fee'],
    ['zero amount', 'amount'], ['negative amount', 'amount'], ['precision', 'amount'], ['exponent', 'amount'],
    ['invalid date', 'occurred_on'], ['unknown kind', 'kind'], ['foreign category', 'category_id'], ['wrong category kind', 'category_id'],
]);

test('a database failure on destination or fee insertion rolls back new transfers and edits', function (string $failure, bool $editing) {
    $membership = WorkspaceMembership::factory()->create();
    $workspace = $membership->workspace;
    $source = Account::factory()->for($workspace)->create(['opening_balance_minor' => 100000]);
    $destination = Account::factory()->for($workspace)->create(['opening_balance_minor' => 20000]);
    $category = Category::factory()->for($workspace)->create();
    financeSignIn($this, $membership);
    $payload = financePayload($source, $category, ['kind' => 'transfer', 'destination_account_id' => $destination->id, 'amount' => '100', 'fee' => '1', 'fee_category_id' => $category->id]);
    if ($editing) {
        $this->post(route('workspaces.transactions.store', $workspace), $payload)->assertSessionHasNoErrors();
    }
    $condition = $failure === 'destination' ? 'NEW.amount_minor = 30000' : 'NEW.amount_minor = -1000';
    DB::unprepared("CREATE TRIGGER fail_finance_entry BEFORE INSERT ON transaction_entries WHEN {$condition} BEGIN SELECT RAISE(ABORT, 'Simulated storage failure'); END");
    $payload = array_replace($payload, ['amount' => '300', 'fee' => '10']);

    if ($editing) {
        $this->patch(route('workspaces.transactions.update', [$workspace, Transaction::query()->sole()]), $payload)->assertServerError();
    } else {
        $this->post(route('workspaces.transactions.store', $workspace), $payload)->assertServerError();
    }

    $this->assertDatabaseCount('transactions', $editing ? 1 : 0);
    $this->assertDatabaseCount('transaction_entries', $editing ? 3 : 0);
    assertFinanceTotals($this, $workspace, [$source->id => $editing ? 89900 : 100000, $destination->id => $editing ? 30000 : 20000], 0, $editing ? 100 : 0);
})->with(['destination' => 'destination', 'fee' => 'fee'])->with(['new' => false, 'edit' => true]);

test('history filters include both transfer accounts and fee categories while keeping monthly totals independent', function () {
    $this->travelTo(now()->setDate(2026, 12, 31)->setTime(17, 30));
    $membership = WorkspaceMembership::factory()->create();
    $workspace = $membership->workspace;
    $source = Account::factory()->for($workspace)->create();
    $destination = Account::factory()->for($workspace)->create();
    $category = Category::factory()->for($workspace)->create();
    $income = Category::factory()->for($workspace)->create(['kind' => 'income']);
    financeSignIn($this, $membership);
    $this->post(route('workspaces.transactions.store', $workspace), financePayload($source, $income, ['occurred_on' => '2026-12-31', 'amount' => '20']))->assertSessionHasNoErrors();
    $this->post(route('workspaces.transactions.store', $workspace), financePayload($source, $category, ['kind' => 'transfer', 'destination_account_id' => $destination->id, 'amount' => '10', 'fee' => '0.50', 'fee_category_id' => $category->id, 'occurred_on' => '2027-01-01']))->assertSessionHasNoErrors();

    $this->get(route('finance.show', [$workspace, 'kind' => 'transfer', 'account_id' => $destination->id, 'category_id' => $category->id, 'from' => '2027-01-01', 'to' => '2027-01-01']))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('transactions.data', 1)->where('transactions.data.0.kind', 'transfer')
        ->where('summary.month', '2027-01')->where('today', '2027-01-01')
        ->where('summary.income_minor', 0)->where('summary.expense_minor', 50));
    $this->get(route('finance.show', [$workspace, 'to' => '2026-12-31', 'month' => '2026-12']))->assertOk()->assertInertia(fn (Assert $page) => $page->has('transactions.data', 1)->where('summary.income_minor', 2000)->where('summary.expense_minor', 0));
});

test('history serves ten records per page with stable filters and full financial totals', function () {
    $membership = WorkspaceMembership::factory()->create();
    $workspace = $membership->workspace;
    $account = Account::factory()->for($workspace)->create(['opening_balance_minor' => 10000]);
    $category = Category::factory()->for($workspace)->create(['kind' => 'income']);
    financeSignIn($this, $membership);
    foreach (range(1, 16) as $number) {
        $this->post(route('workspaces.transactions.store', $workspace), financePayload($account, $category, ['amount' => '1', 'note' => 'Record '.$number]))->assertSessionHasNoErrors();
    }
    $expense = Category::factory()->for($workspace)->create(['kind' => 'expense']);
    $this->post(route('workspaces.transactions.store', $workspace), financePayload($account, $expense, ['amount' => '2']))->assertSessionHasNoErrors();
    $filters = ['kind' => 'income', 'account_id' => $account->id, 'category_id' => $category->id,
        'from' => '2026-12-01', 'to' => '2026-12-31', 'month' => '2026-12'];

    $firstPage = $this->get(route('finance.show', [$workspace, ...$filters]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('transactions.data', 10)->where('transactions.per_page', 10)->where('transactions.last_page', 2)
        ->where('transactions.data.0.note', 'Record 16')->where('transactions.data.9.note', 'Record 7')
        ->where('transactions.total', 16)->where('transactions.current_page', 1)->where('transactions.prev_page_url', null)
        ->where('summary.balance_minor', 11400)->where('summary.income_minor', 1600)->where('summary.expense_minor', 200)
        ->where('accounts.0.balance_minor', 11400));
    $nextUrl = $firstPage->inertiaProps('transactions.next_page_url');
    parse_str(parse_url($nextUrl, PHP_URL_QUERY), $nextQuery);
    expect($nextQuery)->toMatchArray([...$filters, 'account_id' => (string) $account->id, 'category_id' => (string) $category->id, 'page' => '2']);

    $secondPage = $this->get($nextUrl)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('transactions.data', 6)->where('transactions.data.0.note', 'Record 6')->where('transactions.data.5.note', 'Record 1')
        ->where('transactions.total', 16)->where('transactions.current_page', 2)->where('transactions.next_page_url', null)
        ->where('filters.kind', 'income')->where('filters.month', '2026-12')
        ->where('summary.balance_minor', 11400)->where('summary.income_minor', 1600)->where('summary.expense_minor', 200)
        ->where('accounts.0.balance_minor', 11400));
    parse_str(parse_url($secondPage->inertiaProps('transactions.prev_page_url'), PHP_URL_QUERY), $previousQuery);
    expect($previousQuery)->toMatchArray([...$nextQuery, 'page' => '1']);

    $this->get(route('finance.show', [$workspace, ...$filters, 'kind' => 'expense', 'category_id' => $expense->id, 'page' => 1]))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->has('transactions.data', 1)->where('transactions.total', 1)
        ->where('transactions.current_page', 1)->where('transactions.last_page', 1)
        ->where('summary.income_minor', 1600)->where('summary.expense_minor', 200));
});

test('categories are shared scoped unique and checked by transaction kind', function () {
    $membership = WorkspaceMembership::factory()->create();
    financeSignIn($this, $membership);

    $this->post(route('workspaces.categories.store', $membership->workspace_id), ['name' => 'Food', 'kind' => 'expense', 'workspace_id' => 999])->assertSessionHasNoErrors()->assertRedirect();
    $this->assertDatabaseHas('categories', ['workspace_id' => $membership->workspace_id, 'name' => 'Food', 'kind' => 'expense']);
    $this->post(route('workspaces.categories.store', $membership->workspace_id), ['name' => 'Food', 'kind' => 'expense'])->assertSessionHasErrors('name');
    $this->post(route('workspaces.categories.store', $membership->workspace_id), ['name' => 'Other', 'kind' => 'transfer'])->assertSessionHasErrors('kind');
    $this->assertDatabaseCount('categories', 1);
});

test('foreign references and invalid ranges cannot be used as history filters', function () {
    $membership = WorkspaceMembership::factory()->create();
    $account = Account::factory()->create();
    $category = Category::factory()->create();
    financeSignIn($this, $membership);

    $this->get(route('finance.show', [$membership->workspace_id, 'account_id' => $account->id, 'category_id' => $category->id, 'kind' => "income' OR 1=1", 'from' => '2026-12-08', 'to' => '2026-12-01', 'month' => 'invalid']))->assertSessionHasErrors(['account_id', 'category_id', 'kind', 'to', 'month']);
});
