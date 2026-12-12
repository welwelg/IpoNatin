# F5 — Savings Transactions & Goal Lifecycle

Status: IN_PROGRESS — implementation and automated verification delivered; live browser acceptance and the original pre-schema backup sequencing criterion remain open.

[Roadmap](../README.md) · [Implemented](../implemented.md) · [Changes](../changes.md)

## Delivery checkpoint — 2026-12-12

The user authorized implementation and local conversion on 2026-12-12. The planning observations below are historical. F5 now uses the existing transaction ledger for account and goal postings; it does not maintain a second balance store. All changes remain unstaged and uncommitted.

| ID    | Implementation                                                                                               | Verification and remaining work                                                                                                                                                         |
| ----- | ------------------------------------------------------------------------------------------------------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| F5-01 | Ipon debits the selected account and credits the goal atomically.                                            | Money, history, authorization, retry, failure and MySQL race tests pass. Live jar/animation QA remains pending.                                                                         |
| F5-02 | Bawi credits any selected workspace account, including Cash and negative accounts.                           | Full/partial returns, retained achievements, retries and competing purchases verified.                                                                                                  |
| F5-03 | Shared and goal-filtered history, all three type filters, pagination, audit labels and linked reversals.     | Server filtering/page 2, partner isolation, immutable name snapshots and rendered history verified. Live filter/dialog interactions pending.                                            |
| F5-04 | Durable first achievement, static Goal reached, one success-only celebration, no reset after spending.       | Threshold races, retry/remount logic, target edits and migration recognition verified. Real animation/reduced-motion playback pending.                                                  |
| F5-05 | Direct categorized purchases, partial/full use, retained leftovers and expense refunds.                      | Balances, single-counted expenses/budgets, retries and failure paths verified. Live dialog QA pending.                                                                                  |
| F5-06 | Shared centavo ledger calculations, current account + goal totals, Manila reporting and protected edits.     | Financial, authorization, rollback and real MySQL race tests pass; no separate client balance calculations.                                                                             |
| F5-07 | Additive schema, restartable per-workspace conversion, immutable reservation snapshots and guarded rollback. | Local backup restore, populated F4 schema upgrade, conversion/retry/rollback, and actual local conversion verified. Backup includes additive schema; no pre-schema backup was captured. |

### Resolved implementation decisions

- **Approved by the user:** purchases are allowed from any funded goal, including below target. Target edits never erase an achievement; lowering a target can recognize one with `target_edit` provenance and no celebration. No automatic sweep, reset, archive or reopening is performed.
- **Approved by the user:** savings corrections use an immutable original plus a linked, reasoned reversal. A full reversal is permitted only when the credited side still has enough funds to give back. Reverse dependent purchases/returns or restore funds before reversing their funding; otherwise reject atomically. A purchase reversal refunds the goal and records negative expense in the reversal's current Manila month, preserving the original month's purchase. Reversals cannot themselves be reversed or applied twice. Corrected activity uses a new movement after the reversal.
- New effective times are Manila minute-precision local inputs between **1900-01-01 and 2099-12-31**, including backdated/future entries, consistent with F2's all-saved-activity balance rule. Store the instant as UTC `DATETIME` and the effective Manila calendar date separately. Server creation time remains separate. F2 date-only entries retain a null effective instant; migrated openings use the cutover recording date and explicitly unknown original effective time/member.
- `savings_in`, `savings_out`, `savings_purchase`, `savings_opening` and `savings_reversal` are header kinds. Entry kinds remain `transfer` for internal postings and `expense` for purchases/refunds. Each entry references its real account or goal; purchases have no fabricated account. Existing F2 kinds and fee treatment remain intact.
- UUID operation keys are unique within a workspace. A canonical hash includes member, goal, kind, account/category, amount, effective instant and note. Matching authorized retries return the original ID with `created=false`; conflicting reuse is rejected. Renames do not change the operation identity. Both members must retain current membership, including on retries.
- Achievement UUID/time/provenance are persisted with the winning transaction. Only that newly committed initiating response receives the celebration identity; both partners see durable static completion. There is no later animation queue or per-member replay: a refresh, lost response, retry or remount cannot claim the achievement again. This is at-most-once presentation, rather than a promise to deliver an animation after a disconnected response.
- Ordinary edits retain creator identity and save the previous header/entries plus editing member/time in `transaction_revisions`. They never rewrite savings headers. Accounts that have funded a currently positive goal cannot be left negative by an F2 expense, transfer, income edit or opening-balance edit. Other ordinary accounts retain F2's negative-balance behavior. Bawi can credit an already-negative destination.

### Accounting and source evidence

[SaveSavingsMovement](../../app/Actions/Finance/SaveSavingsMovement.php), [ReverseSavingsMovement](../../app/Actions/Finance/ReverseSavingsMovement.php), [GoalAchievement](../../app/Actions/Finance/GoalAchievement.php), [AccountBalances](../../app/Actions/Finance/AccountBalances.php), [DashboardOverview](../../app/Actions/Finance/DashboardOverview.php), [FinanceOverview](../../app/Actions/Finance/FinanceOverview.php), and the unchanged [MonthlyActivity](../../app/Actions/Finance/MonthlyActivity.php) share the existing ledger and workspace boundary. The [additive migration](../../database/migrations/2026_12_12_093438_add_savings_ledger_to_transactions.php) makes account references nullable for real goal-only postings, adds scoped goal/reversal references, idempotency uniqueness, achievement fields, revision audit and conversion checkpoints. Deployed F2/F4 migrations are unchanged.

The existing [Ipon dialog](../../resources/js/components/dashboard/allocation-form.tsx) offers Ipon, Bawi and Gamitin ang ipon with applicable account/category fields, a positive amount, Manila date/time and optional note/payee. Goal history links to the shared history with `savings_goal_id`; filters compose with type/date/account/category. History exposes source/destination snapshots, goal, member, effective and recording time, migration provenance and linked reversals. The existing cards, jars, budgets, summary and history receive authoritative page props after successful saves. Banknotes play only for a new committed Ipon; completion has a separate small success-only animation. Both motion rules are inside `prefers-reduced-motion: no-preference`.

### Local inventory and conversion evidence

Verified **APP_ENV=local**, MySQL **8.4.3** on **127.0.0.1**, database `ipon_natin`. Inventory before financial conversion: **1 workspace, 4 accounts, 4 goals, 6 allocations, 4 original transactions, 5 original entries, 2 budgets**. No unsupported reservations were found.

Private backup: `storage/app/private/f5-before-conversion-20261212.sql`, **33,883 bytes**, SHA-256 `eca26e75410ac90efe2848fe48ac33622f7fb162c266bdf1cab1a3733d61397f`. It was restored into a temporary `ipon_natin_f5_test_*` database; conversion, retry, exact pre-write rollback, reconversion and rejection of post-write rollback passed there. The backup already contains the additive F5 schema. Therefore it proves pre-financial-conversion restore, not a pre-schema backup. A separate isolated MySQL fixture upgrades populated F4 tables and verifies conversion/rollback without editing deployed migrations. The original checklist's strict pre-schema sequencing item remains open; it cannot be established retrospectively.

Actual local conversion used `php artisan savings:transition --no-interaction`; subsequent inspection confirmed the switch to version 2. Amounts below are integer centavos:

| Account ID | Old balance | Old reservation | New account balance |
| ---------- | ----------: | --------------: | ------------------: |
| 1          |   1,500,000 |       1,500,000 |                   0 |
| 2          |   6,800,000 |       4,000,000 |           2,800,000 |
| 3          |     500,000 |         500,000 |                   0 |
| 4          |   1,100,000 |       1,000,000 |             100,000 |
| Total      |   9,900,000 |       7,000,000 |           2,900,000 |

Goal openings: ID 1 **1,000,000**, ID 2 **3,000,000**, ID 3 **1,500,000**, ID 4 **1,500,000**. Thus **PHP 99,000 = PHP 29,000 accounts + PHP 70,000 goals**. Spendable account funds remain PHP 29,000. Six source allocations remain intact; six system opening headers and twelve transfer postings document conversion. Goal 2 was recognized at cutover with `migration` provenance, not a fabricated original completion date. No retrospective celebration or notification was emitted.

The private before/after inventory is in `storage/app/private/f5-conversion-20261212.jsonl`; the checkpoint also retains source snapshots and pre/post financial fingerprints. Private backup/inventory files are ignored by Git. No user demo transaction was added to the application database. Original F2 rows/monthly activity are preserved; the restore rehearsal compares original account, allocation, transaction, entry and budget fields directly.

**Later activity observed during final read-only verification:** ordinary income transaction **11**, **PHP 10,000**, was recorded at **2026-12-12 10:13:48 UTC**, after the cutover at **09:59:54 UTC**. Opening balances and original transaction IDs 1–4 remain unchanged. This later income explains current funds of **PHP 109,000 = PHP 39,000 accounts + PHP 70,000 goals**; it is not a conversion discrepancy. The later event was preserved and was not created by the conversion/rehearsal commands. The local workspace now has post-cutover activity, so the pre-write rollback gate must refuse; do not restore the earlier backup over this event.

### Cutover and recovery procedure

1. Back up the target and rehearse its restore in an isolated database. Record account balances/reservations, per-goal allocations, original history, monthly reports and checksums before financial conversion. On another deployment, capture the backup **before applying the additive schema** to satisfy the original sequencing gate as well.
2. Apply the additive schema, then run `php artisan savings:transition --inspect --no-interaction`. Stop for negative, orphaned, cross-workspace or unsupported allocations. Inspect any failure; never clamp or discard records.
3. Run `php artisan savings:transition --no-interaction` (optionally `--workspace=ID`). Each workspace is a transaction under the common row lock. Each current allocation maps uniquely to one system opening by `allocation_id`; version/checkpoint and postings commit together. Verify old balance minus reservation per account, allocation sum per goal, unchanged original history/monthly reports, and unchanged workspace/global total funds. A failed workspace retains version 1 wholly; already-converted workspaces are no-ops on retry.
4. Version 2 disables legacy allocation replacement/release requests, including stale forms. Version 1 rejects F5 writes. Newly created workspaces start directly on version 2 with no legacy savings.
5. **Before any later financial change**, `php artisan savings:transition --workspace=ID --rollback --no-interaction` checks the exact post-conversion fingerprint, removes only identified opening postings, restores goal snapshots and version 1, and requires the original fingerprint to match. This was rehearsed only on isolated data; the actual local conversion was retained. Schema `down()` refuses to drop financial data.
6. **After any later financial change**, rollback refuses. Stop writes, retain a fresh backup and inventory, reconcile every later event, and use a reviewed forward fix. Retry conversion is a verified no-op that retains post-cutover events. Never restore the old backup over later activity or run a schema-drop rollback. A generic restore-and-replay repair is not implemented or authorized; it needs a separately approved, rehearsed plan for the actual later events.

### Verification and pending acceptance

- [SavingsMovementTest](../../tests/Feature/SavingsMovementTest.php): arithmetic, partial/full purchases/returns, budgets, exact/invalid amounts, effective time bounds and Manila year boundary, canonical retries, immutable edits, dependent reversals/refunds, member isolation, renamed references, history filters/page 2 and success-only Inertia flash.
- [SavingsTransitionTest](../../tests/Feature/SavingsTransitionTest.php): multiple accounts/goals/workspaces, zero/no savings, negative unreserved accounts, exact/over targets, unsupported/negative allocations, injected interruptions, retries, pre-write rollback, post-write refusal, actual backup restore and populated F4 schema upgrade.
- [SavingsMovementConcurrencyTest](../../tests/Feature/SavingsMovementConcurrencyTest.php): **12 real MySQL races** covering funding/funding, expense, transfer+fee, opening/income edits, withdrawals/purchases, reversals/purchases, duplicate keys, achievement threshold and legacy/new/repeated cutover. Temporary test databases are removed afterward; normal application data are not used by race workers.
- TypeScript, targeted application lint/format, PHPStan level 7, Pint, frontend rendered/controlled-event tests and production build have been run. Final counts and exact outcomes are recorded in [Changes](../changes.md).
- **Browser pending:** discovery returned `[]`. No live Ipon/Bawi/purchase/reversal dialog, touch/keyboard focus, mobile/tablet/desktop overflow, light/dark appearance or actual reduced-motion/celebration playback was verified. Controlled React tests and markup are not browser QA.
- The original pre-schema backup sequencing criterion remains partially unmet as described above. F5 remains **IN_PROGRESS**, with no overall completion claim in `implemented.md`. F1/F4's historical pending checks and F3's PLANNED status remain unchanged.

## Goal and approval boundary

Track savings as independent goal balances: moving money into a goal reduces the source account balance, returning money increases the destination account balance, and spending goal funds records one expense. Preserve goal achievements and a complete audit trail without double counting money.

The requirements below were approved for planning on **2026-12-11**; that documentation-only task did not authorize a migration and all criteria were pending then. The **2026-12-12** implementation authorization and current verification are recorded above. Existing F1–F4 historical evidence remains unchanged. All movements are manual tracking within iPONatin; they do not instruct a bank, import bank activity, or move real money.

## Dependencies and delivery order

- [F1 — Google Login & Partner Workspace](F1-google-login-and-partner-workspace.md): authenticated Google sessions, equal member permissions, workspace membership, and record isolation. Its pending live acceptance remains pending.
- [F2 — Accounts & Transactions](F2-accounts-and-transactions.md): integer-centavo money handling, signed ledger entries, atomic financial actions, categories, transaction history, and filters.
- [F4 — Budgets & Savings](F4-budgets-and-savings.md): existing goals, targets, reservations, animated jars, budgets, and Dashboard. F5 must transition the reservation model safely; it does not retroactively change F4's delivered behavior or acceptance evidence.
- [F3 — Notifications](F3-notifications.md) is planned **after F5** so committed savings movements and goal-achievement context can be included. F5 does not depend on notification delivery.

Planned feature delivery order: **F1 → F2 → F4 → F5 → F3**. Within F5, settle F5-06's accounting contract and F5-07's migration/rollback design first; deliver F5-01/F5-02/F5-03 together so no movement exists without history, then complete F5-04/F5-05 and all integration acceptance before release. No partially converted workspace may use both accounting models.

| ID    | Subfeature                     | Status      | Prerequisites within F5                                     |
| ----- | ------------------------------ | ----------- | ----------------------------------------------------------- |
| F5-01 | Savings In (Ipon)              | IN_PROGRESS | F5-06; F5-07 cutover readiness; F5-03 recording             |
| F5-02 | Savings Out (Bawi)             | IN_PROGRESS | F5-06; F5-07 cutover readiness; F5-03 recording             |
| F5-03 | Savings History                | IN_PROGRESS | F5-06 event/ledger contract; F2 history integration         |
| F5-04 | Goal Completion                | IN_PROGRESS | F5-01/F5-03; durable achievement identity                   |
| F5-05 | Use Savings (Gamitin ang ipon) | IN_PROGRESS | F5-02/F5-03/F5-04/F5-06; F4 expense budgets                 |
| F5-06 | Financial Calculations         | IN_PROGRESS | F2/F4 source review and agreed accounting contract          |
| F5-07 | Existing Data Migration        | IN_PROGRESS | F5-06; reconciliation and rollback rehearsal before cutover |

## Current implementation inspected — 2026-12-11

These are source observations, not runtime or database verification:

- [AccountBalances](../../app/Actions/Finance/AccountBalances.php) calculates account balance as opening balance plus signed account entries, reservation as the sum of allocations, and available funds as balance minus reservation. An F4 allocation does **not** deduct the account card's tracked balance.
- [SaveSavingsAllocation](../../app/Actions/Finance/SaveSavingsAllocation.php) sets the exact amount for a goal/account pair, replaces that amount on subsequent saves, and deletes the allocation on zero. It locks the workspace and validates backing funds; it does not create transaction headers or ledger entries. The existing Ipon button label still opens this allocation workflow; that UI copy is not evidence of F5 delivery. An F4 save is a replacement, whereas an F5 Ipon/Bawi submission will record a new movement amount.
- [DashboardOverview](../../app/Actions/Finance/DashboardOverview.php) derives each goal's saved amount from current allocations, caps displayed progress at 100%, and sums account balances for the current tracked total. Adding its existing savings total to that account total would double count reservations.
- [MonthlyActivity](../../app/Actions/Finance/MonthlyActivity.php) aggregates F2 income/expense ledger entries by Manila reporting month and category; transfer principal is excluded. [FinanceOverview](../../app/Actions/Finance/FinanceOverview.php) provides shared, filtered history with 15 records per page.
- [SaveTransaction](../../app/Actions/Finance/SaveTransaction.php) and [SaveAccount](../../app/Actions/Finance/SaveAccount.php) share the workspace lock and reservation guard with allocation writes. Transaction edits replace ledger effects while preserving the creator.
- The [F2 schema](../../database/migrations/2026_12_08_000254_create_accounts_table.php) requires account references on transaction headers and entries, has 10-character kind columns, and stores an effective calendar date plus record timestamps. [Transaction](../../app/Models/Transaction.php) currently accepts only income, expense, and transfer. Goal-only expenses and distinct savings movement types need an additive, compatible schema/validation design; they cannot simply be passed to today's transaction action.
- The [F4 schema](../../database/migrations/2026_12_08_003945_create_budgets_table.php) stores goals and current per-account allocations, with unique allocation pairs and workspace-scoped foreign keys. [SavingsGoal](../../app/Models/SavingsGoal.php) has no durable achievement record. Allocation rows have timestamps but no responsible-member field or append-only movement history; overwritten/released allocations cannot reconstruct past savings movements.
- [BudgetSavingsTest](../../tests/Feature/BudgetSavingsTest.php) and [SavingsConcurrencyTest](../../tests/Feature/SavingsConcurrencyTest.php) cover the existing reservation model. Those tests are historical/current-model evidence, not proof of F5 behavior; they were inspected, not run for this documentation task.

## Shared business and technical rules

- Use PHP currency and integer centavos, reusing F2's accepted precision and input limits. Movement/purchase amounts must be strictly positive; reject zero, negative amounts, fractional centavos, scientific notation, and out-of-range values. Goals cannot have negative balances. A zero balance is a result, not a new zero-value transaction.
- Require current F1 membership on every read/write, including history, direct URLs, and retries. Resolve source account, destination account, goal, and expense category within the same authorized workspace. Neither member has privileged financial access. Preserve responsible-member attribution even if a member later leaves; do not substitute the viewing member.
- Commit the movement header, both balance effects where applicable, audit metadata, idempotency identity, and any first achievement together. Reuse F2's signed-ledger conventions and workspace lock; re-read funds under the lock. All competing F2/F5 financial writes must follow the same serialization boundary. Any failure rolls back the entire operation.
- Use durable, server-enforced idempotency for duplicate clicks, retries, reconnects, and concurrent requests with the same operation key. An identical authorized retry returns the original result without new entries; the same key with a different payload is rejected. Distinct operations from either partner remain distinct and must still pass the locked funds check. Disabling a button alone is insufficient.
- Record effective date **and time**, source, destination, goal, amount, workspace, responsible member, operation identity, and a separate server-recorded timestamp. Normalize timestamps consistently and display/report effective activity in **Asia/Manila**. Preserve F2 calendar-date reporting; legacy date-only activity must not acquire invented event times. Final timestamp storage and allowed backdating/future-dating rules must be resolved before implementation.
- All saved activity contributes to current balances, as in F2; history filters and the selected reporting month must not change card or goal balances. Use the effective Manila date for monthly expense/budget attribution.
- Reuse shared financial queries for Dashboard summaries, account cards, jar balances, history, and budget totals. Avoid independently maintained UI totals, mutable balances without ledger reconciliation, fabricated accounts for goals, or counting the same savings balance in two places.
- Keep controllers thin, financial operations in focused actions, validation in Form Requests, and relationships/constraints workspace-scoped. Reuse the existing ledger logic while designing explicit goal-side postings and references. Exact new tables/columns, kind encoding, indexes, and compatibility steps remain implementation-design decisions; existing migrations are not to be edited or rerun.
- Reuse shadcn/ui, semantic theme tokens, 10px corners, compact responsive layouts, labelled errors, and existing money formatters. Keep pages focused on composition; keep calculations outside React pages. No horizontal page overflow, inaccessible off-screen controls, or color-only error/completion signals.
- Jar changes and celebration reflect confirmed committed results, not optimistic clicks or failed/replayed submissions. Respect reduced motion. Notifications, when F3 is delivered, start after commit and reuse stable event identities; delivery failure must not alter financial results.

## F5-01 — Savings In (Ipon)

**Dependencies:** F1/F2/F4, F5-06, the F5-07 cutover, and F5-03's movement record/history integration.

**Workflow:** Either member opens Ipon for a goal, selects a workspace account, enters an amount and effective date/time, and submits. Under the shared lock, verify available account funds, debit the account, credit the goal, and record one **Savings In** movement. Return authoritative balances and animate the increased jar after success.

**Business rules and edge cases:** The account card balance decreases by the movement amount; the goal increases by exactly that amount. This is an internal movement with no income, expense, or budget effect. Reject an amount greater than the current available funds, including a stale form after the partner spends funds. Reject funding from zero/negative availability. Exact available funding is allowed. Preserve F4's ability to exceed a goal target while funds remain available; cap visual progress only. Any compatibility-period reservations must be accounted for once, never bypassed or subtracted twice.

**Acceptance criteria:**

- [x] From an account holding PHP 1,000 and a goal holding PHP 0, Ipon PHP 300 yields account PHP 700, goal PHP 300, and unchanged total funds of PHP 1,000.
- [x] History contains one Savings In with the exact amount, source account, destination goal, effective date/time, and responsible member; income, expenses, and budgets are unchanged.
- [x] Exact-available succeeds; one centavo over, invalid precision, foreign records, and stale insufficient-funds submissions fail without changing balances, history, or achievements.
- [ ] Concurrent funding/spending cannot overspend the source; duplicate submission creates one movement only. The jar increases after committed success and remains accurate with reduced motion.

## F5-02 — Savings Out (Bawi)

**Dependencies:** F5-01/F5-03/F5-06 and authorized F2 destination accounts.

**Workflow:** Either member opens Bawi for a goal, selects a destination workspace account, enters the amount and effective date/time, and submits. Under the shared lock, debit the goal, credit the selected account, and record one **Savings Out** movement. Refresh the jar and destination card from the committed result.

**Business rules and edge cases:** The destination can differ from the original funding account, including a Cash account. This does not generate income or an expense. Reject amounts greater than the current goal balance; withdrawing exactly the goal balance leaves zero and preserves the goal/history. Returning funds to an account with an F2-permitted negative balance credits that account normally. A Bawi does not erase a previously earned achievement. A bank-account-to-Cash-account withdrawal remains an ordinary F2 transfer, not Bawi.

**Acceptance criteria:**

- [x] A goal holding PHP 300 and destination account holding PHP 700 become PHP 200 and PHP 800 after Bawi PHP 100; total funds remain PHP 1,000.
- [x] One Savings Out identifies the source goal, selected destination account, amount, effective date/time, and member, without changing income, expense, or budget totals.
- [x] Full withdrawal leaves an empty retained goal; one centavo over, an empty goal, and unauthorized destinations fail atomically.
- [x] Concurrent withdrawals/purchases cannot overdraw the goal, and an identical retry cannot credit the account twice. Previously achieved completion remains visible after withdrawal.

## F5-03 — Savings History

**Dependencies:** F2 history and workspace authorization, plus F5-01/F5-02/F5-05's common movement identity and metadata.

**Workflow:** Save each movement with its financial write, display it in the existing transaction history, and provide a goal-specific history view. Members can filter **Savings In**, **Savings Out**, or **Savings Purchase**, combine applicable existing date/account/category filters, and navigate every page while retaining the selected filters.

**Business rules and edge cases:** Savings In runs account → goal; Savings Out runs goal → account; Savings Purchase runs goal → purchase/expense destination, with an expense category and supplied description/payee where available. Do not fabricate a destination account for a purchase. Preserve amount, source, destination, goal, date, time, and responsible-member identity. Show one logical movement even when its ledger has two postings. Goal history and workspace history must resolve to the same event. Renaming a goal/account must not break references or destroy the original audit context; retain identity and a meaningful historical label. Legacy unavailable timestamps/member attribution and migration-generated records must be labelled honestly.

**Acceptance criteria:**

- [x] Every committed Ipon, Bawi, and goal purchase appears once in shared history and once in the relevant goal's history, with all required metadata and correct source/destination labels.
- [x] Each new type filter returns only that type; combined date/account/category filters behave consistently, including goal-only purchases with no account side.
- [x] Page 2 and later pages retain filters and all records; equal timestamps use a deterministic tie-breaker. The UI distinguishes date-only legacy entries from timed F5 events.
- [x] Both members see the same scoped history and correct responsible member; outsiders cannot retrieve workspace or goal history through direct requests or changed identifiers.
- [x] Failed/rolled-back writes and duplicate retries produce no extra row; renames, spent goals, and completed goals retain readable historical references.

## F5-04 — Goal Completion

**Dependencies:** F5-01/F5-03, consistent F5-06 goal balances/progress, and durable achievement state.

**Workflow:** When a committed funding operation first brings the current goal balance to or above its target, preserve the achievement and show **Goal reached**. Play a lightweight celebration once for that newly recognized achievement. Subsequent reads, refreshes, retries, and later balance changes reuse the achievement rather than creating it again.

**Business rules and edge cases:** Current jar fill and current balance remain truthful after a Bawi or purchase, while the historical achievement survives. Keep current funded progress separate from achieved/completed state. Store a stable achievement identity and its time/provenance; do not infer permanent completion from a client-side percentage. Reduced-motion users receive static completion feedback. The one-time animation must not replay on polling, remount, reload, or a replayed financial request. A previously completed goal is retained even when empty. Rules for target edits, explicit reopening, and how the two members acknowledge an animation are decisions to settle before implementation; they must not erase an existing achievement or manufacture repeat celebrations.

**Acceptance criteria:**

- [x] Below target has no new achievement; exact-target and over-target committed funding show Goal reached and preserve one durable achievement.
- [ ] The first achievement causes one lightweight celebration; retries, concurrent threshold crossings, refresh/remount, and later funding do not create another achievement or replay the celebration.
- [ ] With reduced motion enabled, no celebration movement plays and a clear textual completion state remains available.
- [x] A later withdrawal or purchase lowers the current balance/jar accurately while retaining the completed goal, achievement, and full history.
- [x] Migration recognition and target-edit handling follow their explicitly agreed rules and never invent a historical completion date.

## F5-05 — Use Savings (Gamitin ang ipon)

**Dependencies:** F5-03/F5-04/F5-06, F2 expense categories/history, and F4 monthly budget calculations.

**Workflow:** A member chooses Gamitin ang ipon for a funded goal, enters a purchase amount, workspace expense category, effective date/time, and purchase details, and submits. Atomically debit the goal and record one **Savings Purchase** expense. Refresh the goal, history, Dashboard expense total, and applicable category budget together.

**Business rules and edge cases:** The purchase spends directly from the goal; it does not first credit an account or debit an account again. Reject any purchase greater than the current goal balance. A purchase reduces total funds by exactly its amount and contributes to expenses exactly once. A partial purchase leaves the unspent balance in the same goal; members may use it for later purchases or return it through Bawi. An exact-balance purchase leaves zero without deleting or automatically resetting the goal. Preserve completion achievements and every purchase, including multiple partial purchases. Never convert all-time contributions or the target into spendable funds. Purchase eligibility for goals that have not yet reached their target is an unresolved product detail; do not silently restrict or expand eligibility during implementation.

**Acceptance criteria:**

- [x] Spending PHP 50 from a PHP 200 goal leaves PHP 150, leaves account balances unchanged, reduces total funds by PHP 50, and records exactly PHP 50 of expense in the selected category/month.
- [x] Several partial purchases total exactly their committed amounts; leftover funds remain available for another purchase or Bawi, with no automatic sweep, duplicate account debit, or goal deletion.
- [x] An exact-balance purchase leaves an empty retained goal; over-balance, invalid category/workspace, stale, and concurrent overspending attempts fail without partial financial effects.
- [x] Savings Purchase is filterable in shared and goal history. Replaying the submission produces no second purchase, expense, budget charge, or achievement.
- [x] A completed goal keeps its achievement and purchase history after partial/full use; jar fill reflects current funds, not lifetime savings.

## F5-06 — Financial Calculations

**Dependencies:** The F2 signed ledger/reporting boundary and F4 Dashboard/budget queries; integration with every F5 movement and the F5-07 conversion.

**Workflow:** Define and test one accounting contract, apply each financial operation under the shared lock, then return a consistent committed snapshot to Dashboard summaries, virtual cards, jars, and history. Extend the existing shared query/actions rather than calculating financial truth independently in each screen.

**Business rules:**

- **Total funds = sum of current account balances + sum of current independent savings goal balances.** Completed/archived goals with leftover funds still count; an achievement or target is not an extra balance.
- Account balance includes its opening balance, F2 income/expenses/transfers/fees, minus Savings In and plus Savings Out. Goal balance equals its converted opening savings plus Savings In minus Savings Out minus Savings Purchase, with any future corrections explicitly reconciled.
- After a workspace is fully converted, the legacy F4 reservation must not remain an additional subtraction. Ordinary account spendable funds equal its account balance when no other approved hold exists. Retain F2's allowed negative ordinary account balances; they do not permit an unsupported Ipon or a negative goal.
- Savings In and Savings Out are internal movements: they change the location of funds without changing total funds, income, expenses, or budget spending. Bank-to-cash withdrawals continue to use F2 transfers; any existing transfer fee counts once as an expense.
- Savings Purchase decreases goal balance and total funds, counts once toward monthly expenses, and counts once toward its applicable expense-category budget. Never report its goal debit and expense representation as two expenses.
- Current balances include all saved activity independently of filters/month selection. Reporting-month income/expenses and budgets use the shared effective Manila date and existing fee treatment. Current savings balance, lifetime contributions, lifetime purchases, and achievement state are distinct concepts.

Example, using the same account for Ipon/Bawi:

| Step                | Account balance (PHP) | Goal balance (PHP) | Total funds (PHP) | Added income | Added expense |
| ------------------- | --------------------: | -----------------: | ----------------: | -----------: | ------------: |
| Starting funds      |                 1,000 |                  0 |             1,000 |            0 |             0 |
| Ipon 300            |                   700 |                300 |             1,000 |            0 |             0 |
| Bawi 100            |                   800 |                200 |             1,000 |            0 |             0 |
| Savings Purchase 50 |                   800 |                150 |               950 |            0 |            50 |

**Edge cases:** Multiple accounts/goals and partners, zero/over-target goals, negative ordinary accounts, centavo amounts, transfer fees, month/year and UTC-to-Manila boundaries, ordinary F2 edits, and read/write races. An ordinary F2 edit must not silently rewrite independent goal history. Savings-event corrections/refunds require an explicit audit-preserving policy before implementation; never allow a correction to create unsupported goal funds or count a purchase twice.

**Acceptance criteria:**

- [x] The example above reconciles exactly in centavos across the Dashboard, both account-card views, jars, history, income/expense totals, and category budgets.
- [x] Savings In/Out conserve total funds; Savings Purchase reduces it by the purchase only; F2 account transfers conserve it except for one fee.
- [x] Multiple goals/accounts do not duplicate savings in total funds. Targets, completed achievements, and lifetime contribution totals never count as current money.
- [x] Date/month/account/type filters leave live balances unchanged. Manila month/year boundary purchases enter the correct monthly expense and budget exactly once.
- [x] Failure injection, duplicate retries, and concurrent F2/F5 writes preserve ledger/balance invariants. Both partners receive consistent authoritative totals after commit.

## F5-07 — Existing Data Migration

**Dependencies:** The F4 reservation inventory and schema review above, F5-06's accounting contract, additive F2 ledger compatibility, and approved reconciliation/rollback design. The following is the original conversion plan; actual local inspection, execution and remaining sequencing limitations are recorded in the 2026-12-12 delivery checkpoint.

### Conversion rule and workflow

For each workspace, let `A` be its old account balances, `R` its current account reservations, and `G` its current per-goal allocation sums. Validate that the account and goal views of allocations have identical totals and every allocation references that workspace's existing account/goal.

1. Before implementation/cutover, inventory the actual target environment read-only: account openings and ledger totals, allocations by account and goal, currencies, IDs, constraints, budgets, transaction counts and month/category totals. Confirm a tested backup/restore procedure and record pre-conversion checksums and a stable cutover boundary. Do not infer that documentation-time source review proves production data is valid.
2. Design additive schema changes and an explicit per-workspace conversion version/checkpoint. Preserve original rows and audit provenance; do not edit deployed F2/F4 migrations or delete financial history. Rehearse bounded, restartable conversion on isolated copies before any target-environment execution.
3. Pause conflicting writes for the workspace or enforce a conversion gate using the same workspace lock as every financial action. Re-read the baseline under that boundary. Disable legacy allocation replacement/release submissions after cutover, including stale browser forms, so old and new writers cannot both spend the same funds.
4. Convert each **current** goal/account allocation exactly once into a traceable account debit and independent goal opening credit. Link conversion identity to the original allocation/snapshot and workspace version. Preserve account and goal IDs, targets, original F2 records, and opening-balance history. Mark conversion as a system migration, not a newly performed user Ipon.
5. Set each new account balance to `old account balance − its current reservations`, and each new goal opening balance to its current allocation sum. Switch all workspace readers/writers to the new model together. Retire the reservation subtraction at that switch, retaining its snapshot for reconciliation/rollback.
6. Reconcile every account, goal, workspace, and global total before enabling writes; record the conversion result and explicit verification. A failed workspace conversion must leave that workspace wholly on its old model. An authorized retry resumes safely without repeating a debit/credit.

Example: old account PHP 1,000 with PHP 300 reserved has PHP 700 available and a PHP 300 goal allocation. Convert to account PHP 700 plus independent goal PHP 300: **total funds remain PHP 1,000**, and account spendable funds remain PHP 700. Old total funds are the sum of old account balances alone; do not add F4 reservations to the baseline.

### Preservation, provenance, and edge cases

- Verify, per account, `new account = old account − old reservation`; per goal, `new goal = sum of its old allocations`; per workspace and globally, **old account totals = new account totals + new goal totals**. Equality is exact integer-centavo equality, not rounding tolerance. Preserve monthly income, expense, budget/category totals, and all original F2 transaction/entry identities and values.
- Cover no savings, multiple accounts per goal, multiple goals per account, fully/over-funded goals, zero allocations, and unreserved negative accounts. Halt and investigate orphaned/cross-workspace references, negative allocations, unsupported reservations, or unreconciled balances; never silently clamp, drop, or guess amounts.
- Prevent duplicate conversion records and application transactions through durable source/checkpoint uniqueness. A restarted or already-completed conversion must make no further financial change. Legacy allocations must not continue subtracting from the new balances.
- Existing mutable allocations cannot supply a complete savings movement history or original responsible member. Preserve all available source rows/timestamps and explicitly label converted opening savings and unknown historical details. Record the migration execution time/system actor separately; never invent past Ipon/Bawi events, member attribution, purchase history, or completion dates.
- Preserve achievements that can be evidenced. A currently at/over-target legacy goal can be recognized at cutover with migration provenance, rather than an invented original completion date. A currently below-target goal must not be declared historically completed without evidence. Do not play retrospective celebrations or dispatch migration-generated F3 user alerts.

### Rollback design and verification before implementation

Keep an immutable mapping of converted allocation amounts and exact conversion ledger identities, original rows, and per-workspace versions. Rehearse both conversion and rollback with recorded expected balances before implementing or deploying the real migration. A schema `down()` that drops populated goal/ledger data is not an acceptable financial rollback.

Before any post-cutover financial write, a rollback can reverse only the identified conversion postings, restore the original reservation snapshot/model version, and verify original account balances, availability, goal allocations, transaction identities, budgets, and total funds byte-for-byte or field-for-field as appropriate. It must not change unrelated F2 activity.

After F5 writes begin, F5 purchases/independent balances cannot be blindly collapsed into the old reservation-only model. Stop writes and reconcile all post-cutover events; choose a tested forward fix or a separately approved rollback/restore-and-replay procedure that preserves those events and their attribution. Never run a destructive rollback or restore an old backup while discarding later financial history. Define these operational boundaries, recovery checks, and execution authorization before implementation.

**Acceptance criteria:**

- [ ] A documented target-environment inventory, backup/restore rehearsal, cutover gate, deterministic conversion mapping, and before/after reconciliation checklist exist before migration implementation or execution.
- [x] Isolated fixtures cover all listed allocation/account/goal cases and confirm exact per-account, per-goal, per-workspace, and global total-funds equality, with unchanged prior financial history and monthly reports.
- [x] Conversion retries/restarts, injected failures, and competing legacy/new submissions cannot double-deduct, duplicate transactions, partially convert a workspace, or lose savings.
- [x] Migrated savings have honest system/source provenance; unavailable historical movements/member times are not fabricated. Existing completion evidence is retained without retrospective alerts/animation.
- [x] Pre-write rollback restores the original model exactly in rehearsal; the post-write recovery procedure preserves every later F5 movement and cannot drop financial data.
- [x] Target-environment verification is recorded before enabling F5 writes. No F5 completion or safe-migration claim is made from source review alone.

## Original planning decisions — historical

The approved feature requirements stand. These details were unresolved at the 2026-12-11 planning checkpoint. Their implemented resolution, including the user's 2026-12-12 purchase/target/reversal decisions, is recorded in the delivery checkpoint above:

- Exact goal-side ledger schema, kind encoding/column sizes, temporal storage, deterministic history ordering with legacy entries, and how existing F2 edits coexist with savings postings.
- Allowed effective-date/time ranges; audit-preserving savings corrections/refunds and handling of dependent later spending. No correction/refund UI is implemented or assumed here.
- Purchase eligibility before first completion; target-edit/reopening semantics; durable per-member acknowledgment of the one-time celebration. Partial purchases retain leftovers as described above; any automatic sweep/archive/reset would require a separate decision.
- Conversion batching/gating, migrated achievement recognition, the tested backup/restore environment, and recovery after post-cutover writes. F5-07 acceptance remains a release gate.
- F3's use of completion context without duplicate transaction alerts. Every Savings In, Savings Out, and Savings Purchase must be able to supply a committed event identity; notification delivery is a later feature.

## Documentation verification — 2026-12-11

This entry records planning and source inspection only. No F5 application code, schema migration, seeder, data conversion, or notification integration was created or run. No application test/build, live database reconciliation, concurrency test, or browser acceptance was executed for this documentation change. Documentation link/status/scope checks are recorded in [Changes](../changes.md). F5 remains **PLANNED** until implementation evidence warrants a later status change.
