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
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('category_id');
            $table->char('month', 7);
            $table->bigInteger('limit_minor');
            $table->timestamps();
            $table->unique(['workspace_id', 'category_id', 'month']);
            $table->foreign(['category_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('categories');
        });

        Schema::create('savings_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->bigInteger('target_minor');
            $table->timestamps();
            $table->unique(['id', 'workspace_id']);
        });

        Schema::create('savings_allocations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('savings_goal_id');
            $table->unsignedBigInteger('account_id');
            $table->bigInteger('amount_minor');
            $table->timestamps();
            $table->unique(['workspace_id', 'savings_goal_id', 'account_id'], 'savings_allocation_unique');
            $table->index(['account_id', 'workspace_id']);
            $table->foreign(['savings_goal_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('savings_goals')->cascadeOnDelete();
            $table->foreign(['account_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('accounts');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('savings_allocations');
        Schema::dropIfExists('savings_goals');
        Schema::dropIfExists('budgets');
    }
};
