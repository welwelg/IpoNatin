<?php

namespace App\Console\Commands;

use App\Actions\Finance\SavingsTransition;
use App\Models\Workspace;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

#[Signature('savings:transition {--workspace= : Only this workspace} {--inspect : Read-only reconciliation inventory} {--rollback : Only before any subsequent financial write}')]
#[Description('Inspect or convert F4 reservations into independent savings, preserving source rows and total funds')]
class TransitionSavings extends Command
{
    public function handle(SavingsTransition $transition): int
    {
        $query = Workspace::query()->orderBy('id');
        if ($this->option('workspace') !== null) {
            $query->whereKey($this->option('workspace'));
        }
        $workspaces = $query->get();
        try {
            if (DB::table('savings_allocations')->whereNotIn('workspace_id', Workspace::query()->select('id'))->exists()) {
                throw new RuntimeException('Orphaned savings allocations reference a missing workspace. Conversion stopped.');
            }
            foreach ($workspaces as $workspace) {
                $this->line(json_encode($transition->inspect($workspace), JSON_THROW_ON_ERROR));
            }
            if ($this->option('inspect')) {
                return self::SUCCESS;
            }
            foreach ($workspaces as $workspace) {
                if ($this->option('rollback')) {
                    $transition->rollback($workspace);
                } else {
                    $transition->convert($workspace);
                }
                $this->line(json_encode($transition->inspect($workspace->refresh()), JSON_THROW_ON_ERROR));
            }
        } catch (Throwable $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
