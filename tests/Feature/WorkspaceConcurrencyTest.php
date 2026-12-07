<?php

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Models\WorkspaceMembership;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

test('mysql serializes simultaneous acceptance for the final member slot', function (bool $sameInvite) {
    if (getenv('F1_MYSQL_CONCURRENCY') !== '1') {
        $this->markTestSkipped('Set F1_MYSQL_CONCURRENCY=1 to run isolated local MySQL race tests.');
    }

    $originalDefault = config('database.default');
    $originalMysql = config('database.connections.mysql');
    expect(in_array($originalMysql['host'], ['127.0.0.1', 'localhost', '::1'], true))->toBeTrue();
    $databaseName = 'ipon_natin_f1_test_'.Str::lower(Str::random(12));
    $admin = array_merge($originalMysql, ['url' => null, 'database' => null]);
    $connection = array_merge($originalMysql, ['url' => null, 'database' => $databaseName]);
    config(['database.connections.f1_admin' => $admin]);
    $created = false;
    $workers = [];
    $barrier = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ipon-f1-'.Str::random(12);
    mkdir($barrier);

    try {
        DB::connection('f1_admin')->statement('CREATE DATABASE `'.$databaseName.'`');
        $created = true;
        config(['database.default' => 'mysql', 'database.connections.mysql' => $connection]);
        DB::purge('mysql');
        Schema::clearResolvedInstance('db.schema');
        expect(Artisan::call('migrate', ['--database' => 'mysql', '--force' => true, '--no-interaction' => true]))->toBe(0);

        $workspace = Workspace::factory()->create();
        WorkspaceMembership::factory()->for($workspace)->create();
        $first = User::factory()->google()->create();
        $second = $sameInvite ? $first : User::factory()->google()->create();
        $firstToken = str_repeat('a', 64);
        $secondToken = $sameInvite ? $firstToken : str_repeat('b', 64);
        WorkspaceInvitation::factory()->for($workspace)->create(['email' => $first->google_email, 'token_hash' => hash('sha256', $firstToken)]);
        if (! $sameInvite) {
            WorkspaceInvitation::factory()->for($workspace)->create(['email' => $second->google_email, 'token_hash' => hash('sha256', $secondToken)]);
        }

        foreach ([[$first, $firstToken], [$second, $secondToken]] as $index => [$user, $token]) {
            $process = new Process([PHP_BINARY, base_path('tests/Fixtures/accept-workspace-invite.php')], base_path(), [
                'APP_ENV' => 'testing', 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
            ]);
            $process->setTimeout(25)->setInput(json_encode([
                'connection' => $connection, 'user_id' => $user->id, 'token' => $token,
                'ready' => $barrier.DIRECTORY_SEPARATOR.$index, 'go' => $barrier.DIRECTORY_SEPARATOR.'go',
            ], JSON_THROW_ON_ERROR));
            $process->start();
            $workers[] = $process;
        }

        $deadline = microtime(true) + 15;
        while (! file_exists($barrier.DIRECTORY_SEPARATOR.'0') || ! file_exists($barrier.DIRECTORY_SEPARATOR.'1')) {
            foreach ($workers as $worker) {
                if (! $worker->isRunning()) {
                    throw new RuntimeException('Concurrency worker could not start: '.$worker->getErrorOutput());
                }
            }
            if (microtime(true) > $deadline) {
                throw new RuntimeException('Concurrency workers did not reach the barrier.');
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

        expect(array_column($results, 'accepted'))->toContain(true, false);
        $this->assertDatabaseCount('workspace_memberships', 2);
        expect(WorkspaceInvitation::query()->whereNotNull('accepted_at')->count())->toBe(1);
    } finally {
        foreach ($workers as $worker) {
            if ($worker->isRunning()) {
                $worker->stop(1);
            }
        }
        DB::purge('mysql');
        if ($created) {
            DB::connection('f1_admin')->statement('DROP DATABASE `'.$databaseName.'`');
        }
        DB::purge('f1_admin');
        config(['database.default' => $originalDefault, 'database.connections.mysql' => $originalMysql]);
        Schema::clearResolvedInstance('db.schema');
        foreach (glob($barrier.DIRECTORY_SEPARATOR.'*') as $file) {
            unlink($file);
        }
        rmdir($barrier);
    }
})->with(['same invitation' => true, 'different invitations' => false]);
