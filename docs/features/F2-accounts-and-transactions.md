# F2 — Accounts & Transactions

**F5 integration — 2026-12-12:** [F5](F5-savings-transactions-and-goal-lifecycle.md) extends the existing ledger/history with real goal-side postings, immutable savings snapshots, linked reversals and ordinary-transaction revision audits. Converted-workspace total funds include accounts plus current goal funds. Existing F2 principal/fee/month rules and historical completion evidence remain intact; edits cannot overdraw an account that supports a currently funded goal.

Status: IMPLEMENTED

[Roadmap](../README.md) · [Implemented](../implemented.md) · [Changes](../changes.md)

## Goal

Give both partners an accurate shared view of manually tracked account balances and financial activity.

## Scope

- Multiple accounts with types GoTyme, MariBank, GCash, Maya, BPI, Cash, and Custom. Every account has a label and opening balance.
- Income, expenses, and transfers, recording amount, date, optional note, creator, and relevant account and category. Transfers identify both source and destination accounts; fees have an expense category.
- Transaction history with date, type, account, and category filters.
- Transaction editing with correct balance and reporting recalculation.

Accounts are manual records. Bank connections, automatic imports, and movement of real money are outside this feature.

## Workflow

1. Either member adds a workspace account, selects its type, and enters a label and opening balance.
2. A member records income or an expense against an account and category, or a transfer between two distinct accounts in the workspace, optionally including a transfer fee.
3. The server validates the request and membership, records the creator, and saves the transaction and all balance effects as one operation.
4. Both partners browse the same history and apply filters.
5. When a transaction is edited, its previous effects are replaced with its new effects across every affected account and report, preserving its original creator.

## Balance and reporting rules

- Account balance = opening balance + income − expenses (including transfer fees charged to that account) + incoming transfers − outgoing transfers. Count each fee only once.
- Transfer principal moves between accounts atomically and counts as neither income nor expense. Any fee counts once as an expense and reduces total tracked balance by the fee only.
- Example: source balance 1,000, destination balance 200, transfer 300, and source fee 10 result in balances 690 and 500. Monthly income is unchanged; monthly expenses increase by 10. The combined balance changes from 1,200 to 1,190.
- Editing that transfer to 250 with a source fee of 5 must produce balances 745 and 450 from the same starting balances, with only 5 in expenses. The original transfer and fee effects must not remain.
- Amounts and totals must use consistent precision without floating-point drift. Opening balances establish starting balances and are not income.

Implementation rules confirmed on 2026-12-08:

- Currency is PHP only. Inputs accept up to two decimal places and nine whole-number digits; stored amounts and balance calculations use integer centavos. Scientific notation and fractional centavos are rejected. No currency conversion is supported.
- Transaction dates are calendar dates in Asia/Manila, stored as `YYYY-MM-DD`. The summary defaults to the current Manila month and can be changed explicitly. Date filters are inclusive.
- Negative opening and tracked balances are allowed because these are manual records. Income, expense, and transfer amounts must be positive; fees must be zero or positive.
- Any transfer fee is charged to the source account and must use a workspace expense category. A zero or omitted fee has no category or ledger effect.
- Monthly totals cover the selected month across the workspace, independently of history filters. Account balances always include all saved activity, independently of date and history filters.

## Dependencies

[F1 — Google Login & Partner Workspace](F1-google-login-and-partner-workspace.md) provides authentication, membership, and record isolation. Delivery requires workspace-scoped accounts, categories, transactions, and reliable balance calculations.

## Acceptance criteria

The criteria below retain F2's existing implementation evidence. The planned extension is described separately and does not advance any F5 acceptance criterion.

- [x] Both partners can create and use multiple accounts, including every listed type, with labels and opening balances.
- [x] Income and expenses record amount, date, note, creator, account, and category; transfers record their source, destination, creator, and any fee and expense category.
- [x] Account and category references are validated within the current workspace; outsiders cannot list, create, view, or edit its records.
- [x] A transfer updates both balances and its optional fee atomically; invalid input or a save failure leaves no partial transfer or fee effects.
- [x] Transfer principal is excluded from income and expense totals, fees count once as expenses, and opening balances are excluded from income.
- [x] History displays saved transactions and supports date, type, account, and category filters without exposing another workspace's records.
- [x] Editing income or expenses correctly replaces prior effects, including changes to amount, date, account, and category, while preserving the creator.
- [x] Editing a transfer or fee correctly replaces prior effects across old and new accounts and affected monthly totals, without double counting.
- [x] Balance and reporting tests cover opening balances, income, expenses, transfers with and without fees, edits, and rollback on failure using explicit expected amounts.
- [x] Currency, precision, reporting timezone, negative-balance behavior, and fee-account rules are documented and their applicable checks pass before completion.
- [x] Browser verification confirms the reusable account cards, forms, filters, pagination, and stacked mobile transaction rows work without clipping or horizontal scrolling in light and dark themes. Completion is **user-reported**, not independently observed in this session.

## Implementation and verification — 2026-12-08

The Dashboard links to **Accounts & transactions**. `/finance` redirects the signed-in Google user to their workspace's finance screen, or F1 onboarding when they have no membership. Every finance route reuses F1's Google-session middleware and `WorkspacePolicy::view`; scoped nested bindings and workspace-constrained validation reject foreign records. Database composite foreign keys also keep account, category, transaction, and ledger references in the same workspace. F1's existing routes and permissions are preserved.

- [Models](../../app/Models/) and the [additive F2 migration](../../database/migrations/2026_12_08_000254_create_accounts_table.php) define accounts, income/expense categories, transaction records, and signed ledger entries. Opening balances are separate from activity. Account nicknames and opening balances can be edited.
- [SaveTransaction](../../app/Actions/Finance/SaveTransaction.php) saves or replaces the header and all ledger effects inside one database transaction, serializes workspace writes with a row lock, and retains the original creator. A transfer creates two principal entries plus an expense entry only when a fee exists. Balances are derived from the opening balance plus ledger sums, with no mutable balance cache.
- [FinanceOverview](../../app/Actions/Finance/FinanceOverview.php) supplies current balances, monthly totals, scoped categories, and history ordered by date and ID, paginated at 15 records. Account filters include either transfer side; category filters include fee categories. Pagination preserves filters.
- The [finance screen and feature components](../../resources/js/pages/finance/) use existing shadcn Cards, dialogs, Selects, inputs, buttons, semantic theme tokens, and the existing 10px radius. Cards show a generic Wallet icon, provider, nickname, and tracked balance. History uses stacked rows on narrow screens. Pure formatting and money display helpers stay outside the page component.

Verification:

- `php artisan test --compact tests/Feature/FinanceTest.php`: **48 passed, 899 assertions**. Coverage includes both equal members and every provider, opening balances and edits, precise centavos, overdrafts, original creator preservation, cross-workspace requests/references, date/type/account/category filters, page 2, Manila month rollover, the explicit transfer/edit examples, fee removal, transaction type changes, and injected storage failures during destination and fee insertion on both create and edit.
- After the final ledger indexes were added, the focused F2 suite plus F1's isolated MySQL race tests passed again: **50 passed, 915 assertions**.
- Full suite with `F1_MYSQL_CONCURRENCY=1`: **115 passed, 2 existing disabled two-factor tests skipped, 1,238 assertions**. F1's concurrency tests use isolated temporary local MySQL databases and successfully run the F2 schema there; the F2 balance/rollback cases run on SQLite in memory. Concurrent F2 writes have not been separately race-tested on MySQL.
- `php vendor/bin/phpstan analyse --no-progress --error-format=table`, `php vendor/bin/pint --dirty --format agent`, `npm.cmd run types:check`, targeted `vp lint`/format checks, and `npm.cmd run build` passed. The existing optional `fontaine` build warning remains; dependencies were not changed.
- At the initial implementation checkpoint, no connected browser was available and F2 remained IN_PROGRESS. On 2026-12-08 the user reported completion of the remaining F2 browser QA. That evidence is recorded as **user-reported**; the agent did not rerun or independently observe those browser checks. No device matrix, screenshots, or additional browser-test counts are asserted.

All F2 acceptance criteria are now recorded as satisfied using the passing server tests and the user-reported browser QA. F2 is **IMPLEMENTED** as of 2026-12-08. F4's new availability labels and savings reservation guards are separate integration work: the original F2 calculations and transaction tests remain covered, while F4 visual QA is still pending.

The F2 migration was applied with `php artisan migrate --path=database/migrations/2026_12_08_000254_create_accounts_table.php --no-interaction` to the verified **local** MySQL database (`APP_ENV=local`, loopback host). `migrate:status` confirms F1's four migrations remain applied and F2 is applied as batch 3. No seeder, demo account, or financial record was created in the application database. Other environments must apply the committed migration before using F2.

No bank connection, real money movement, F3 notification, or F4 budget/savings behavior was added.

## Planned F5 integration — 2026-12-11

[F5 — Savings Transactions & Goal Lifecycle](F5-savings-transactions-and-goal-lifecycle.md) is **PLANNED** and depends on F1/F2/F4. It will extend the existing ledger and transaction history with Savings In (account → goal), Savings Out (goal → account), and Savings Purchase (goal → expense), including effective date/time and responsible-member attribution. Savings In will reduce account card balances; Savings Out will increase destination balances; direct goal purchases will count once toward expenses and applicable budgets. Internal savings principal must not count as income or expense. Bank-to-cash withdrawals remain regular F2 account transfers, including existing fee rules.

Today's F2 account-only transaction schema, supported kinds, balance formula, and historical acceptance records remain unchanged by this specification. F5-06 defines the future shared account-plus-goal accounting contract; F5-07 gates the safe conversion of F4 reservations, legacy history compatibility, and verified total-funds conservation. No F5 behavior is claimed by F2's checked criteria. [F3 notifications](F3-notifications.md) are planned after F5 so the new committed movement types can be included.

## Initial evidence (2026-11-30)

The [models](../../app/Models/), [migrations](../../database/migrations/), [routes](../../routes/web.php), and [tests](../../tests/) contain starter functionality, with no financial account, category, transaction, transfer, or balance calculation implementation or tests identified. No F2 acceptance criteria have been verified.
