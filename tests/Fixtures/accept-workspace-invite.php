<?php

use App\Actions\Workspaces\AcceptWorkspaceInvitation;
use App\Models\User;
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
    || preg_match('/\\Aipon_natin_f1_test_[a-z0-9]{12}\\z/', $connection['database']) !== 1
    || ! in_array($connection['host'], ['127.0.0.1', 'localhost', '::1'], true)) {
    throw new RuntimeException('Concurrency worker requires an isolated local F1 test database.');
}

config(['database.default' => 'mysql', 'database.connections.mysql' => $connection]);
DB::purge('mysql');
DB::connection()->getPdo();
touch($input['ready']);
$deadline = microtime(true) + 15;
while (! file_exists($input['go'])) {
    if (microtime(true) > $deadline) {
        throw new RuntimeException('Concurrency barrier timed out.');
    }
    usleep(10000);
}

try {
    $workspace = $app->make(AcceptWorkspaceInvitation::class)->handle(User::findOrFail($input['user_id']), $input['token']);
    echo json_encode(['accepted' => true, 'workspace_id' => $workspace->id], JSON_THROW_ON_ERROR);
} catch (ValidationException|HttpException $exception) {
    echo json_encode(['accepted' => false, 'status' => $exception instanceof HttpException ? $exception->getStatusCode() : 422], JSON_THROW_ON_ERROR);
}
