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

Flutter is planned for later. These feature specifications cover the web application and shared backend; a mobile application is not part of F1–F4 delivery.

## Feature roadmap

| ID  | Name                             | Status      | Dependencies | Specification                                                         |
| --- | -------------------------------- | ----------- | ------------ | --------------------------------------------------------------------- |
| F1  | Google Login & Partner Workspace | IN_PROGRESS | None         | [F1 specification](features/F1-google-login-and-partner-workspace.md) |
| F2  | Accounts & Transactions          | IN_PROGRESS | F1           | [F2 specification](features/F2-accounts-and-transactions.md)          |
| F3  | Notifications                    | PLANNED     | F1, F2       | [F3 specification](features/F3-notifications.md)                      |
| F4  | Budgets & Savings                | PLANNED     | F1, F2       | [F4 specification](features/F4-budgets-and-savings.md)                |

Build order: **F1 → F2 → F3 → F4**. F3 and F4 both depend on F2. F4 follows F3 in the delivery order but does not require F3's notification functionality.

Track verified delivery in [Implemented](implemented.md) and dated work in [Changes](changes.md).

## Current F1 evidence — 2026-12-07

F1 now has Socialite-backed Google sign-in, responsive workspace onboarding, equal workspace memberships, and email-bound, expiring, single-use invitation links with transactional acceptance. The welcome mockup and static preview remain intact. Server tests cover mocked OAuth callbacks, membership isolation, rollback, and MySQL races for the final member slot. The full suite passed 67 tests with two existing disabled two-factor tests skipped; the frontend build and configured static checks passed.

F1 remains **IN_PROGRESS** because live Google consent/callback and the real two-account invitation flow are unverified. The four F1 migrations are applied to the verified local application database, without seeders or demo accounts. See the [F1 setup, callback URL, environment variable names, verification evidence, and remaining checks](features/F1-google-login-and-partner-workspace.md). No completion entry was added to [Implemented](implemented.md). Existing dependency-audit findings are recorded in that specification and remain outside this F1 change. At that F1 checkpoint, F2–F4 were still PLANNED; the current F2 state is recorded below.

## Current F2 evidence — 2026-12-08

F2 now includes manually tracked accounts for all seven providers, reusable account cards, shared income/expense categories, income, expenses, atomic transfers with optional source fees, edits, and filtered/paginated transaction history. It reuses F1's workspace policy and Google-session middleware, with scoped bindings and database constraints. Balances use integer centavos; transfer principal and opening balances are excluded from income/expense totals. The accepted rules are PHP currency, Asia/Manila dates, allowed negative tracked balances, and source-account fees.

The 48 F2 server tests pass with 899 assertions; the full suite passes 115 tests with two existing disabled two-factor tests skipped, including F1's isolated local MySQL concurrency tests. PHPStan, Pint, frontend type/lint/format checks, and the build pass. F2 remains **IN_PROGRESS** because no connected browser is available to verify the new cards, dialogs, filters, pagination, and mobile rows in both themes. See the [F2 verification and pending browser checklist](features/F2-accounts-and-transactions.md). `implemented.md` remains unchanged. F3 and F4 remain **PLANNED**.

## Initial repository evidence

Reviewed on 2026-11-30. At that time, all four features were PLANNED and their acceptance criteria were unchecked. The historical findings below are superseded for F1 and F2 by the current records above.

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
