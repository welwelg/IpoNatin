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
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 20);
            $table->string('nickname', 100);
            $table->bigInteger('opening_balance_minor');
            $table->timestamps();
            $table->unique(['id', 'workspace_id']);
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('kind', 10);
            $table->timestamps();
            $table->unique(['id', 'workspace_id']);
            $table->unique(['workspace_id', 'kind', 'name']);
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kind', 10);
            $table->unsignedBigInteger('account_id');
            $table->unsignedBigInteger('destination_account_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedBigInteger('fee_category_id')->nullable();
            $table->bigInteger('amount_minor');
            $table->bigInteger('fee_minor')->default(0);
            $table->date('occurred_on');
            $table->string('note', 1000)->nullable();
            $table->timestamps();
            $table->unique(['id', 'workspace_id']);
            $table->index(['workspace_id', 'occurred_on', 'id']);
            $table->foreign(['account_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('accounts');
            $table->foreign(['destination_account_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('accounts');
            $table->foreign(['category_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('categories');
            $table->foreign(['fee_category_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('categories');
        });

        Schema::create('transaction_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedBigInteger('account_id');
            $table->string('kind', 10);
            $table->bigInteger('amount_minor');
            $table->index(['workspace_id', 'kind']);
            $table->index(['account_id', 'workspace_id']);
            $table->index(['transaction_id', 'workspace_id']);
            $table->foreign(['transaction_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('transactions')->cascadeOnDelete();
            $table->foreign(['account_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('accounts');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaction_entries');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('accounts');
    }
};
