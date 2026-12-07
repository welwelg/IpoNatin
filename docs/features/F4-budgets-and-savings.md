# F4 — Budgets & Savings

Status: PLANNED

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

Use F2's currency, precision, and reporting timezone. Before implementation, define month boundaries and how allocation changes, spending, and transfers behave when they would leave savings unsupported by the holding account. Avoid counting the same money toward multiple allocations; concurrent changes must preserve the agreed availability rules. Rollover and savings interest rules are not established by this specification.

## Dependencies

[F2 — Accounts & Transactions](F2-accounts-and-transactions.md) provides accounts, categories, balances, dates, and history. [F1 — Google Login & Partner Workspace](F1-google-login-and-partner-workspace.md) provides shared access and isolation. F4 is built after [F3 — Notifications](F3-notifications.md) in the delivery order, but F3 is not a functional prerequisite.

## Acceptance criteria

- [ ] Either partner can set and view shared monthly limits per expense category, with spending attributed to the correct category and month.
- [ ] Budget views show spent, remaining, and over-budget status accurately, including at the exact limit and above it.
- [ ] Category spending includes applicable transfer fees and excludes transfer principal and savings allocations.
- [ ] Either partner can create a goal with a target and track money set aside from identified existing accounts.
- [ ] Setting aside, adjusting, and releasing money updates goal progress and availability without changing tracked balances, income, or expenses.
- [ ] Multiple goals and accounts do not double count reserved money or add savings to total tracked balance a second time.
- [ ] The shared dashboard shows total tracked balance, monthly income and expenses, budget progress, savings progress, and recent activity from workspace records.
- [ ] Transaction edits update affected monthly summaries and budget calculations consistently with F2's corrected balances.
- [ ] Budget, savings, and dashboard reads and writes require workspace membership and provide equal access to both partners.
- [ ] Tests verify month boundaries, budget limits, fees, transaction edits, allocation/release arithmetic, multiple goals, and workspace isolation.
- [ ] Availability rules for unsupported savings, spending, transfers, and concurrent allocation changes are documented and verified before completion.

## Initial evidence

The [dashboard](../../resources/js/pages/dashboard.tsx) is a placeholder; its [tests](../../tests/Feature/DashboardTest.php) check access only. No budget, savings, allocation, or financial dashboard implementation or regression tests were identified in [application source](../../app/), [migrations](../../database/migrations/), or [tests](../../tests/). No F4 acceptance criteria have been verified.
