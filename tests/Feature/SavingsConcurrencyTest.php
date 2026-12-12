<?php

use App\Actions\Finance\AccountBalances;
use App\Actions\Finance\MonthlyActivity;
use App\Actions\Finance\SaveTransaction;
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

test('mysql serializes savings against competing allocations and balance changing operations', function (string $operation) {
    if (getenv('F4_MYSQL_CONCURRENCY') !== '1') {
        $this->markTestSkipped('Set F4_MYSQL_CONCURRENCY=1 for isolated local MySQL savings races.');
    }
    $originalDefault = config('database.default');
    $originalMysql = config('database.connections.mysql');
    expect(in_array($originalMysql['host'], ['127.0.0.1', 'localhost', '::1'], true))->toBeTrue();
    $databaseName = 'ipon_natin_f4_test_'.Str::lower(Str::random(12));
    $connection = array_merge($originalMysql, ['url' => null, 'database' => $databaseName]);
    config(['database.connections.f4_admin' => array_merge($originalMysql, ['url' => null, 'database' => null])]);
    $created = false;
    $workers = [];
    $barrier = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ipon-f4-'.Str::random(12);
    mkdir($barrier);

    try {
        DB::connection('f4_admin')->statement('CREATE DATABASE `'.$databaseName.'`');
        $created = true;
        config(['database.default' => 'mysql', 'database.connections.mysql' => $connection]);
        DB::purge('mysql');
        Schema::clearResolvedInstance('db.schema');
        expect(Artisan::call('migrate', ['--database' => 'mysql', '--force' => true, '--no-interaction' => true]))->toBe(0);
        $workspace = Workspace::factory()->create();
        $memberships = WorkspaceMembership::factory()->count(2)->for($workspace)->create();
        $account = Account::factory()->for($workspace)->create(['opening_balance_minor' => $operation === 'edit' ? 50000 : 100000]);
        $destination = Account::factory()->for($workspace)->create(['opening_balance_minor' => 20000]);
        $expense = Category::factory()->for($workspace)->create();
        $income = Category::factory()->for($workspace)->create(['kind' => 'income']);
        $goals = SavingsGoal::factory()->count(2)->for($workspace)->create();
        $transaction = $operation === 'edit' ? app(SaveTransaction::class)->handle($workspace, $memberships[0]->user, [
            'kind' => 'income', 'account_id' => $account->id, 'category_id' => $income->id, 'amount' => '500', 'occurred_on' => '2026-12-08',
        ]) : null;

        foreach (['allocation', $operation] as $index => $workerOperation) {
            $process = new Process([PHP_BINARY, base_path('tests/Fixtures/savings-operation.php')], base_path(), [
                'APP_ENV' => 'testing', 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
            ]);
            $process->setTimeout(25)->setInput(json_encode([
                'connection' => $connection, 'workspace_id' => $workspace->id, 'user_id' => $memberships[$index]->user_id,
                'operation' => $workerOperation, 'goal_id' => $goals[$index]->id, 'account_id' => $account->id,
                'destination_id' => $destination->id, 'expense_category_id' => $expense->id, 'income_category_id' => $income->id,
                'transaction_id' => $transaction?->id, 'ready' => $barrier.DIRECTORY_SEPARATOR.$index, 'go' => $barrier.DIRECTORY_SEPARATOR.'go',
            ], JSON_THROW_ON_ERROR));
            $process->start();
            $workers[] = $process;
        }
        $deadline = microtime(true) + 15;
        while (! file_exists($barrier.DIRECTORY_SEPARATOR.'0') || ! file_exists($barrier.DIRECTORY_SEPARATOR.'1')) {
            foreach ($workers as $worker) {
                if (! $worker->isRunning()) {
                    throw new RuntimeException('Savings worker failed to start: '.$worker->getErrorOutput());
                }
            }
            if (microtime(true) > $deadline) {
                throw new RuntimeException('Savings workers did not reach the barrier.');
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

        expect(array_column($results, 'saved'))->toContain(true, false);
        $balance = app(AccountBalances::class)->handle($workspace)->keyBy('id')->get($account->id);
        if ($operation === 'allocation' || $results[0]['saved']) {
            expect($balance['balance_minor'])->toBe(100000);
            expect($balance['reserved_minor'])->toBe(70000);
            expect($balance['available_minor'])->toBe(30000);
            expect(SavingsAllocation::query()->sum('amount_minor'))->toBe('70000');
        } else {
            expect($balance['balance_minor'])->toBe($operation === 'edit' ? 50001 : 50000);
            expect($balance['reserved_minor'])->toBe(0);
        }
        $monthly = app(MonthlyActivity::class)->handle($workspace, '2026-12');
        $expectedExpense = ! $results[0]['saved'] && $operation === 'transfer' ? 10000 : (! $results[0]['saved'] && $operation === 'expense' ? 50000 : 0);
        expect($monthly['expense_minor'])->toBe($expectedExpense);
    } finally {
        foreach ($workers as $worker) {
            if ($worker->isRunning()) {
                $worker->stop(1);
            }
        }
        DB::purge('mysql');
        if ($created) {
            DB::connection('f4_admin')->statement('DROP DATABASE `'.$databaseName.'`');
        }
        DB::purge('f4_admin');
        config(['database.default' => $originalDefault, 'database.connections.mysql' => $originalMysql]);
        Schema::clearResolvedInstance('db.schema');
        foreach (glob($barrier.DIRECTORY_SEPARATOR.'*') as $file) {
            unlink($file);
        }
        rmdir($barrier);
    }
})->with(['allocation', 'expense', 'transfer', 'opening', 'edit']);
