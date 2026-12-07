# F2 — Accounts & Transactions

Status: PLANNED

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

The currency, monthly reporting timezone, negative-balance policy, and fee-account selection must be settled and documented during implementation. The example above assumes the fee is charged to the source; it does not imply currency conversion support.

## Dependencies

[F1 — Google Login & Partner Workspace](F1-google-login-and-partner-workspace.md) provides authentication, membership, and record isolation. Delivery requires workspace-scoped accounts, categories, transactions, and reliable balance calculations.

## Acceptance criteria

- [ ] Both partners can create and use multiple accounts, including every listed type, with labels and opening balances.
- [ ] Income and expenses record amount, date, note, creator, account, and category; transfers record their source, destination, creator, and any fee and expense category.
- [ ] Account and category references are validated within the current workspace; outsiders cannot list, create, view, or edit its records.
- [ ] A transfer updates both balances and its optional fee atomically; invalid input or a save failure leaves no partial transfer or fee effects.
- [ ] Transfer principal is excluded from income and expense totals, fees count once as expenses, and opening balances are excluded from income.
- [ ] History displays saved transactions and supports date, type, account, and category filters without exposing another workspace's records.
- [ ] Editing income or expenses correctly replaces prior effects, including changes to amount, date, account, and category, while preserving the creator.
- [ ] Editing a transfer or fee correctly replaces prior effects across old and new accounts and affected monthly totals, without double counting.
- [ ] Balance and reporting tests cover opening balances, income, expenses, transfers with and without fees, edits, and rollback on failure using explicit expected amounts.
- [ ] Currency, precision, reporting timezone, negative-balance behavior, and fee-account rules are documented and their applicable checks pass before completion.

## Initial evidence

The [models](../../app/Models/), [migrations](../../database/migrations/), [routes](../../routes/web.php), and [tests](../../tests/) contain starter functionality, with no financial account, category, transaction, transfer, or balance calculation implementation or tests identified. No F2 acceptance criteria have been verified.
