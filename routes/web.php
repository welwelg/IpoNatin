<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\SavingsAllocationController;
use App\Http\Controllers\SavingsGoalController;
use App\Http\Controllers\SavingsMovementController;
use App\Http\Controllers\SavingsReversalController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Controllers\WorkspaceInvitationController;
use App\Http\Middleware\EnsureGoogleIdentity;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::get('auth/google/redirect', [GoogleAuthController::class, 'redirect'])
    ->middleware('throttle:10,1')->name('google.redirect');
Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])
    ->middleware('throttle:10,1')->name('google.callback');
Route::get('invites/{token}', [WorkspaceInvitationController::class, 'show'])
    ->where('token', '[a-f0-9]{64}')->middleware('throttle:30,1')->name('workspace-invitations.show');

Route::middleware(['auth', EnsureGoogleIdentity::class])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('finance', [FinanceController::class, 'index'])->name('finance.index');
    Route::get('workspace', [WorkspaceController::class, 'index'])->name('workspaces.index');
    Route::get('workspaces/create', [WorkspaceController::class, 'create'])->name('workspaces.create');
    Route::post('workspaces', [WorkspaceController::class, 'store'])
        ->middleware('throttle:10,1')->name('workspaces.store');
    Route::post('invites/{token}/accept', [WorkspaceInvitationController::class, 'accept'])
        ->where('token', '[a-f0-9]{64}')->middleware('throttle:10,1')->name('workspace-invitations.accept');

    Route::middleware('can:view,workspace')->group(function () {
        Route::scopeBindings()->group(function () {
            Route::post('workspaces/{workspace}/budgets', [BudgetController::class, 'store'])->name('workspaces.budgets.store');
            Route::post('workspaces/{workspace}/savings-goals', [SavingsGoalController::class, 'store'])->name('workspaces.savings-goals.store');
            Route::patch('workspaces/{workspace}/savings-goals/{savingsGoal}', [SavingsGoalController::class, 'update'])->name('workspaces.savings-goals.update');
            Route::post('workspaces/{workspace}/savings-goals/{savingsGoal}/allocations', [SavingsAllocationController::class, 'store'])->name('workspaces.savings-goals.allocations.store');
            Route::post('workspaces/{workspace}/savings-goals/{savingsGoal}/movements', [SavingsMovementController::class, 'store'])->name('workspaces.savings-goals.movements.store');
            Route::post('workspaces/{workspace}/transactions/{transaction}/reversals', [SavingsReversalController::class, 'store'])->name('workspaces.transactions.reversals.store');
            Route::get('workspaces/{workspace}/finance', [FinanceController::class, 'show'])->name('finance.show');
            Route::post('workspaces/{workspace}/accounts', [AccountController::class, 'store'])->name('workspaces.accounts.store');
            Route::patch('workspaces/{workspace}/accounts/{account}', [AccountController::class, 'update'])->name('workspaces.accounts.update');
            Route::post('workspaces/{workspace}/categories', [CategoryController::class, 'store'])->name('workspaces.categories.store');
            Route::post('workspaces/{workspace}/transactions', [TransactionController::class, 'store'])->name('workspaces.transactions.store');
            Route::patch('workspaces/{workspace}/transactions/{transaction}', [TransactionController::class, 'update'])->name('workspaces.transactions.update');
        });
        Route::get('workspaces/{workspace}', [WorkspaceController::class, 'show'])->name('workspaces.show');
        Route::post('workspaces/{workspace}/invitations', [WorkspaceInvitationController::class, 'store'])
            ->middleware('throttle:10,1')->name('workspaces.invitations.store');
    });
});

require __DIR__.'/settings.php';
