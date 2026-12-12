<?php

use App\Actions\Finance\SaveAccount;
use App\Actions\Finance\SaveSavingsAllocation;
use App\Actions\Finance\SaveTransaction;
use App\Models\Account;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$input = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
$connection = $input['connection'];
if (! $app->environment('testing')
    || preg_match('/\Aipon_natin_f4_test_[a-z0-9]{12}\z/', $connection['database']) !== 1
    || ! in_array($connection['host'], ['127.0.0.1', 'localhost', '::1'], true)) {
    throw new RuntimeException('Savings worker requires an isolated local F4 test database.');
}
config(['database.default' => 'mysql', 'database.connections.mysql' => $connection]);
DB::purge('mysql');
DB::connection()->getPdo();
$workspace = Workspace::findOrFail($input['workspace_id']);
$user = User::findOrFail($input['user_id']);
touch($input['ready']);
$deadline = microtime(true) + 15;
while (! file_exists($input['go'])) {
    if (microtime(true) > $deadline) {
        throw new RuntimeException('Savings concurrency barrier timed out.');
    }
    usleep(10000);
}

try {
    if ($input['operation'] === 'allocation') {
        $app->make(SaveSavingsAllocation::class)->handle($workspace, $user, SavingsGoal::findOrFail($input['goal_id']), $input['account_id'], '700');
    } elseif ($input['operation'] === 'opening') {
        $app->make(SaveAccount::class)->handle($workspace, $user, Account::findOrFail($input['account_id']), 'Cash', 'Holding account', '500');
    } else {
        $payload = ['kind' => 'expense', 'account_id' => $input['account_id'], 'category_id' => $input['expense_category_id'], 'amount' => '500', 'occurred_on' => '2026-12-08'];
        $record = null;
        if ($input['operation'] === 'transfer') {
            $payload = array_replace($payload, ['kind' => 'transfer', 'destination_account_id' => $input['destination_id'], 'amount' => '400', 'fee' => '100', 'fee_category_id' => $input['expense_category_id']]);
        } elseif ($input['operation'] === 'edit') {
            $payload = array_replace($payload, ['kind' => 'income', 'category_id' => $input['income_category_id'], 'amount' => '0.01']);
            $record = Transaction::findOrFail($input['transaction_id']);
        }
        $app->make(SaveTransaction::class)->handle($workspace, $user, $payload, $record);
    }
    echo json_encode(['saved' => true], JSON_THROW_ON_ERROR);
} catch (ValidationException) {
    echo json_encode(['saved' => false], JSON_THROW_ON_ERROR);
}
