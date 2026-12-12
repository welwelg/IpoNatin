# F4 — Budgets & Savings

**Current accounting boundary — 2026-12-12:** the local workspace has completed [F5's reservation conversion](F5-savings-transactions-and-goal-lifecycle.md). Its savings are now independent goal ledger funds, and account balances exclude them. The reservation calculations and verification below describe delivered F4 and remain applicable only to version-1 compatibility workspaces. Historical F4 evidence and its pending browser acceptance are preserved.

Status: IN_PROGRESS

[Roadmap](../README.md) · [Implemented](../implemented.md) · [Changes](../changes.md)

## Goal

Help both partners plan monthly spending and set aside money for shared goals while keeping tracked balances accurate.

## Scope

- Monthly budget limits per expense category, showing spent amount, remaining budget, and over-budget status.
- Shared savings goals with target amounts and allocations from existing tracked account balances.
- A shared dashboard showing total tracked balance, monthly income and expenses, budget progress, savings progress, and recent activity.

## Workflow

1. Either partner sets a limit for an expense category and month.
2. Committed F2 expenses contribute to the matching month and category. Budget views show spent amount and remaining budget, flagging spending above the limit.
3. Either partner creates a savings goal with a target amount, then sets aside money from an existing account for that goal.
4. An allocation records which account holds the money. It reduces the account's amount available to spend while leaving the tracked balance unchanged. Adjusting or releasing the allocation changes availability and savings progress without creating income or an expense.
5. Both partners view the same dashboard totals, budgets, savings progress, and recent activity. Transaction edits refresh affected monthly totals and progress.

## Calculation rules

- Category spent = expenses in that category for the selected month, including any transfer fees assigned to that category. Transfer principal and savings allocations are excluded.
- Remaining budget = category limit − category spent. Over-budget status applies when spent exceeds the limit; show the excess clearly rather than hiding a negative remainder.
- Account available to spend = tracked account balance − money set aside from that account across all savings goals.
- Total tracked balance = sum of tracked account balances, including money set aside for savings. Do not add savings allocations to that total again.
- Goal progress = money currently set aside for the goal compared with its target. A goal target by itself does not reserve money.
- Example: an account with a tracked balance of 1,000 and a savings allocation of 300 still shows a tracked balance of 1,000 and an available amount of 700. Releasing 100 makes savings 200 and availability 800; it creates no income or expense.

### Implemented rules

- Use F2's PHP currency and integer centavos. Money inputs accept up to nine whole digits and two decimal places; fractions of a centavo and scientific notation are rejected. Budget limits may be zero; goal targets must be positive.
- A reporting month is a Manila calendar month from its first date through its last date, inclusive. Stored F2 dates remain `YYYY-MM-DD`; the default month is computed in Asia/Manila. A unique workspace/category/month key permits one expense-category limit, replaced when saved again. There is no automatic rollover or savings interest.
- Budgets and monthly income/expenses use the same `MonthlyActivity` ledger aggregation as F2. Only expense entries contribute to category spending; transfer fees use their fee expense category. Principal entries and savings allocations never enter income or expense totals.
- Balances, reservations, and availability include all saved F2 activity, independently of the selected month. Budget usage totals include only categories with a limit. Recent activity is the latest five transactions across all dates, ordered by date and ID.
- A savings allocation sets the exact reserved amount for one goal/account pair. Saving the same amount twice does not add it twice. Zero releases the allocation; reducing an allocation releases the difference. Different goals share the same account's remaining availability. A target alone never reserves funds.
- Goals may exceed their target if funds remain available. Lowering a target leaves reservations intact. Saved amounts remain exact; remaining is clamped at zero and displayed progress is capped at 100%, calculated with integer division.
- An allocation increase is rejected if it would leave its holding account with unsupported savings. Expense/transfer writes, opening-balance edits, and all transaction edits are rejected atomically if any reserved account would fall below its reservation. This includes removing income or incoming transfers from an old account. Release savings before spending or moving the backing funds. Unreserved accounts retain F2's allowed negative balances.
- Allocation changes, F2 transaction writes/edits, and opening-balance edits acquire the same workspace row lock inside their database transaction. Unique allocation keys and workspace-scoped foreign keys reinforce this boundary. Rejected changes restore the prior record, ledger effects, reservations, and reports. Reductions/releases do not create income or expenses.

## Dependencies

[F2 — Accounts & Transactions](F2-accounts-and-transactions.md) provides accounts, categories, balances, dates, and history. [F1 — Google Login & Partner Workspace](F1-google-login-and-partner-workspace.md) provides shared access and isolation. F4 was brought forward ahead of [F3 — Notifications](F3-notifications.md) at the user's request; F3 is not a functional prerequisite and remains PLANNED.

## Acceptance criteria

- [x] Either partner can set and view shared monthly limits per expense category, with spending attributed to the correct category and month.
- [x] Budget views show spent, remaining, and over-budget status accurately, including at the exact limit and above it.
- [x] Category spending includes applicable transfer fees and excludes transfer principal and savings allocations.
- [x] Either partner can create a goal with a target and track money set aside from identified existing accounts.
- [x] Setting aside, adjusting, and releasing money updates goal progress and availability without changing tracked balances, income, or expenses.
- [x] Multiple goals and accounts do not double count reserved money or add savings to total tracked balance a second time.
- [x] The shared dashboard supplies total tracked balance, available-to-spend, monthly income and expenses, budget progress, savings progress, and recent activity from workspace records; server responses and component composition are verified.
- [x] Transaction edits update affected monthly summaries and budget calculations consistently with F2's corrected balances.
- [x] Budget, savings, and dashboard reads and writes require workspace membership and provide equal access to both partners.
- [x] Tests verify month boundaries, budget limits, fees, transaction edits, allocation/release arithmetic, multiple goals, and workspace isolation.
- [x] Availability rules for unsupported savings, spending, transfers, and concurrent allocation changes are documented and verified before completion.
- [ ] Browser QA verifies Dashboard/F4 dialogs, budget and goal editing, allocation/release, error feedback, focus, and the finance link on mobile and desktop in light/dark themes, without horizontal scrolling or overlapping content.

## Delivery evidence — 2026-12-08

The existing work was resumed from the uncommitted F4 files; no staged changes were present. Budgets, goals, allocation/release operations, the populated Dashboard, shared F2 calculations, workspace isolation, and reservation guards were already present. The resumed review retained those implementations, added regressions for increasing an existing allocation and rejecting an expense edit without changing the old budget/ledger, used integer division for savings percentages, and made long budget/goal titles shrink within their card headers.

- [Dashboard](../../resources/js/pages/dashboard.tsx) composes the [F4 components](../../resources/js/components/dashboard/) using existing shadcn Cards, dialogs, inputs, buttons, Selects, semantic light/dark tokens, and the shared 10px radius. Cards stack on narrow screens; recent transactions use stacked rows. The existing **Accounts & transactions** link still uses the generated `finance.index` helper and retains `/finance` and `/workspaces/{workspace}/finance`.
- [DashboardController](../../app/Http/Controllers/DashboardController.php) resolves the signed-in user's membership, then calls F1's `WorkspacePolicy::view`. The financial Dashboard now requires the same Google-session middleware as F2; a user without membership is sent to F1 onboarding. Budgets and savings writes use that middleware, the existing workspace policy, scoped nested bindings, and workspace-constrained Form Requests. F1 invitation endpoints and policy implementation remain unchanged.
- [AccountBalances](../../app/Actions/Finance/AccountBalances.php), [MonthlyActivity](../../app/Actions/Finance/MonthlyActivity.php), and [DashboardOverview](../../app/Actions/Finance/DashboardOverview.php) provide shared balances, reservations, monthly totals, category spending, budgets, goal progress, and recent activity. F2 `FinanceOverview` reuses them; [SaveTransaction](../../app/Actions/Finance/SaveTransaction.php) and [SaveAccount](../../app/Actions/Finance/SaveAccount.php) enforce reservation coverage within the same transaction as the financial write.
- [SaveBudget](../../app/Actions/Finance/SaveBudget.php) replaces a monthly category limit. [SaveSavingsAllocation](../../app/Actions/Finance/SaveSavingsAllocation.php) replaces or releases reservations under the workspace lock. The [F4 migration](../../database/migrations/2026_12_08_003945_create_budgets_table.php) adds budgets, savings goals, and savings allocations with unique/composite keys. Existing F1/F2 migrations are unchanged.

F4 remains **IN_PROGRESS** while browser acceptance is pending. No F4 completion entry belongs in `implemented.md` yet. F3 notifications remain PLANNED and were not implemented.

### Verified checks

- Focused F2/F4/Dashboard regression run: `php artisan test --compact tests/Feature/BudgetSavingsTest.php tests/Feature/DashboardTest.php tests/Feature/FinanceTest.php` — **82 passed, 1,468 assertions**. This includes all 48 existing F2 cases. Tests exercise below/exact/over/zero limits, year/month boundaries, fees, category/date/amount edits, allocation/release and repeat assignment, multiple goals/accounts, failed increases and financial edits, equal partner access, cross-workspace rejection, and the latest-five activity limit.
- Full suite with `F1_MYSQL_CONCURRENCY=1` and `F4_MYSQL_CONCURRENCY=1`: `php artisan test --compact` — **152 passed, 2 existing disabled two-factor tests skipped, 1,853 assertions**. All five F4 savings race cases and both F1 invitation race cases executed successfully.
- Isolated local MySQL savings races verify that exactly one competing operation succeeds: allocation versus another allocation, expense, transfer including fee, opening-balance edit, and income edit. Reservations never exceed the holding account's resulting balance. The test creates and drops temporary `ipon_natin_f4_test_*` databases; normal application records are not used.
- `npm.cmd run types:check`, targeted frontend lint/format checks, `php vendor/bin/pint --dirty --format agent`, `php vendor/bin/phpstan analyse --no-progress --error-format=table`, and `npm.cmd run build` passed. Analysis remains at level 7 without ignores or baseline changes. Dependencies and theme tokens are unchanged. The build retains the existing optional `fontaine` warning.
- `node --test tests/Unit/app-header-navigation.test.mjs` — **14 passed**. Dashboard remains the active section for finance pages; Workspace remains the active section for member/invitation pages.
- Read-only local configuration/migration checks report `APP_ENV=local`, MySQL at `127.0.0.1`, F1/F2 migrations applied, and the F4 migration already applied as batch 4. The resumed work did not rerun application migrations or seeders, or create demo application records. New environments must apply the F4 migration before using this code.

### Pending checks

Browser discovery returned no available browser. Mobile/desktop light/dark rendering, dialog focus and interactions, long-title layout, no-horizontal-scroll behavior, and live click-through to Accounts & Transactions could not be verified. These are source-reviewed and build-checked only. Prior F2 user-reported QA does not establish F4 browser acceptance.

## Planned F5 transition — 2026-12-11

[F5 — Savings Transactions & Goal Lifecycle](F5-savings-transactions-and-goal-lifecycle.md) is **PLANNED**, building on F1/F2 and this feature's existing goals, jars, budgets, and reservations. F4 currently sets exact per-account reservations: it reduces availability without reducing the tracked account balance or creating savings transactions. The current rules, checked acceptance criteria, pending browser QA, and **IN_PROGRESS** status above remain intact.

F5 will replace that accounting model only after a verified transition: Ipon will move account funds into an independent goal balance; Bawi will return them; Savings Purchase will spend goal funds as one expense and update applicable budgets. Total funds will then be account balances plus current goal balances. F5-04 will preserve durable completion achievements separately from current jar fill. F5-07 documents conversion provenance, prevention of duplicate deductions, exact before/after total-funds equality, and rollback/recovery verification. Its plan must not be treated as an applied migration or retroactive evidence of F4 transaction history. F4's existing savings reservation tests do not verify F5.

[F3 notifications](F3-notifications.md) will follow F5 to include committed savings events; notification delivery is not a dependency of F4 or F5.

## Initial evidence (2026-11-30)

The [dashboard](../../resources/js/pages/dashboard.tsx) is a placeholder; its [tests](../../tests/Feature/DashboardTest.php) check access only. No budget, savings, allocation, or financial dashboard implementation or regression tests were identified in [application source](../../app/), [migrations](../../database/migrations/), or [tests](../../tests/). No F4 acceptance criteria have been verified.
