# Ipon Natin

Ipon Natin is a shared finance tracker for couples. Each partner signs in with their own Google account, and both have equal access to one shared workspace through workspace membership. Partners manually track accounts, income, expenses, transfers, budgets, and savings together.

## Agreed stack

| Area                      | Technology                                             |
| ------------------------- | ------------------------------------------------------ |
| Backend                   | Laravel on PHP                                         |
| Web application           | React, Inertia, TypeScript, shadcn/ui                  |
| Database                  | MySQL                                                  |
| Google login              | Laravel Socialite                                      |
| Push notifications        | Firebase Cloud Messaging (FCM)                         |
| Future mobile application | Flutter, reusing the Laravel backend and existing data |

Flutter is planned for later. These feature specifications cover the web application and shared backend; a mobile application is not part of F1–F5 delivery.

## Feature roadmap

| ID  | Name                                  | Status      | Dependencies | Specification                                                              |
| --- | ------------------------------------- | ----------- | ------------ | -------------------------------------------------------------------------- |
| F1  | Google Login & Partner Workspace      | IN_PROGRESS | None         | [F1 specification](features/F1-google-login-and-partner-workspace.md)      |
| F2  | Accounts & Transactions               | IMPLEMENTED | F1           | [F2 specification](features/F2-accounts-and-transactions.md)               |
| F3  | Notifications                         | PLANNED     | F1, F2, F5   | [F3 specification](features/F3-notifications.md)                           |
| F4  | Budgets & Savings                     | IN_PROGRESS | F1, F2       | [F4 specification](features/F4-budgets-and-savings.md)                     |
| F5  | Savings Transactions & Goal Lifecycle | IN_PROGRESS | F1, F2, F4   | [F5 specification](features/F5-savings-transactions-and-goal-lifecycle.md) |

Planned delivery order, updated on 2026-12-11: **F1 → F2 → F4 → F5 → F3**. F4 builds on F1/F2; F5 transitions F4 reservations to independent goal balances using F2's ledger; F3 follows F5 so savings movements and goal-achievement context can be included. F4/F5 do not require notification delivery. Existing feature statuses and pending acceptance checks remain unchanged.

F4 was brought forward at the user's request. F5 implementation and local conversion were authorized and delivered on 2026-12-12, with browser acceptance and the original pre-schema backup sequencing item still open. F3 notifications remain PLANNED.

Track verified delivery in [Implemented](implemented.md) and dated work in [Changes](changes.md).

## Current F1 evidence — 2026-12-07

F1 now has Socialite-backed Google sign-in, responsive workspace onboarding, equal workspace memberships, and email-bound, expiring, single-use invitation links with transactional acceptance. The welcome mockup and static preview remain intact. Server tests cover mocked OAuth callbacks, membership isolation, rollback, and MySQL races for the final member slot. The full suite passed 67 tests with two existing disabled two-factor tests skipped; the frontend build and configured static checks passed.

F1 remains **IN_PROGRESS** because live Google consent/callback and the real two-account invitation flow are unverified. The four F1 migrations are applied to the verified local application database, without seeders or demo accounts. See the [F1 setup, callback URL, environment variable names, verification evidence, and remaining checks](features/F1-google-login-and-partner-workspace.md). No completion entry was added to [Implemented](implemented.md). Existing dependency-audit findings are recorded in that specification and remain outside this F1 change. At that F1 checkpoint, F2–F4 were still PLANNED; the current F2 state is recorded below.

## Current F2 evidence — 2026-12-08

F2 now includes manually tracked accounts for all seven providers, reusable account cards, shared income/expense categories, income, expenses, atomic transfers with optional source fees, edits, and filtered/paginated transaction history. It reuses F1's workspace policy and Google-session middleware, with scoped bindings and database constraints. Balances use integer centavos; transfer principal and opening balances are excluded from income/expense totals. The accepted rules are PHP currency, Asia/Manila dates, allowed negative tracked balances, and source-account fees.

The 48 F2 server tests passed again during F4 review. The user reported completion of the remaining F2 browser QA on 2026-12-08; this is **user-reported**, not an agent-observed browser run. All F2 acceptance criteria are now recorded as satisfied, and F2 is **IMPLEMENTED** with a completion record in [Implemented](implemented.md). See the [F2 evidence and QA provenance](features/F2-accounts-and-transactions.md). F4's new Dashboard and availability UI require their own browser acceptance.

## Current F4 evidence — 2026-12-08

F4 includes monthly expense-category budgets, savings goals and exact per-account allocations/releases, available-to-spend, and the populated shared Dashboard. It reuses F2's integer-centavo balances and Manila monthly ledger aggregation. Principal transfers remain excluded and fees count once. Allocation changes, financial writes/edits, and opening-balance edits share a workspace lock; changes that would leave reserved savings unsupported are rejected atomically. F1's workspace policy protects the new reads and writes, and the Dashboard finance link remains intact.

The focused F2/F4/Dashboard suite passes **82 tests with 1,468 assertions**. The full suite with both MySQL concurrency flags enabled passes **152 tests with 1,853 assertions**, with two existing disabled two-factor tests skipped. All five F4 savings races and both F1 invitation races execute successfully. Static checks, 14 navigation tests, and the frontend build pass. F4 remains **IN_PROGRESS** because no connected browser is available for mobile/desktop, light/dark, dialog, and overflow acceptance. See the [F4 verification record](features/F4-budgets-and-savings.md). No F4 completion record has been added to `implemented.md`; F3 remains PLANNED.

## Current F5 evidence — 2026-12-12

F5 now records Ipon, Bawi and direct savings purchases in the existing ledger; preserves achievements and source/member/time snapshots; supplies scoped shared/goal-filtered history and linked reversals; and updates current balances and monthly expense budgets without double counting. Server-enforced UUID retries and the common workspace lock protect duplicate and competing writes. The compact existing dialog offers all three actions and links to goal history.

The local conversion is verified at **PHP 99,000 = PHP 29,000 account balances + PHP 70,000 goal balances**. All six old reservations remain preserved; six system opening records explain the transition. Backup restore, populated F4 schema upgrade, retry, failure, pre-write rollback and post-write rollback refusal were tested in isolated databases. The backup includes the additive schema and predates financial conversion; a pre-schema backup was not captured. Browser discovery returned no available browser. F5 remains **IN_PROGRESS**, with the remaining criteria and exact verification in the [F5 delivery checkpoint](features/F5-savings-transactions-and-goal-lifecycle.md) and [Changes](changes.md). F1/F4 historical acceptance and F3's PLANNED status remain unchanged.

## F5 planning checkpoint — 2026-12-11 (historical)

[F5 — Savings Transactions & Goal Lifecycle](features/F5-savings-transactions-and-goal-lifecycle.md) documents the approved Ipon/Savings In, Bawi/Savings Out, shared and goal-specific history, durable Goal reached achievements, direct savings purchases, and authoritative financial calculations. Total funds will equal account balances plus independent current goal balances; internal savings movements will not inflate income/expenses, while savings purchases will count once toward expenses and budgets.

F5-07 plans the transition from existing F4 reservations, including account/goal reconciliation, idempotent conversion, write gating, historical provenance, and pre-/post-write rollback verification. F4's current reservation behavior remains in effect until that transition is implemented and verified. F5 is **PLANNED**: no F5 code or migration has been implemented or run for this documentation change. See the specification for every subfeature's workflows, edge cases, unchecked acceptance criteria, and unresolved implementation decisions. No F5 completion record belongs in [Implemented](implemented.md).

## Initial repository evidence

Reviewed on 2026-11-30. At that time, all four features were PLANNED and their acceptance criteria were unchecked. The historical findings below are superseded for F1, F2, and F4 by the current records above.

- [Web routes](../routes/web.php), [settings routes](../routes/settings.php), and the [User model](../app/Models/User.php) contain starter authentication, settings, and dashboard foundations, with no partner workspace or financial domain implementation.
- The [login page](../resources/js/pages/auth/login.tsx) and [authentication tests](../tests/Feature/Auth/AuthenticationTest.php) use email and password. They do not establish Google login or workspace membership.
- [Database migrations](../database/migrations/) contain users, password resets, sessions, cache, and queue infrastructure. No workspace, financial account, transaction, transaction inbox, budget, or savings schema was found.
- The [dashboard page](../resources/js/pages/dashboard.tsx) renders placeholders. The [dashboard tests](../tests/Feature/DashboardTest.php) cover guest redirection and authenticated access, not shared financial reporting.
- [PHP dependencies](../composer.json), [JavaScript dependencies](../package.json), and [service configuration](../config/services.php) contain no Socialite or Firebase integration. The starter's notification trait and password reset notifications do not implement F3.
- [shadcn/ui configuration](../components.json) and [UI components](../resources/js/components/ui/) are present. MySQL is the agreed database; the [database configuration](../config/database.php) currently has an SQLite fallback and a MySQL connection definition. A live MySQL deployment was not verified.

Code, configuration, and test sources were inspected; application tests, builds, browser flows, and external integrations were not run for this documentation change. Starter components and installed packages alone do not satisfy a feature.

## Status and maintenance rules

- **PLANNED**: no feature-specific implementation evidence has been identified. A specification or starter foundation alone does not advance status.
- **IN_PROGRESS**: feature-specific implementation exists, but acceptance criteria or verification remain incomplete. Record the evidence and pending work.
- **IMPLEMENTED**: all acceptance criteria are satisfied and verified. Record the completion date, implementation summary, and verification evidence in [Implemented](implemented.md).

Update the feature spec, roadmap status in this file, and [Changes](changes.md) in the same change as feature work. Update [Implemented](implemented.md) once the acceptance criteria are verified. Keep each feature's status consistent across the roadmap and its specification. Check acceptance boxes only when supporting evidence exists.

For each future change, record the feature ID, what changed, which checks passed, and what remains pending. Distinguish checks that passed, failed, or were not run. Documentation setup is not feature completion.

Once integrations are implemented, document their actual configuration names and callback URLs in the relevant specification. Never include credentials, private invitation links, device tokens, OAuth tokens, or service account contents in documentation.
