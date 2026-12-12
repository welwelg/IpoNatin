<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            $table->unsignedTinyInteger('savings_version')->default(1);
        });
        Schema::table('savings_goals', function (Blueprint $table) {
            $table->uuid('achievement_id')->nullable()->unique();
            $table->dateTime('achieved_at')->nullable();
            $table->string('achievement_source', 20)->nullable();
        });
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('kind', 32)->change();
            $table->unsignedBigInteger('account_id')->nullable()->change();
            $table->unsignedBigInteger('savings_goal_id')->nullable();
            $table->dateTime('effective_at')->nullable();
            $table->uuid('operation_key')->nullable();
            $table->char('payload_hash', 64)->nullable();
            $table->unsignedBigInteger('reversal_of_id')->nullable()->unique();
            $table->unsignedBigInteger('allocation_id')->nullable()->unique();
            $table->json('audit')->nullable();
            $table->unique(['workspace_id', 'operation_key']);
            $table->index(['workspace_id', 'savings_goal_id', 'occurred_on', 'id'], 'savings_history_index');
            $table->foreign(['savings_goal_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('savings_goals');
            $table->foreign(['reversal_of_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('transactions');
            $table->foreign('allocation_id')->references('id')->on('savings_allocations');
        });
        Schema::table('transaction_entries', function (Blueprint $table) {
            $table->unsignedBigInteger('account_id')->nullable()->change();
            $table->unsignedBigInteger('savings_goal_id')->nullable();
            $table->foreign(['savings_goal_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('savings_goals');
            $table->index(['savings_goal_id', 'workspace_id']);
        });
        Schema::create('savings_conversions', function (Blueprint $table) {
            $table->foreignId('workspace_id')->primary()->constrained();
            $table->json('snapshot');
            $table->dateTime('converted_at');
        });
        Schema::create('transaction_revisions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('transaction_id');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('member_name');
            $table->json('snapshot');
            $table->dateTime('recorded_at');
            $table->foreign(['transaction_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('transactions');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        throw new RuntimeException('Retain financial data. Use savings:transition --rollback before F5 writes, or reconcile a forward fix.');
    }
};
