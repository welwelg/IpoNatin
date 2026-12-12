<?php

use App\Actions\Finance\ReverseSavingsMovement;
use App\Actions\Finance\SaveAccount;
use App\Actions\Finance\SaveSavingsAllocation;
use App\Actions\Finance\SaveSavingsMovement;
use App\Actions\Finance\SaveTransaction;
use App\Actions\Finance\SavingsTransition;
use App\Models\Account;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$input = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
$connection = $input['connection'];
if (! $app->environment('testing')
    || preg_match('/\Aipon_natin_f5_test_[a-z0-9]{12}\z/', $connection['database']) !== 1
    || ! in_array($connection['host'], ['127.0.0.1', 'localhost', '::1'], true)) {
    throw new RuntimeException('F5 workers require isolated local test databases.');
}
config(['database.default' => 'mysql', 'database.connections.mysql' => $connection]);
DB::purge('mysql');
DB::connection()->getPdo();
$workspace = Workspace::findOrFail($input['workspace_id']);
$user = User::findOrFail($input['user_id']);
$goal = SavingsGoal::findOrFail($input['goal_id']);
touch($input['ready']);
$deadline = microtime(true) + 20;
while (! file_exists($input['go'])) {
    if (microtime(true) > $deadline) {
        throw new RuntimeException('F5 concurrency barrier timed out.');
    }
    usleep(10000);
}

try {
    $achievement = null;
    $created = true;
    switch ($input['operation']) {
        case 'convert':
            $app->make(SavingsTransition::class)->convert($workspace);
            break;
        case 'legacy':
            $app->make(SaveSavingsAllocation::class)->handle($workspace, $user, $goal, $input['account_id'], '700');
            break;
        case 'opening':
            $app->make(SaveAccount::class)->handle($workspace, $user, Account::findOrFail($input['account_id']), 'Cash', 'Holding', '500');
            break;
        case 'expense':
        case 'transfer':
        case 'edit':
            $payload = ['kind' => 'expense', 'account_id' => $input['account_id'], 'category_id' => $input['expense_category_id'], 'amount' => '500', 'occurred_on' => '2026-12-12'];
            if ($input['operation'] === 'transfer') {
                $payload = array_replace($payload, ['kind' => 'transfer', 'destination_account_id' => $input['destination_id'], 'amount' => '400', 'fee' => '100', 'fee_category_id' => $input['expense_category_id']]);
            }
            if ($input['operation'] === 'edit') {
                $payload = array_replace($payload, ['kind' => 'income', 'category_id' => $input['income_category_id'], 'amount' => '0.01']);
            }
            $app->make(SaveTransaction::class)->handle($workspace, $user, $payload, $input['operation'] === 'edit' ? Transaction::findOrFail($input['transaction_id']) : null);
            break;
        case 'reverse':
            $app->make(ReverseSavingsMovement::class)->handle($workspace, $user, Transaction::findOrFail($input['transaction_id']), $input['operation_key'], 'Race correction');
            break;
        default:
            $result = $app->make(SaveSavingsMovement::class)->handle($workspace, $user, $goal, [
                'kind' => $input['operation'], 'account_id' => $input['account_id'], 'category_id' => $input['expense_category_id'],
                'amount' => $input['amount'], 'effective_at' => '2026-12-12T10:00', 'operation_key' => $input['operation_key'],
            ]);
            $created = $result['created'];
            $achievement = $result['achievement'];
    }
    echo json_encode(['saved' => true, 'created' => $created, 'achievement' => $achievement], JSON_THROW_ON_ERROR);
} catch (ValidationException|HttpException $exception) {
    echo json_encode(['saved' => false, 'created' => false, 'achievement' => null], JSON_THROW_ON_ERROR);
}
