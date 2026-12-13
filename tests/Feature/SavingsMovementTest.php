<?php

use App\Actions\Finance\AccountBalances;
use App\Actions\Finance\DashboardOverview;
use App\Actions\Finance\MonthlyActivity;
use App\Actions\Finance\ReverseSavingsMovement;
use App\Actions\Finance\SaveSavingsMovement;
use App\Actions\Finance\SaveTransaction;
use App\Actions\Finance\SavingsTransition;
use App\Http\Middleware\EnsureGoogleIdentity;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\SavingsGoal;
use App\Models\TransactionEntry;
use App\Models\WorkspaceMembership;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

/** @return array{0: WorkspaceMembership, 1: Account, 2: SavingsGoal, 3: Category} */
function savingsFixture(): array
{
    $member = WorkspaceMembership::factory()->create();
    $account = Account::factory()->for($member->workspace)->create(['opening_balance_minor' => 100000]);
    $goal = SavingsGoal::factory()->for($member->workspace)->create(['name' => 'Trip', 'target_minor' => 30000]);
    $category = Category::factory()->for($member->workspace)->create();
    app(SavingsTransition::class)->convert($member->workspace);

    return [$member, $account, $goal, $category];
}

/** @return array<string, mixed> */
function savingsPayload(Account $account, string $kind = 'savings_in', string $amount = '300'): array
{
    return ['kind' => $kind, 'account_id' => $account->id, 'amount' => $amount,
        'effective_at' => '2026-12-12T10:30', 'operation_key' => (string) Str::uuid()];
}

/** @param array<string, mixed> $payload */
function saveSavings(WorkspaceMembership $member, SavingsGoal $goal, array $payload): array
{
    return app(SaveSavingsMovement::class)->handle($member->workspace, $member->user, $goal, $payload);
}

test('ipon bawi and a partial savings purchase reconcile accounts goals total funds and category budget once', function () {
    [$member, $account, $goal, $category] = savingsFixture();
    Budget::factory()->for($member->workspace)->create(['category_id' => $category->id, 'month' => '2026-12', 'limit_minor' => 10000]);
    $first = saveSavings($member, $goal, savingsPayload($account));
    expect($first['achievement'])->not->toBeNull();
    expect(app(AccountBalances::class)->handle($member->workspace)->first()['balance_minor'])->toBe(70000);
    expect((int) $goal->entries()->sum('amount_minor'))->toBe(30000);
    $cash = Account::factory()->for($member->workspace)->create(['provider' => 'Cash', 'opening_balance_minor' => 0]);
    saveSavings($member, $goal, savingsPayload($cash, 'savings_out', '100'));
    saveSavings($member, $goal, [...savingsPayload($account, 'savings_purchase', '50'), 'category_id' => $category->id, 'note' => 'Partial purchase']);
    $overview = app(DashboardOverview::class)->handle($member->workspace, '2026-12');

    expect($overview['summary'])->toMatchArray(['balance_minor' => 95000, 'available_minor' => 80000, 'savings_saved_minor' => 15000, 'income_minor' => 0, 'expense_minor' => 5000]);
    expect($overview['budgets']->first())->toMatchArray(['spent_minor' => 5000, 'remaining_minor' => 5000]);
    expect($overview['goals']->first())->toMatchArray(['saved_minor' => 15000, 'achievement_id' => $first['achievement'], 'progress_percent' => 50]);
    expect(app(AccountBalances::class)->handle($member->workspace)->keyBy('id')->get($cash->id)['balance_minor'])->toBe(10000);
    $this->assertDatabaseCount('transactions', 3);
    $this->assertDatabaseCount('transaction_entries', 5);
});

test('identical authorized retries return the original event without repeating postings or achievement', function () {
    [$member, $account, $goal] = savingsFixture();
    $payload = savingsPayload($account);
    $first = saveSavings($member, $goal, $payload);
    $retry = saveSavings($member, $goal, $payload);

    expect($retry)->toMatchArray(['created' => false, 'achievement' => null]);
    expect($retry['transaction']->id)->toBe($first['transaction']->id);
    $this->assertDatabaseCount('transactions', 1);
    $this->assertDatabaseCount('transaction_entries', 2);
    expect(fn () => saveSavings($member, $goal, [...$payload, 'amount' => '301']))->toThrow(ValidationException::class);
});

test('invalid movement amounts leave balances history and achievements unchanged', function (string $amount) {
    [$member, $account, $goal] = savingsFixture();
    $this->actingAs($member->user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $member->user_id]);
    $this->post(route('workspaces.savings-goals.movements.store', [$member->workspace, $goal]), savingsPayload($account, amount: $amount))->assertSessionHasErrors('amount');

    $this->assertDatabaseCount('transactions', 0);
    expect($goal->fresh()->achievement_id)->toBeNull();
    expect(app(AccountBalances::class)->handle($member->workspace)->first()['balance_minor'])->toBe(100000);
})->with(['zero' => '0', 'negative' => '-1', 'precision' => '1.001', 'exponent' => '1e2', 'limit' => '1000000000', 'over funds' => '1000.01']);

test('exact available funding and full withdrawal retain the empty achieved goal', function () {
    [$member, $account, $goal] = savingsFixture();
    $first = saveSavings($member, $goal, savingsPayload($account, amount: '1000'));
    saveSavings($member, $goal, savingsPayload($account, 'savings_out', '1000'));

    expect((int) $goal->entries()->sum('amount_minor'))->toBe(0);
    expect($goal->fresh()->achievement_id)->toBe($first['achievement']);
    expect(app(AccountBalances::class)->handle($member->workspace)->first()['balance_minor'])->toBe(100000);
    expect(fn () => saveSavings($member, $goal, savingsPayload($account, 'savings_out', '0.01')))->toThrow(ValidationException::class);
    $this->assertDatabaseCount('transactions', 2);
});

test('purchases below target and multiple partial purchases keep leftovers until an exact balance purchase', function () {
    [$member, $account, $goal, $category] = savingsFixture();
    saveSavings($member, $goal, savingsPayload($account, amount: '200'));
    foreach (['50', '50.01', '99.99'] as $amount) {
        saveSavings($member, $goal, [...savingsPayload($account, 'savings_purchase', $amount), 'category_id' => $category->id]);
    }

    expect((int) $goal->entries()->sum('amount_minor'))->toBe(0);
    expect($goal->fresh()->achievement_id)->toBeNull();
    expect(app(MonthlyActivity::class)->handle($member->workspace, '2026-12')['expense_minor'])->toBe(20000);
    expect(fn () => saveSavings($member, $goal, [...savingsPayload($account, 'savings_purchase', '0.01'), 'category_id' => $category->id]))->toThrow(ValidationException::class);
    $this->assertDatabaseCount('transactions', 4);
});

test('an entry failure rolls back the header both sides and first achievement', function () {
    [$member, $account, $goal] = savingsFixture();
    TransactionEntry::creating(function (TransactionEntry $entry): void {
        if ($entry->savings_goal_id !== null) {
            throw new RuntimeException('Injected second posting failure');
        }
    });
    try {
        expect(fn () => saveSavings($member, $goal, savingsPayload($account)))->toThrow(RuntimeException::class, 'Injected second posting failure');
    } finally {
        TransactionEntry::flushEventListeners();
    }

    $this->assertDatabaseCount('transactions', 0);
    $this->assertDatabaseCount('transaction_entries', 0);
    expect($goal->fresh()->achievement_id)->toBeNull();
});

test('ordinary income edits cannot remove backing funds and rejected revisions roll back', function () {
    [$member, $account, $goal] = savingsFixture();
    $income = Category::factory()->for($member->workspace)->create(['kind' => 'income']);
    $data = ['kind' => 'income', 'account_id' => $account->id, 'category_id' => $income->id, 'amount' => '500', 'occurred_on' => '2026-12-12'];
    $transaction = app(SaveTransaction::class)->handle($member->workspace, $member->user, $data);
    saveSavings($member, $goal, savingsPayload($account, amount: '1500'));

    expect(fn () => app(SaveTransaction::class)->handle($member->workspace, $member->user, [...$data, 'amount' => '1'], $transaction))->toThrow(ValidationException::class);
    expect($transaction->fresh()->amount_minor)->toBe(50000);
    $this->assertDatabaseCount('transaction_revisions', 0);
    app(SaveTransaction::class)->handle($member->workspace, $member->user, [...$data, 'amount' => '501'], $transaction);
    $this->assertDatabaseCount('transaction_revisions', 1);
    expect((int) $goal->entries()->sum('amount_minor'))->toBe(150000);
});

test('linked reversals refund purchases once in the reversal month and preserve original history and achievement', function () {
    [$member, $account, $goal, $category] = savingsFixture();
    $this->travelTo(now()->setDate(2027, 1, 1)->setTime(0, 30));
    $funding = saveSavings($member, $goal, savingsPayload($account));
    $purchase = saveSavings($member, $goal, [...savingsPayload($account, 'savings_purchase', '50'), 'category_id' => $category->id])['transaction'];
    $key = (string) Str::uuid();
    $reverse = app(ReverseSavingsMovement::class)->handle($member->workspace, $member->user, $purchase, $key, 'Returned item');
    $retry = app(ReverseSavingsMovement::class)->handle($member->workspace, $member->user, $purchase, $key, 'Returned item');

    expect($retry->id)->toBe($reverse->id);
    expect($reverse->reversal_of_id)->toBe($purchase->id);
    expect((int) $goal->entries()->sum('amount_minor'))->toBe(30000);
    expect($goal->fresh()->achievement_id)->toBe($funding['achievement']);
    expect(app(MonthlyActivity::class)->handle($member->workspace, '2026-12')['expense_minor'])->toBe(5000);
    expect(app(MonthlyActivity::class)->handle($member->workspace, '2027-01')['expense_minor'])->toBe(-5000);
    $this->assertDatabaseCount('transactions', 3);
});

test('a reversal cannot invent funds after dependent spending or be performed twice', function () {
    [$member, $account, $goal, $category] = savingsFixture();
    $funding = saveSavings($member, $goal, savingsPayload($account))['transaction'];
    $purchase = saveSavings($member, $goal, [...savingsPayload($account, 'savings_purchase', '50'), 'category_id' => $category->id])['transaction'];
    expect(fn () => app(ReverseSavingsMovement::class)->handle($member->workspace, $member->user, $funding, (string) Str::uuid(), 'Correction'))->toThrow(ValidationException::class);
    app(ReverseSavingsMovement::class)->handle($member->workspace, $member->user, $purchase, (string) Str::uuid(), 'Refund');
    app(ReverseSavingsMovement::class)->handle($member->workspace, $member->user, $funding, (string) Str::uuid(), 'Correction');
    expect(fn () => app(ReverseSavingsMovement::class)->handle($member->workspace, $member->user, $funding, (string) Str::uuid(), 'Again'))->toThrow(ValidationException::class);

    expect((int) $goal->entries()->sum('amount_minor'))->toBe(0);
    expect(app(AccountBalances::class)->handle($member->workspace)->first()['balance_minor'])->toBe(100000);
});

test('goal history filters paginate deterministically retain references after renames and do not change balances', function () {
    [$member, $account, $goal] = savingsFixture();
    for ($index = 0; $index < 17; $index++) {
        saveSavings($member, $goal, savingsPayload($account, amount: '1'));
    }
    $goal->update(['name' => 'Renamed goal']);
    $account->update(['nickname' => 'Renamed card']);
    $this->actingAs($member->user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $member->user_id]);
    $url = route('finance.show', [$member->workspace, 'kind' => 'savings_in', 'savings_goal_id' => $goal->id, 'account_id' => $account->id, 'from' => '2026-12-01', 'to' => '2026-12-31', 'month' => '2026-12']);

    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('transactions.data', 10)->where('transactions.total', 17)
        ->where('transactions.data.0.id', 17)->where('transactions.data.0.creator', $member->user->name)
        ->where('transactions.data.0.goal_name', 'Trip')
        ->where('transactions.data.0.effective_at', '2026-12-12 10:30:00')
        ->where('summary.balance_minor', 100000)->where('accounts.0.balance_minor', 98300)
        ->where('transactions.next_page_url', fn ($value) => str_contains($value, 'savings_goal_id='.$goal->id) && str_contains($value, 'kind=savings_in')));
    $this->get($url.'&page=2')->assertOk()->assertInertia(fn (Assert $page) => $page->has('transactions.data', 7)->where('transactions.data.0.id', 7)
        ->where('summary.balance_minor', 100000)->where('accounts.0.balance_minor', 98300));
});

test('both partners share history while outsiders foreign references and revoked retries are rejected', function () {
    [$member, $account, $goal, $category] = savingsFixture();
    $partner = WorkspaceMembership::factory()->for($member->workspace)->create();
    $outsider = WorkspaceMembership::factory()->create();
    $payload = savingsPayload($account);
    $record = saveSavings($member, $goal, $payload)['transaction'];
    $this->actingAs($partner->user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $partner->user_id]);
    $this->get(route('finance.show', [$member->workspace, 'savings_goal_id' => $goal->id]))->assertOk()->assertInertia(fn (Assert $page) => $page->where('transactions.data.0.creator', $member->user->name));
    $foreignAccount = Account::factory()->for($outsider->workspace)->create();
    $this->post(route('workspaces.savings-goals.movements.store', [$member->workspace, $goal]), [...savingsPayload($foreignAccount)])->assertSessionHasErrors('account_id');
    $this->actingAs($outsider->user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $outsider->user_id]);
    $this->get(route('finance.show', [$member->workspace, 'savings_goal_id' => $goal->id]))->assertNotFound();
    $this->post(route('workspaces.transactions.reversals.store', [$member->workspace, $record]), ['operation_key' => (string) Str::uuid(), 'reason' => 'No access'])->assertNotFound();
    $member->delete();
    expect(fn () => saveSavings($member, $goal, $payload))->toThrow(AuthorizationException::class);
    $this->assertDatabaseCount('transactions', 1);
});

test('lowering a target recognizes achievement without repeating it after target increases and spending', function () {
    [$member, $account, $goal] = savingsFixture();
    saveSavings($member, $goal, savingsPayload($account, amount: '200'));
    $this->actingAs($member->user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $member->user_id]);
    $url = route('workspaces.savings-goals.update', [$member->workspace, $goal]);
    $this->patch($url, ['name' => $goal->name, 'target' => '100'])->assertSessionHasNoErrors();
    $achievement = $goal->fresh()->achievement_id;
    expect($achievement)->not->toBeNull();
    expect($goal->fresh()->achievement_source)->toBe('target_edit');
    $this->patch($url, ['name' => $goal->name, 'target' => '500'])->assertSessionHasNoErrors();
    saveSavings($member, $goal, savingsPayload($account, 'savings_out', '200'));
    expect($goal->fresh()->achievement_id)->toBe($achievement);
});

test('Manila effective times cross the UTC year boundary without changing reporting dates', function () {
    [$member, $account, $goal, $category] = savingsFixture();
    saveSavings($member, $goal, savingsPayload($account));
    $purchase = saveSavings($member, $goal, [...savingsPayload($account, 'savings_purchase', '0.01'), 'category_id' => $category->id, 'effective_at' => '2027-01-01T00:01'])['transaction'];

    expect($purchase->effective_at->format('Y-m-d H:i:s'))->toBe('2026-12-31 16:01:00');
    expect($purchase->occurred_on)->toBe('2027-01-01');
    expect(app(MonthlyActivity::class)->handle($member->workspace, '2027-01')['expense_minor'])->toBe(1);
    expect(app(MonthlyActivity::class)->handle($member->workspace, '2026-12')['expense_minor'])->toBe(0);
});

test('committed HTTP responses expose new achievement once and authorized retries contain no new celebration', function () {
    [$member, $account, $goal] = savingsFixture();
    $this->actingAs($member->user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $member->user_id]);
    $url = route('workspaces.savings-goals.movements.store', [$member->workspace, $goal]);
    $payload = savingsPayload($account);
    $this->from(route('dashboard'))->post($url, $payload)->assertRedirect(route('dashboard'))->assertSessionHas('inertia.flash_data.savings.created', true);
    $this->get(route('dashboard'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('accounts.0.balance_minor', 70000)->where('goals.0.saved_minor', 30000))
        ->assertViewHas('page', fn (array $page): bool => $page['flash']['savings']['created'] === true);
    $this->post($url, $payload)->assertSessionHas('inertia.flash_data.savings', fn (array $result): bool => $result['created'] === false && $result['achievement'] === null);
    $this->assertDatabaseCount('transactions', 1);
});

test('purchases and withdrawals have durable retries with combined filters and no account side on purchases', function (string $kind) {
    [$member, $account, $goal, $category] = savingsFixture();
    saveSavings($member, $goal, savingsPayload($account));
    $payload = [...savingsPayload($account, $kind, '50'), 'category_id' => $category->id];
    $first = saveSavings($member, $goal, $payload)['transaction'];
    $second = saveSavings($member, $goal, $payload);
    expect($second['created'])->toBeFalse();
    expect($second['transaction']->id)->toBe($first->id);
    $this->assertDatabaseCount('transactions', 2);
    $this->actingAs($member->user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $member->user_id]);
    $filters = ['kind' => $kind, 'savings_goal_id' => $goal->id, 'from' => '2026-12-12', 'to' => '2026-12-12'];
    $this->get(route('finance.show', [$member->workspace, ...$filters]))->assertOk()->assertInertia(fn (Assert $page) => $page->has('transactions.data', 1)->where('transactions.data.0.id', $first->id));
    if ($kind === 'savings_purchase') {
        expect($first->account_id)->toBeNull();
        expect($first->destination_account_id)->toBeNull();
        $this->get(route('finance.show', [$member->workspace, ...$filters, 'account_id' => $account->id]))->assertOk()->assertInertia(fn (Assert $page) => $page->has('transactions.data', 0));
        $this->get(route('finance.show', [$member->workspace, ...$filters, 'category_id' => $category->id]))->assertOk()->assertInertia(fn (Assert $page) => $page->has('transactions.data', 1));
    }
})->with(['savings_purchase', 'savings_out']);

test('goal overspending and foreign expense categories or goals fail without extra history', function () {
    [$member, $account, $goal, $category] = savingsFixture();
    saveSavings($member, $goal, savingsPayload($account));
    $foreign = WorkspaceMembership::factory()->create();
    $foreignCategory = Category::factory()->for($foreign->workspace)->create();
    $foreignGoal = SavingsGoal::factory()->for($foreign->workspace)->create();
    $this->actingAs($member->user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $member->user_id]);
    $url = route('workspaces.savings-goals.movements.store', [$member->workspace, $goal]);
    $this->post($url, [...savingsPayload($account, 'savings_purchase', '300.01'), 'category_id' => $category->id])->assertSessionHasErrors('amount');
    $this->post($url, [...savingsPayload($account, 'savings_purchase', '1'), 'category_id' => $foreignCategory->id])->assertSessionHasErrors('category_id');
    $this->post(route('workspaces.savings-goals.movements.store', [$member->workspace, $foreignGoal]), savingsPayload($account))->assertNotFound();
    $this->assertDatabaseCount('transactions', 1);
    expect((int) $goal->entries()->sum('amount_minor'))->toBe(30000);
});

test('a savings movement cannot be overwritten through the ordinary edit route and a reasoned reversal stays linked', function () {
    [$member, $account, $goal, $category] = savingsFixture();
    $original = saveSavings($member, $goal, savingsPayload($account))['transaction'];
    $this->actingAs($member->user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $member->user_id]);
    $this->patch(route('workspaces.transactions.update', [$member->workspace, $original]), [
        'kind' => 'expense', 'account_id' => $account->id, 'category_id' => $category->id, 'amount' => '1', 'occurred_on' => '2026-12-12',
    ])->assertUnprocessable();
    $url = route('workspaces.transactions.reversals.store', [$member->workspace, $original]);
    $this->post($url, ['operation_key' => (string) Str::uuid()])->assertSessionHasErrors('reason');
    $payload = ['operation_key' => (string) Str::uuid(), 'reason' => 'Correction'];
    $this->post($url, $payload)->assertSessionHasNoErrors()->assertRedirect();
    $this->post($url, $payload)->assertSessionHasNoErrors()->assertRedirect();
    $this->assertDatabaseHas('transactions', ['reversal_of_id' => $original->id, 'note' => 'Correction', 'created_by' => $member->user_id]);
    $this->assertDatabaseCount('transactions', 2);
    expect((int) $goal->entries()->sum('amount_minor'))->toBe(0);
});

test('bawi credits a negative account and its reversal rejects missing destination funds', function () {
    [$member, $account, $goal] = savingsFixture();
    saveSavings($member, $goal, savingsPayload($account));
    $negative = Account::factory()->for($member->workspace)->create(['opening_balance_minor' => -10000]);
    $bawi = saveSavings($member, $goal, savingsPayload($negative, 'savings_out', '50'))['transaction'];
    expect(app(AccountBalances::class)->handle($member->workspace)->keyBy('id')->get($negative->id)['balance_minor'])->toBe(-5000);
    expect(fn () => app(ReverseSavingsMovement::class)->handle($member->workspace, $member->user, $bawi, (string) Str::uuid(), 'Correction'))->toThrow(ValidationException::class);
    expect((int) $goal->entries()->sum('amount_minor'))->toBe(25000);
});

test('invalid effective times and missing operation identity fail before a write', function (array $changes, string $error) {
    [$member, $account, $goal] = savingsFixture();
    $this->actingAs($member->user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $member->user_id]);
    $this->post(route('workspaces.savings-goals.movements.store', [$member->workspace, $goal]), array_replace(savingsPayload($account), $changes))->assertSessionHasErrors($error);
    $this->assertDatabaseCount('transactions', 0);
})->with([
    'date only' => [['effective_at' => '2026-12-12'], 'effective_at'],
    'invalid calendar' => [['effective_at' => '2026-02-30T10:00'], 'effective_at'],
    'lower date limit' => [['effective_at' => '1899-12-31T23:59'], 'effective_at'],
    'upper date limit' => [['effective_at' => '2100-01-01T00:00'], 'effective_at'],
    'missing key' => [['operation_key' => null], 'operation_key'],
    'invalid key' => [['operation_key' => 'invalid'], 'operation_key'],
]);
