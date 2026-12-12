<?php

use App\Actions\Finance\AccountBalances;
use App\Actions\Finance\SaveSavingsMovement;
use App\Actions\Finance\SaveTransaction;
use App\Actions\Finance\SavingsTransition;
use App\Models\Account;
use App\Models\Category;
use App\Models\SavingsAllocation;
use App\Models\SavingsGoal;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

test('mysql serializes F5 funding spending retries achievements and conversion with competing writers', function (string $operation) {
    if (getenv('F5_MYSQL_CONCURRENCY') !== '1') {
        $this->markTestSkipped('Set F5_MYSQL_CONCURRENCY=1 for isolated MySQL F5 races.');
    }
    $originalDefault = config('database.default');
    $originalMysql = config('database.connections.mysql');
    expect(in_array($originalMysql['host'], ['127.0.0.1', 'localhost', '::1'], true))->toBeTrue();
    $databaseName = 'ipon_natin_f5_test_'.Str::lower(Str::random(12));
    $connection = array_merge($originalMysql, ['url' => null, 'database' => $databaseName]);
    config(['database.connections.f5_admin' => array_merge($originalMysql, ['url' => null, 'database' => null])]);
    $created = false;
    $workers = [];
    $barrier = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ipon-f5-'.Str::random(12);
    mkdir($barrier);

    try {
        DB::connection('f5_admin')->statement('CREATE DATABASE `'.$databaseName.'`');
        $created = true;
        config(['database.default' => 'mysql', 'database.connections.mysql' => $connection]);
        DB::purge('mysql');
        Schema::clearResolvedInstance('db.schema');
        expect(Artisan::call('migrate', ['--database' => 'mysql', '--force' => true, '--no-interaction' => true]))->toBe(0);
        $workspace = Workspace::factory()->create();
        $members = WorkspaceMembership::factory()->count(2)->for($workspace)->create();
        $account = Account::factory()->for($workspace)->create(['opening_balance_minor' => $operation === 'edit' ? 50000 : 100000]);
        $destination = Account::factory()->for($workspace)->create(['opening_balance_minor' => 0]);
        $expense = Category::factory()->for($workspace)->create();
        $income = Category::factory()->for($workspace)->create(['kind' => 'income']);
        $goals = SavingsGoal::factory()->count(2)->for($workspace)->create(['target_minor' => 30000]);
        $transaction = $operation === 'edit' ? app(SaveTransaction::class)->handle($workspace, $members[0]->user, [
            'kind' => 'income', 'account_id' => $account->id, 'category_id' => $income->id, 'amount' => '500', 'occurred_on' => '2026-12-12',
        ]) : null;
        $cutover = in_array($operation, ['cutover_legacy', 'cutover_new', 'cutover_retry'], true);
        if ($cutover) {
            SavingsAllocation::factory()->for($workspace)->for($account)->for($goals[0])->create(['amount_minor' => 30000]);
        } else {
            app(SavingsTransition::class)->convert($workspace);
        }
        if (in_array($operation, ['withdraw_purchase', 'reverse_purchase'], true)) {
            $transaction = app(SaveSavingsMovement::class)->handle($workspace, $members[0]->user, $goals[0], [
                'kind' => 'savings_in', 'account_id' => $account->id, 'amount' => '1000', 'effective_at' => '2026-12-12T10:00', 'operation_key' => (string) Str::uuid(),
            ])['transaction'];
        }
        $operations = match ($operation) {
            'withdraw_purchase' => ['savings_out', 'savings_purchase'],
            'reverse_purchase' => ['reverse', 'savings_purchase'],
            'cutover_legacy' => ['convert', 'legacy'],
            'cutover_new' => ['convert', 'savings_in'],
            'cutover_retry' => ['convert', 'convert'],
            'duplicate', 'threshold' => ['savings_in', 'savings_in'],
            default => ['savings_in', $operation === 'funding' ? 'savings_in' : $operation],
        };
        $duplicateKey = (string) Str::uuid();
        foreach ($operations as $index => $workerOperation) {
            $process = new Process([PHP_BINARY, base_path('tests/Fixtures/savings-movement-operation.php')], base_path(), [
                'APP_ENV' => 'testing', 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
            ]);
            $process->setTimeout(40)->setInput(json_encode([
                'connection' => $connection, 'workspace_id' => $workspace->id,
                'user_id' => $members[$operation === 'duplicate' ? 0 : $index]->user_id,
                'operation' => $workerOperation, 'goal_id' => $goals[in_array($operation, ['funding', 'expense', 'transfer', 'opening', 'edit'], true) ? $index : 0]->id,
                'account_id' => $account->id, 'destination_id' => $destination->id,
                'expense_category_id' => $expense->id, 'income_category_id' => $income->id, 'transaction_id' => $transaction?->id,
                'amount' => $operation === 'threshold' ? '300' : '700',
                'operation_key' => $operation === 'duplicate' ? $duplicateKey : (string) Str::uuid(),
                'ready' => $barrier.DIRECTORY_SEPARATOR.$index, 'go' => $barrier.DIRECTORY_SEPARATOR.'go',
            ], JSON_THROW_ON_ERROR));
            $process->start();
            $workers[] = $process;
        }
        $deadline = microtime(true) + 25;
        while (! file_exists($barrier.DIRECTORY_SEPARATOR.'0') || ! file_exists($barrier.DIRECTORY_SEPARATOR.'1')) {
            foreach ($workers as $worker) {
                if (! $worker->isRunning()) {
                    throw new RuntimeException('F5 worker failed: '.$worker->getErrorOutput());
                }
            }
            if (microtime(true) > $deadline) {
                throw new RuntimeException('F5 workers did not reach the barrier.');
            }
            usleep(10000);
        }
        touch($barrier.DIRECTORY_SEPARATOR.'go');
        $results = [];
        foreach ($workers as $worker) {
            $worker->wait();
            expect($worker->isSuccessful())->toBeTrue($worker->getErrorOutput());
            $results[] = json_decode($worker->getOutput(), true, flags: JSON_THROW_ON_ERROR);
        }
        $balances = app(AccountBalances::class)->handle($workspace);
        $goalFunds = (int) DB::table('transaction_entries')->whereNotNull('savings_goal_id')->sum('amount_minor');
        expect($balances->min('balance_minor'))->toBeGreaterThanOrEqual(0);
        foreach ($workspace->savingsGoals()->get() as $goal) {
            expect((int) $goal->entries()->sum('amount_minor'))->toBeGreaterThanOrEqual(0);
        }
        if ($cutover) {
            expect($results[0]['saved'])->toBeTrue();
            expect($workspace->fresh()->savings_version)->toBe(2);
            expect($balances->sum('balance_minor') + $goalFunds)->toBe(100000);
            expect($workspace->transactions()->where('kind', 'savings_opening')->count())->toBe(1);
        } elseif ($operation === 'duplicate') {
            expect(array_column($results, 'saved'))->toBe([true, true]);
            expect(array_column($results, 'created'))->toContain(true, false);
            expect($workspace->transactions()->count())->toBe(1);
            expect($goalFunds)->toBe(70000);
        } elseif ($operation === 'threshold') {
            expect(array_column($results, 'saved'))->toBe([true, true]);
            expect(count(array_filter(array_column($results, 'achievement'))))->toBe(1);
            expect($goalFunds)->toBe(60000);
        } else {
            expect(array_column($results, 'saved'))->toContain(true, false);
        }
    } finally {
        foreach ($workers as $worker) {
            if ($worker->isRunning()) {
                $worker->stop(1);
            }
        }
        DB::purge('mysql');
        if ($created) {
            DB::connection('f5_admin')->statement('DROP DATABASE `'.$databaseName.'`');
        }
        DB::purge('f5_admin');
        config(['database.default' => $originalDefault, 'database.connections.mysql' => $originalMysql]);
        Schema::clearResolvedInstance('db.schema');
        foreach (glob($barrier.DIRECTORY_SEPARATOR.'*') as $file) {
            unlink($file);
        }
        rmdir($barrier);
    }
})->with(['funding', 'expense', 'transfer', 'opening', 'edit', 'withdraw_purchase', 'reverse_purchase', 'duplicate', 'threshold', 'cutover_legacy', 'cutover_new', 'cutover_retry']);
