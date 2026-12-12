<?php

use App\Actions\Finance\AccountBalances;
use App\Actions\Finance\MonthlyActivity;
use App\Actions\Finance\SaveSavingsAllocation;
use App\Actions\Finance\SaveSavingsMovement;
use App\Actions\Finance\SavingsTransition;
use App\Models\Account;
use App\Models\SavingsAllocation;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\TransactionEntry;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Process\Process;

test('conversion conserves every account goal and workspace total preserves sources and supports exact prewrite rollback', function () {
    $workspace = Workspace::factory()->create();
    $member = WorkspaceMembership::factory()->for($workspace)->create();
    $accounts = Account::factory()->count(2)->for($workspace)->sequence(['opening_balance_minor' => 100000], ['opening_balance_minor' => 50000])->create();
    $negative = Account::factory()->for($workspace)->create(['opening_balance_minor' => -10000]);
    $goals = SavingsGoal::factory()->count(2)->for($workspace)->sequence(['target_minor' => 30000], ['target_minor' => 10000])->create();
    foreach ([[$goals[0], $accounts[0], 20000], [$goals[0], $accounts[1], 10000], [$goals[1], $accounts[0], 20000], [$goals[1], $accounts[1], 0]] as [$goal, $account, $amount]) {
        SavingsAllocation::factory()->for($workspace)->for($goal)->for($account)->create(['amount_minor' => $amount]);
    }
    $transition = app(SavingsTransition::class);
    $before = $transition->inspect($workspace);
    $oldRows = DB::table('savings_allocations')->orderBy('id')->get()->toJson();
    $monthly = app(MonthlyActivity::class)->handle($workspace, '2026-12');

    $transition->convert($workspace);
    $transition->convert($workspace);
    $after = $transition->inspect($workspace->refresh());

    expect($before['total_funds_minor'])->toBe(140000);
    expect($after['total_funds_minor'])->toBe(140000);
    expect($after['account_total_minor'])->toBe(90000);
    expect($after['goal_total_minor'])->toBe(50000);
    expect(app(AccountBalances::class)->handle($workspace)->keyBy('id')->get($accounts[0]->id))->toMatchArray(['balance_minor' => 60000, 'available_minor' => 60000, 'reserved_minor' => 0]);
    expect((int) $goals[0]->entries()->sum('amount_minor'))->toBe(30000);
    expect((int) $goals[1]->entries()->sum('amount_minor'))->toBe(20000);
    expect($goals[0]->fresh()->achievement_source)->toBe('migration');
    expect(DB::table('savings_allocations')->orderBy('id')->get()->toJson())->toBe($oldRows);
    expect(app(MonthlyActivity::class)->handle($workspace, '2026-12'))->toBe($monthly);
    $this->assertDatabaseCount('transactions', 3);
    $this->assertDatabaseCount('transaction_entries', 6);
    $opening = Transaction::query()->firstOrFail();
    expect($opening->created_by)->toBeNull();
    expect($opening->effective_at)->toBeNull();
    expect($opening->audit['allocation']['amount_minor'])->toBe(20000);
    expect(fn () => app(SaveSavingsAllocation::class)->handle($workspace, $member->user, $goals[0], $accounts[0]->id, '1'))->toThrow(HttpException::class);

    $transition->rollback($workspace);
    $transition->rollback($workspace);
    expect($transition->fingerprint($workspace))->toBe($before['fingerprint']);
    expect($workspace->fresh()->savings_version)->toBe(1);
    $this->assertDatabaseCount('transactions', 0);
    $this->assertDatabaseCount('savings_conversions', 0);
    $transition->convert($workspace);
    expect($transition->inspect($workspace->refresh())['total_funds_minor'])->toBe(140000);
});

test('unsupported or negative reservations stop conversion without partial postings', function (int $amount) {
    $workspace = Workspace::factory()->create();
    $account = Account::factory()->for($workspace)->create(['opening_balance_minor' => 10000]);
    $goal = SavingsGoal::factory()->for($workspace)->create();
    SavingsAllocation::factory()->for($workspace)->for($account)->for($goal)->create(['amount_minor' => $amount]);

    expect(fn () => app(SavingsTransition::class)->convert($workspace))->toThrow(RuntimeException::class);
    expect($workspace->fresh()->savings_version)->toBe(1);
    $this->assertDatabaseCount('transactions', 0);
    $this->assertDatabaseCount('savings_conversions', 0);
})->with(['unsupported' => 10001, 'negative' => -1]);

test('multiple workspace conversions retain exact global funds without sharing goals or checkpoints', function () {
    $workspaces = Workspace::factory()->count(2)->create();
    foreach ($workspaces as $index => $workspace) {
        $account = Account::factory()->for($workspace)->create(['opening_balance_minor' => $index === 0 ? 100000 : 50000]);
        $goal = SavingsGoal::factory()->for($workspace)->create();
        SavingsAllocation::factory()->for($workspace)->for($account)->for($goal)->create(['amount_minor' => $index === 0 ? 30000 : 10000]);
        app(SavingsTransition::class)->convert($workspace);
    }
    expect((int) DB::table('accounts')->sum('opening_balance_minor'))->toBe(150000);
    expect((int) DB::table('transaction_entries')->whereNotNull('account_id')->sum('amount_minor'))->toBe(-40000);
    expect((int) DB::table('transaction_entries')->whereNotNull('savings_goal_id')->sum('amount_minor'))->toBe(40000);
    $this->assertDatabaseCount('savings_conversions', 2);
    foreach ($workspaces as $index => $workspace) {
        expect(app(SavingsTransition::class)->inspect($workspace->refresh())['total_funds_minor'])->toBe($index === 0 ? 100000 : 50000);
    }
});

test('a conversion failure leaves the whole workspace on reservations and retry converts once', function () {
    $workspace = Workspace::factory()->create();
    $account = Account::factory()->for($workspace)->create(['opening_balance_minor' => 10000]);
    $goal = SavingsGoal::factory()->for($workspace)->create();
    SavingsAllocation::factory()->for($workspace)->for($account)->for($goal)->create(['amount_minor' => 5000]);
    TransactionEntry::creating(function (TransactionEntry $entry): void {
        if ($entry->savings_goal_id !== null) {
            throw new RuntimeException('Conversion interruption');
        }
    });
    try {
        expect(fn () => app(SavingsTransition::class)->convert($workspace))->toThrow(RuntimeException::class, 'Conversion interruption');
    } finally {
        TransactionEntry::flushEventListeners();
    }

    $this->assertDatabaseCount('transactions', 0);
    $this->assertDatabaseCount('savings_conversions', 0);
    expect($workspace->fresh()->savings_version)->toBe(1);
    app(SavingsTransition::class)->convert($workspace);
    app(SavingsTransition::class)->convert($workspace);
    expect((int) $goal->entries()->sum('amount_minor'))->toBe(5000);
    $this->assertDatabaseCount('transactions', 1);
});

test('no savings converts without inventing openings or completion and a later write blocks rollback', function () {
    $workspace = Workspace::factory()->create();
    $member = WorkspaceMembership::factory()->for($workspace)->create();
    $account = Account::factory()->for($workspace)->create(['opening_balance_minor' => 100000]);
    $goal = SavingsGoal::factory()->for($workspace)->create();
    $transition = app(SavingsTransition::class);
    $transition->convert($workspace);
    $this->assertDatabaseCount('transactions', 0);
    expect($goal->fresh()->achievement_id)->toBeNull();
    app(SaveSavingsMovement::class)->handle($workspace, $member->user, $goal, ['kind' => 'savings_in', 'account_id' => $account->id,
        'amount' => '1', 'operation_key' => (string) Str::uuid(), 'effective_at' => '2026-12-12T10:00']);

    expect(fn () => $transition->rollback($workspace))->toThrow(RuntimeException::class, 'Post-cutover activity detected.');
    expect((int) $goal->entries()->sum('amount_minor'))->toBe(100);
    $this->assertDatabaseCount('transactions', 1);
});

test('unconverted workspaces reject F5 movements and command inspection leaves financial data unchanged', function () {
    $workspace = Workspace::factory()->create();
    $member = WorkspaceMembership::factory()->for($workspace)->create();
    $account = Account::factory()->for($workspace)->create();
    $goal = SavingsGoal::factory()->for($workspace)->create();
    $before = app(SavingsTransition::class)->fingerprint($workspace);

    expect(fn () => app(SaveSavingsMovement::class)->handle($workspace, $member->user, $goal, [
        'kind' => 'savings_in', 'account_id' => $account->id, 'amount' => '1',
        'operation_key' => (string) Str::uuid(), 'effective_at' => '2026-12-12T10:00',
    ]))->toThrow(HttpException::class);
    $this->artisan('savings:transition', ['--inspect' => true])->assertSuccessful();
    expect(app(SavingsTransition::class)->fingerprint($workspace))->toBe($before);
});

test('a restored local backup rehearses conversion retry rollback and postwrite recovery in isolation', function () {
    $backup = getenv('F5_LOCAL_BACKUP');
    if (! $backup) {
        $this->markTestSkipped('Set F5_LOCAL_BACKUP and F5_MYSQL_BIN to rehearse a verified local backup.');
    }
    expect(hash_file('sha256', $backup))->toBe(getenv('F5_LOCAL_BACKUP_SHA256'));
    $originalDefault = config('database.default');
    $originalMysql = config('database.connections.mysql');
    expect(in_array($originalMysql['host'], ['127.0.0.1', 'localhost', '::1'], true))->toBeTrue();
    $databaseName = 'ipon_natin_f5_test_'.Str::lower(Str::random(12));
    $connection = array_merge($originalMysql, ['url' => null, 'database' => $databaseName]);
    config(['database.connections.f5_restore_admin' => array_merge($originalMysql, ['url' => null, 'database' => null])]);
    $created = false;
    try {
        DB::connection('f5_restore_admin')->statement('CREATE DATABASE `'.$databaseName.'`');
        $created = true;
        $process = new Process([getenv('F5_MYSQL_BIN'), '--host='.$connection['host'], '--port='.$connection['port'], '--user='.$connection['username'], $databaseName], base_path(), ['MYSQL_PWD' => $connection['password']]);
        $process->setTimeout(60)->setInput(file_get_contents($backup))->mustRun();
        config(['database.default' => 'mysql', 'database.connections.mysql' => $connection]);
        DB::purge('mysql');
        Schema::clearResolvedInstance('db.schema');
        $originalRows = [];
        foreach (['accounts', 'savings_allocations', 'transactions', 'transaction_entries', 'budgets'] as $table) {
            $rows = DB::table($table)->orderBy('id')->get();
            $originalRows[$table] = ['columns' => Schema::getColumnListing($table), 'ids' => $rows->pluck('id')->all(), 'json' => $rows->toJson()];
        }
        expect(Artisan::call('migrate', ['--database' => 'mysql', '--force' => true, '--no-interaction' => true]))->toBe(0);
        $transition = app(SavingsTransition::class);
        $workspaces = Workspace::query()->get();
        $globalBefore = 0;
        $globalAfter = 0;
        foreach ($workspaces as $workspace) {
            $before = $transition->inspect($workspace);
            $globalBefore += $before['total_funds_minor'];
            $transition->convert($workspace);
            $transition->convert($workspace);
            $globalAfter += $transition->inspect($workspace->refresh())['total_funds_minor'];
            $transition->rollback($workspace);
            expect($transition->fingerprint($workspace))->toBe($before['fingerprint']);
            $transition->convert($workspace);
        }
        expect($globalAfter)->toBe($globalBefore);
        foreach ($originalRows as $table => $original) {
            expect(DB::table($table)->select($original['columns'])->whereIn('id', $original['ids'])->orderBy('id')->get()->toJson())->toBe($original['json']);
        }
        $this->assertDatabaseCount('savings_conversions', $workspaces->count());
        $workspace = $workspaces->firstOrFail();
        $member = $workspace->memberships()->firstOrFail();
        $accountData = app(AccountBalances::class)->handle($workspace)->firstWhere('available_minor', '>=', 1);
        $goal = $workspace->savingsGoals()->firstOrFail();
        app(SaveSavingsMovement::class)->handle($workspace, $member->user, $goal, [
            'kind' => 'savings_in', 'account_id' => $accountData['id'], 'amount' => '0.01',
            'operation_key' => (string) Str::uuid(), 'effective_at' => '2026-12-12T10:00',
        ]);
        $afterWrite = $transition->fingerprint($workspace);
        expect(fn () => $transition->rollback($workspace))->toThrow(RuntimeException::class, 'Post-cutover activity detected.');
        $transition->convert($workspace);
        expect($transition->fingerprint($workspace))->toBe($afterWrite);
    } finally {
        DB::purge('mysql');
        if ($created) {
            DB::connection('f5_restore_admin')->statement('DROP DATABASE `'.$databaseName.'`');
        }
        DB::purge('f5_restore_admin');
        config(['database.default' => $originalDefault, 'database.connections.mysql' => $originalMysql]);
        Schema::clearResolvedInstance('db.schema');
    }
});

test('mysql upgrades a populated F4 schema without changing original financial records', function () {
    if (getenv('F5_MYSQL_CONCURRENCY') !== '1') {
        $this->markTestSkipped('Set F5_MYSQL_CONCURRENCY=1 for the populated F4 schema upgrade rehearsal.');
    }
    $originalDefault = config('database.default');
    $originalMysql = config('database.connections.mysql');
    expect(in_array($originalMysql['host'], ['127.0.0.1', 'localhost', '::1'], true))->toBeTrue();
    $databaseName = 'ipon_natin_f5_test_'.Str::lower(Str::random(12));
    config(['database.connections.f5_upgrade_admin' => array_merge($originalMysql, ['url' => null, 'database' => null])]);
    $created = false;
    try {
        DB::connection('f5_upgrade_admin')->statement('CREATE DATABASE `'.$databaseName.'`');
        $created = true;
        config(['database.default' => 'mysql', 'database.connections.mysql' => array_merge($originalMysql, ['url' => null, 'database' => $databaseName])]);
        DB::purge('mysql');
        Schema::clearResolvedInstance('db.schema');
        $legacyPaths = [];
        foreach (glob(database_path('migrations/*.php')) as $path) {
            if (! str_contains($path, 'add_savings_ledger_to_transactions')) {
                $legacyPaths[] = 'database/migrations/'.basename($path);
            }
        }
        expect(Artisan::call('migrate', ['--database' => 'mysql', '--path' => $legacyPaths, '--force' => true, '--no-interaction' => true]))->toBe(0);
        expect(Schema::hasColumn('transactions', 'savings_goal_id'))->toBeFalse();
        $workspace = Workspace::factory()->create();
        $account = Account::factory()->for($workspace)->create(['opening_balance_minor' => 100000]);
        $goal = SavingsGoal::factory()->for($workspace)->create(['target_minor' => 30000]);
        SavingsAllocation::factory()->for($workspace)->for($account)->for($goal)->create(['amount_minor' => 30000]);
        $oldAccount = DB::table('accounts')->orderBy('id')->get()->toJson();
        $oldAllocations = DB::table('savings_allocations')->orderBy('id')->get()->toJson();
        expect(Artisan::call('migrate', ['--database' => 'mysql', '--force' => true, '--no-interaction' => true]))->toBe(0);
        $transition = app(SavingsTransition::class);
        $before = $transition->fingerprint($workspace);
        $transition->convert($workspace);
        expect($transition->inspect($workspace->refresh()))->toMatchArray(['total_funds_minor' => 100000, 'account_total_minor' => 70000, 'goal_total_minor' => 30000]);
        expect(DB::table('accounts')->orderBy('id')->get()->toJson())->toBe($oldAccount);
        expect(DB::table('savings_allocations')->orderBy('id')->get()->toJson())->toBe($oldAllocations);
        $transition->rollback($workspace);
        expect($transition->fingerprint($workspace))->toBe($before);
    } finally {
        DB::purge('mysql');
        if ($created) {
            DB::connection('f5_upgrade_admin')->statement('DROP DATABASE `'.$databaseName.'`');
        }
        DB::purge('f5_upgrade_admin');
        config(['database.default' => $originalDefault, 'database.connections.mysql' => $originalMysql]);
        Schema::clearResolvedInstance('db.schema');
    }
});
