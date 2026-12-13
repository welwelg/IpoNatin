# Changes

## 2026-12-13 — Compact Accounts & transactions and ten-record history

Read `AGENTS.md` and traced the finance page, shared account card, filter form, workspace authorization, history query, and independent ledger totals. Added **Back to Dashboard** as an Inertia Link using the existing generated `dashboard()` route. Editable account cards now use **two columns on mobile and three on desktop**, with smaller padding, chips, and type. Providers, nicknames, and formatted balances wrap; cards grow with their content and **Edit** has its own row. Existing financial details and provider/theme artwork remain available. The shared Dashboard wallet keeps its existing compact variant and interactions.

Changed the existing server-side transaction paginator from **15 to 10 records per page**, retaining deterministic date/effective-time/ID ordering, query-string filters, workspace-constrained records, and the existing Previous/Next controls. Applying filters explicitly submits **page 1** to the clean workspace finance route; Reset clears filters and pagination. Account balances and monthly summary income/expenses still come from the full applicable ledger queries, independently of the displayed history page and its filters. Savings-goal history uses the same ten-record pagination and retains its original source/member snapshots and full balance totals. Existing workspace policy and scoped filter validation are reused. No dependency or schema change was made.

Verification:

- `php artisan test --compact tests/Feature/FinanceTest.php tests/Feature/SavingsMovementTest.php` — **78 passed, 1,266 assertions**. The strengthened pagination case follows the actual next-page URL: 16 filtered incomes produce **10 + 6** records, stable IDs/order, preserved type/account/category/date/month filters in both directions, and unchanged **PHP 16 income, PHP 2 expenses, PHP 114 balance** on both pages. A changed expense filter starts at page 1. The savings-history case verifies **10 + 7** records and unchanged independent account/goal totals. Existing authorization, foreign-reference, validation, and financial tests pass. The changed pagination case was rerun after Pint: **1 passed, 138 assertions**. Tests use the existing SQLite `:memory:` configuration; normal application records were not changed.
- `node --test tests/Unit/*.test.mjs` — **109 passed**, including **five** new finance checks for the generated Dashboard link, filter submission/reset, both existing pager links with retained filters, and empty history. Existing card amounts/actions, zero/one/many accounts, wallet keyboard/gestures, Dashboard, and Ipon checks pass. The focused finance/card/wallet run also passed **23 tests**.
- `npm.cmd run types:check`, targeted application/new-test lint, changed-file formatting, `php vendor/bin/pint --dirty --format agent`, `git diff --check`, and `npm.cmd run build` — passed. Pint fixed test method-chain indentation; the build retains the existing optional `fontaine` warning.
- `php vendor/bin/phpstan analyse --no-progress --error-format=table` — passed with **0 errors**.
- `npm.cmd run check -- --continue-on-error` remains **baseline-failing** on unchanged `app-sidebar.tsx` formatting and **36 pre-existing** older-test promise warnings, with **0 lint errors**. The new finance tests add no warning.

**Pending browser acceptance:** discovery returned `[]`. Source constraints and rendered/controlled tests do not prove actual two-/three-column layout, long-name/large-balance wrapping, mobile/desktop overflow and clipping, Edit focus/click targets, light/dark appearance, or real browser filter/page navigation. Those live checks remain pending. Earlier Dashboard/Ipon changes and their verification limits are preserved.

## 2026-12-13 — Compact Dashboard layout

Read `AGENTS.md` and matched the Dashboard's layout to the supplied mockup using its existing components and server data. The workspace title and existing month/finance controls share the desktop header; controls stack on smaller screens. Immediately below, **Available to spend**, **Total money** (formerly Total funds), **Income**, and **Expenses** share one compact bordered strip, with four columns from the small breakpoint and two columns on phones. Amounts can wrap, the available amount retains its lime tint, and the strip uses the shared 10px radius and semantic theme tokens.

Savings goals remain on the left with the standalone interactive account stack on the right at the existing desktop breakpoint, stacking vertically on smaller screens. Monthly budgets now use compact divided rows: category and the existing accessible Pencil action, the reused slim `ProgressMeter`, spent/limit and remaining or over-budget amounts, and a right-aligned percentage. `budgetUsage`, `formatBudgetPercentage`, and `formatMoney` remain the source of the existing calculations. Over-budget percentages stay truthful while the bar fill caps at 100%; zero-budget spending retains its explanatory text. The native progress track now explicitly uses the muted theme background and disables browser-default appearance. Existing goals, wallet interactions, empty states, budget editing, savings dialogs, and transaction data are reused. No dependency, backend, or financial-data change was made for this layout update.

Verification:

- `node --test tests/Unit/dashboard-layout.test.mjs` — **21 passed**. Updated the existing budget presentation checks for slim progress bars, including known fills of 70%, 100%, and capped 100% for actual usage of 125%; zero-budget, money/status, and accessible edit-label checks pass.
- `node --test tests/Unit/*.test.mjs` — **104 passed**, including the existing account-stack gestures/keyboard handling, jars, savings dialogs, and controlled financial-refresh checks. These are rendered/controlled checks, not browser layout tests.
- `npm.cmd run types:check`, targeted lint for the six changed application files, changed-file formatting, `git diff --check`, and `npm.cmd run build` — passed. The build retains the existing optional `fontaine` warning. PHP tests were not rerun for this presentation-only change; no PHP files changed.
- `npm.cmd run check -- --continue-on-error` — **baseline-failing**: unchanged `app-sidebar.tsx` formatting and **36 pre-existing** promise warnings in older frontend tests, with **0 lint errors**. No unrelated baseline repair is included.

**Pending live verification:** browser discovery again returned `[]`. Responsive breakpoints, wrapping constraints, and shared light/dark tokens were reviewed in source and compiled by the build, but actual mobile/desktop appearance, overlap/overflow, native month/progress rendering, keyboard focus, and both themes could not be checked in a connected browser. Those visual acceptance checks remain pending; this entry does not claim them as passed. Earlier Ipon work and its pending acceptance remain preserved.

## 2026-12-13 — F5 Ipon deposit dialog

Refactored the existing `Ipon · {goal name}` dialog around the supplied mockup after reading `AGENTS.md`, the F5 specification, and the current form → movement route → Form Request → `SaveSavingsMovement` → ledger/overview flow. Ipon still submits an **additional deposit** to F5 Savings In through the existing Wayfinder route. Server authorization, integer-centavo postings, available-funds validation, workspace locking, UUID retries, achievements, and authoritative balance calculations remain in use.

The existing jar sits beside a Recharts radial progress ring using the shared shadcn `ChartContainer`, with the percentage inside and saved/target amounts below. **From account** uses shadcn RadioGroup rows for provider, nickname, and the amount available to deposit. The list fits three 48px rows, shrinks for fewer accounts, and retains all additional accounts in its own native vertical scroller. Radix supplies keyboard selection; focused rows request nearest scrolling. The user approved using shadcn after the missing RadioGroup dependency was identified; added `@radix-ui/react-radio-group` **1.5.4** and its lockfile dependencies. Installation reported **0 vulnerabilities**.

**Amount (PHP)** and **After saving** use integer-centavo parsing and the shared currency formatter. Empty/invalid amounts and insufficient funds show an explanation instead of misleading projected balances. A valid preview shows the selected account's remaining tracked balance and the goal's new savings balance. With no accounts, the form explains how to add one and blocks Ipon. English **More options** retains withdrawals, direct categorized purchases, Manila date/time, optional notes, and goal history.

**Cancel** and **Ipon** stay outside the scrollable body. The dialog retains the shared **10px** radius and semantic light/dark tokens. Requests disable the form, block duplicate submits and dismissal while pending, and retain the amount/key after validation or network failure. A successful Ipon keeps the dialog open, uses refreshed server goal/account/summary props, clears the amount, starts a new operation key, and announces success. Only a newly committed Savings In starts one coin drop; the body returns to the jar so it can be seen on short screens. Retries, prop refreshes, remounts, withdrawals, and purchases do not start that animation. Coin motion is opt-in under `prefers-reduced-motion: no-preference`; the existing jar fill transition is motion-safe and the ring updates without animation.

Verification:

- `php artisan test --compact tests/Feature/SavingsMovementTest.php tests/Feature/DashboardTest.php tests/Feature/BudgetSavingsTest.php tests/Feature/FinanceTest.php` — **112 passed, 1,726 assertions**, using the existing SQLite `:memory:` test configuration. Covers successful/failed movements, insufficient funds, exact available funding, duplicate keys, atomic rollback, scope, and refreshed financial props. No normal application data were changed; no migration or conversion was run. MySQL concurrency suites were not rerun for this frontend refactor.
- `node --test tests/Unit/*.test.mjs` — **104 passed**, including **23** new deposit checks. These exercise centavo arithmetic, empty/invalid amounts, exact/insufficient funds, zero/one/three/eight accounts, controlled source changes, nearest focus scrolling, duplicate submission prevention, retained failed-save/network-retry details, pending-dismissal protection, refreshed goal/summary props, successful reset/coin signals, English secondary actions, and reduced-motion CSS gating. Existing dashboard, wallet, banknote, and jar checks pass. The changed test files were rerun after final test-harness/format adjustments.
- `npm.cmd run types:check`, targeted application lint, formatting for changed application/test files, `git diff --check`, and `npm.cmd run build` — passed. The build retains the existing optional `fontaine` warning. Generated routes resolve the existing movement endpoint. No PHP files were changed.
- Full `npm.cmd run check -- --continue-on-error` remains **baseline-failing** on unchanged `resources/js/components/app-sidebar.tsx` formatting and **36 pre-existing** `typescript(no-floating-promises)` warnings in older frontend tests. Missing promise handling in the new test declarations was corrected; it adds no remaining warning. Unrelated baseline files were preserved.

**Pending browser acceptance:** browser discovery returned `[]`. Rendered markup and controlled callback tests do **not** verify real keyboard selection (Tab/Shift+Tab, arrows, Space and wrapping), focus retention/visibility, touch or mouse-wheel scrolling, exactly three visible account rows, short-screen footer reachability, phone/tablet/desktop overflow, long labels/amounts, light/dark appearance, screen-reader announcements, or actual coin/jar/reduced-motion playback. Repeat failed/successful saves and confirm the dialog, ring, account card, and totals together in a connected browser. F5 remains **IN_PROGRESS**; its existing acceptance and pre-schema backup limitations are unchanged.

## 2026-12-12 — F5 savings transactions, lifecycle and local reservation conversion

Feature IDs: **F5-01–F5-07**. Implemented Ipon/account → goal, Bawi/goal → selected account, direct categorized savings purchases, shared and goal-filtered history, durable first achievements, success-only celebration, and reasoned linked reversals. Partial purchases retain leftovers; emptied goals and earned achievements remain visible. The existing Ipon dialog, cards, jars, money formatter, workspace policy, integer-centavo ledger and Manila monthly expense/budget aggregation are reused.

All movements commit headers, signed postings, immutable source/destination/member snapshots, UUID idempotency and achievement state together under the existing workspace row lock. Identical authorized retries return the original event; changed payload reuse is rejected. Ordinary edits retain prior header/entry snapshots in `transaction_revisions`; savings records require a linked reversal. F2 edits cannot overdraw accounts that support currently funded goals. Existing ordinary negative accounts remain supported, including Bawi destinations. The user approved purchases before first completion, achievement preservation through target changes, non-animated recognition after lowering a target, and funded, reasoned reversals. Effective inputs use Manila minute precision from 1900 through 2099; purchase refunds affect the actual reversal month.

Added an additive schema and `savings:transition` command with read-only inventory, per-workspace checkpoints, preserved allocation snapshots, deterministic opening identities and strict reconciliation. Existing F2/F4 migrations were not edited. Legacy reservation requests reject after cutover; F5 writes reject before cutover. Pre-write rollback requires the exact post-conversion fingerprint and restores the prior financial fingerprint. Post-write rollback and destructive schema down are refused; recovery must retain later events and use a reviewed forward fix.

Local inventory identified **1 workspace, 4 accounts, 4 goals, 6 reservations, 4 original transactions, 5 original entries and 2 budgets**. Backed up to ignored/private `storage/app/private/f5-before-conversion-20261212.sql` (**33,883 bytes**, SHA-256 `eca26e75410ac90efe2848fe48ac33622f7fb162c266bdf1cab1a3733d61397f`). Restored that backup to an isolated database and rehearsed conversion, retry, rollback/reconversion and post-write preservation. A separate MySQL fixture verifies an additive upgrade from populated F4 tables. **The backup already includes the additive schema:** it is a pre-financial-conversion backup, and the original pre-schema backup sequencing criterion cannot be claimed retrospectively.

Actual local financial conversion reconciled **PHP 99,000 before = PHP 29,000 account balances + PHP 70,000 goal balances after**. Six original reservation rows remain intact; six honestly labelled system openings and twelve transfer postings explain the conversion. One currently funded goal received migration-provenance recognition without inventing an original completion date or playing a retrospective animation. Original history and category/month behavior remain preserved. No demo purchase, withdrawal or contribution was added to the normal database. The actual conversion remains applied; rollback was rehearsed only on isolated data.

Final read-only inspection detected later ordinary income transaction **11** for **PHP 10,000**, recorded at **2026-12-12 10:13:48 UTC**, after cutover at **09:59:54 UTC**. Opening balances and original transactions 1–4 were unchanged. It explains the current **PHP 109,000 = PHP 39,000 accounts + PHP 70,000 goals**. This post-cutover event was preserved; no rollback or restore was attempted against the normal database.

Verification:

- Full `php artisan test --compact`, with **F1_MYSQL_CONCURRENCY=1**, **F4_MYSQL_CONCURRENCY=1**, **F5_MYSQL_CONCURRENCY=1** and the verified backup-restore inputs enabled — **203 passed, 2 existing disabled two-factor tests skipped, 2,348 assertions**. All **12 F5 MySQL races**, the populated F4 schema upgrade and actual backup restore executed. Race databases/workers are isolated and cleaned up.
- Focused F2/F4/Dashboard baseline — **82 passed, 1,468 assertions**. F5 movement suite — **30 passed, 258 assertions**. The final full run also covers conversion cases for multiple workspaces/accounts/goals, zero/no savings, negative unreserved accounts, invalid/unsupported reservations, injected failures, retry/rollback, preserved original fields, and authorization/history/time boundaries.
- `node --test tests/Unit/*.test.mjs` — **81 passed**. Existing account-wallet/jar tests remain; updated allocation tests cover movement inputs/history, committed-event animation signals, replay/remount behavior, retained completion with an empty jar, immutable history labels and escaping. These are rendered/controlled-event checks, not live browser acceptance.
- `npm.cmd run types:check`, targeted application lint/format, `php vendor/bin/phpstan analyse --no-progress --error-format=table` (level 7, **0 errors**), `php vendor/bin/pint --dirty --format agent`, generated routes and `npm.cmd run build` — passed. The build retains the existing optional `fontaine` warning. No dependency was added for F5; prior manifest/lockfile work was preserved.
- Full `npm.cmd run check -- --continue-on-error` remains **baseline-failing**: **36 pre-existing `typescript(no-floating-promises)` warnings** in older frontend tests and formatting in unchanged `resources/js/components/app-sidebar.tsx`. F5 adds no new warning; the unrelated file was preserved.
- Earlier new-test failures were fixture relationships, an Inertia asset-version test request, a null-session assertion and React's escaped internal key representation. Those test setups/assertions were corrected; the final full PHP and frontend runs pass. No financial failure was suppressed or added to an ignore/baseline.
- All **123 local Markdown links** across the six updated documents resolve. `git diff --check` passes; nothing is staged or committed. Private SQL/inventory/check logs are ignored by Git. Original F2/F4 worktree changes and historical verification were preserved.

Status: **IN_PROGRESS / NOT READY for a full acceptance claim**. **30 of 34 F5 criteria are checked**. Three composite animation criteria still need a real browser: discovery returned `[]`, so live dialog/filter/reversal interactions, focus, compact phone/tablet/desktop layout, light/dark, and actual reduced-motion/celebration playback remain unverified. The fourth unchecked item is the original pre-schema backup sequencing requirement described above. On a new deployment, capture the backup before schema application, then repeat the documented restore and financial reconciliation gates. No F5 completion was added to `implemented.md`; its incomplete checkpoint, the roadmap, F5 subfeature table and F2/F4 integration notes are synchronized.

## 2026-12-11 — F5 savings transactions and goal lifecycle planning

Feature IDs: **F5-01–F5-07**, with roadmap/cross-references for F2, F3, and F4. Created [F5 — Savings Transactions & Goal Lifecycle](features/F5-savings-transactions-and-goal-lifecycle.md) with **PLANNED** status and unchecked acceptance criteria for approved Ipon/Savings In, Bawi/Savings Out, savings history, durable Goal reached achievements, direct savings purchases, shared financial calculations, and safe conversion of F4 reservations. Each subfeature includes dependencies, workflow, business rules, edge cases, and testable acceptance criteria. Partial purchases retain leftover funds; purchases count once toward expenses/budgets, and internal movements conserve total funds.

Read `AGENTS.md`, the F2/F4 specifications, F3 and existing tracking documents, and inspected the current F4 reservation actions/queries, ledger schema, and regression-test sources. Documented the distinction between current reservations and future independent goal balances. The migration plan defines exact per-account/goal/workspace/global reconciliation, idempotent conversion, a write gate, legacy-form protection, provenance for unknown historical movements/member attribution, and separate pre-write rollback and post-write recovery verification. No new history or completion dates may be invented from mutable allocation rows.

Updated the [roadmap](README.md) to **F1 → F2 → F4 → F5 → F3**, with F5 depending on F1/F2/F4 and F3 following F5 to include committed savings events. Added F5 cross-references to F2/F4 and expanded the still-planned F3 notification scope while preserving transaction/recipient deduplication, privacy, and after-commit delivery. Existing statuses remain **F1 IN_PROGRESS, F2 IMPLEMENTED, F3 PLANNED, F4 IN_PROGRESS**; historical records and `implemented.md` are preserved. F5 implementation details still requiring decisions are explicitly identified, rather than presented as delivered functionality or additional approved features.

Verification:

- Checked all **six** changed/new documentation files: **111 local Markdown links resolve**, final newlines are present, and no trailing whitespace was found.
- Roadmap/spec statuses agree for F1–F5. All **seven** F5 subfeatures have dependencies, workflows, rules/edge cases, and testable criteria; all **34** F5 acceptance items remain unchecked. F2/F4 retain their existing 11 checked criteria each, and historical evidence/change-log sections are preserved.
- SHA-256 comparison confirmed **296 protected files unchanged**, including application code, resources, routes, database/migration files, tests, dependency manifests/lockfiles, `AGENTS.md`, the F1 spec, and `implemented.md`.
- New F5 specification formatting and `git diff --check` — **passed**.

No application code, dependency, route, migration, or test changes are included. No application tests/builds, database inspection/reconciliation, migrations, seeders, or live financial operations were run; all F5 runtime and migration acceptance remains pending.

## 2026-12-11 — Lighter account cards and compact wallet stack

Read `AGENTS.md`. Removed the wallet's outer shadcn Card/CardContent wrappers, eliminating their border, background, shadow, and padding. The bare wallet section is centered horizontally and vertically beside Savings goals, fills the available width up to 384px, and stacks below the goals on smaller screens. Increased the vertical spacing between cards from 20px to 52px so the back cards expose their gold chips and provider labels. Stack depth now reserves 104px for three visible cards, 52px for two, and no offset for one, avoiding unused headroom. Dots remain directly below the stack.

Updated the shared `AccountCard` to the exact requested gradients: GoTyme `#42D6D0` → `#16A6B6`, GCash `#60A5FA` → `#3B82F6`, MariBank `#FDBA74` → `#FB923C`, BPI `#FCA5A5` → `#F87171`, Maya `#BEF264` → `#84CC16`, and Cash/Custom `#E5E7EB` → `#CBD5E1`. Raw values stay in the global stylesheet. All cards use a stable charcoal account-text token (`#111827`) in both themes, subtle light SVG strokes at 5% opacity, and the existing gold chip and 10px radius. No dark overlay is applied. Edit retains inherited charcoal text and now uses a matching focus ring and border in dark mode. Dashboard and Accounts & Transactions receive the same shared styling.

Swipe, mouse/pen drag, keyboard controls, transforms/transitions, dots, reduced motion, account identity selection, live formatted balances, availability/set-aside amounts, and edit actions are preserved. No interaction helper, financial calculation, backend, route, dependency, or existing test was changed. This is a styling/layout refinement and adds no new tests.

Verification:

- `node --test tests/Unit/*.test.mjs` — **78 passed**, including all wallet interaction and rendered-card regressions.
- `npm.cmd run types:check` and changed-file `node_modules/.bin/vp.cmd lint` — **passed**.
- Full-project `node_modules/.bin/vp.cmd lint` — **fails** on the same **36 existing `typescript(no-floating-promises)` warnings** across six older frontend test files; none are in the changed files.
- `npm.cmd run build` — **passed**. Existing optional `fontaine` and application chunk-size warnings remain (application: 515.22 kB minified; Dashboard: 329.86 kB).
- Changed-file formatting and `git diff --check` — **passed**.

Browser discovery again returned **no connected browser**. Real-device gestures, animation playback, chip/provider visibility, centering, responsive overflow, and light/dark appearance remain **browser-unverified**. The passing tests cover markup and controlled events, not browser layout. F4's broader browser acceptance remains pending.

## 2026-12-11 — Provider account cards and stacked Dashboard wallet

Read `AGENTS.md` and the current F2/F4 specifications. Refactored the shared `AccountCard` into a virtual card with an inline gold chip and decorative SVG curves, live provider/nickname/tracked-balance props, and the existing money formatter and 10px radius. Provider gradients are orange for MariBank, blue for GCash, teal for GoTyme, red for BPI, dark green for Maya, and charcoal for Cash/Custom and other provider names. This request explicitly overrides the general solid-color rule for account cards. All palette values remain in the global stylesheet. MariBank uses charcoal text; other providers use soft-gray text in both themes. A numerical check of gradient endpoints with the 10% pattern overlay gives at least 4.64:1 text contrast; this is not browser accessibility acceptance.

The Dashboard now places `AccountWallet` beside Savings goals in place of the separate Total saved card, and no longer renders the old Accounts carousel below the monthly overview. The saved total, goal count, and small celebration illustration remain inside the goals panel. Existing goal actions, allocation success handling, budgets, and financial calculations are preserved. Accounts & Transactions already uses the shared card in its responsive grid, retaining available-to-spend, nonzero set-aside amounts, and Edit.

The wallet shows one full front card and at most two overlapping back cards. Stable account keys and CSS transforms, opacity, transitions, and z-index animate selection changes. Native pointer events support left/right touch swipe and mouse/pen drag, while vertical gestures remain available for page scrolling. Arrow keys cycle accounts; Home/End select the first/last. Labelled dots select any account, announce the selection, and expose the active state. Back cards are inert and hidden from assistive technology. Cancellation, lost capture, and unmount release pointer capture without selecting another account. Selection follows account identity across prop refreshes and reordering, with a first-account fallback after removal. Zero accounts show the existing generated finance link; one account has no gesture controls or dots. Grid layers reserve space for wrapped content, dots wrap, and reduced-motion styles disable movement during dragging and selection transitions.

Verification:

- `node --test tests/Unit/*.test.mjs` — **78 passed**, including 12 new wallet cases for zero/one/two/five accounts, dots and active selection, exact refreshed balances, reordered/removed accounts, escaped nicknames, large balances, mouse/touch/pen gestures, cycling, vertical/short/cancelled gestures, keyboard controls, capture cleanup, and unmounting. Existing card, savings, budget, header, and legacy carousel regressions pass. These tests use rendered markup, controlled React state, and event doubles; they do not execute browser layouts or animation timelines.
- `npm.cmd run types:check` and changed-file `node_modules/.bin/vp.cmd lint` — **passed**. Full-project `node_modules/.bin/vp.cmd lint` — **fails** on **36 existing `typescript(no-floating-promises)` warnings** across six older frontend test files (account cards, legacy carousel, header navigation, Dashboard layout, savings banknotes, and savings jars). The new test awaits its registrations and passes lint; existing tests and lint configuration were not changed.
- `npm.cmd run build` — **passed**, retaining the existing optional `fontaine` and application chunk-size warnings. No dependency or warning-limit changes were made.
- Changed-file formatting and `git diff --check` — **passed**.

Browser connection and discovery returned **no available browser**. Real swipe/drag, transition playback, focus, mobile/tablet/desktop layouts, light/dark rendering, and absence of overlap or page overflow remain **browser-unverified**. F4 remains **IN_PROGRESS** pending its broader browser acceptance. No backend, route, dependency, database, or financial-calculation changes were made for this refactor; server tests were not rerun and no application records were created.

## 2026-12-09 — Animated Total saved banknotes

Read `AGENTS.md` and inspected the existing F4 total and allocation success flow. Added a small `SavingsBanknotes` React component containing one inline SVG: three overlapping, individually grouped peso bills with lime fills, charcoal outlines, inset borders, and a ₱ symbol on the front bill. It reuses the existing accent, accent-foreground, and savings-soft tokens; no images, palette values, packages, or animation dependencies were added.

The illustration sits at the bottom-right of the existing lime Total saved card, in its own normal-flow row below the saved amount and goal count. The card grows when text wraps, the illustration is capped at 160px wide and shrinks with the available width, and the SVG viewBox includes headroom for the lifting bills. Both the illustration row and SVG are aria-hidden, and the SVG is non-focusable and ignores pointer events. Theme-stable lime/charcoal tokens preserve its colors in dark mode. Source review confirms space is reserved for the text and illustration; live overlap/contrast checks remain pending.

The existing allocation Form still uses its generated route and its existing `onSuccess` callback. That callback now forwards Inertia's confirmed response page to the Dashboard. Only a returned `summary.savings_saved_minor` greater than the submission's previous total increments the celebration counter; unchanged totals, releases/decreases, ordinary prop refreshes, and initial loads do not increment it. Successful saves still close the dialog. Failed or cancelled requests do not call the success handler.

A new celebration remounts only the SVG's bill group, restarting the three CSS animations once. Each bill lifts and slightly fans out, then returns to its base position over 700ms, staggered at 0/90/180ms (880ms overall). Normal re-renders keep the same group key and do not replay it. The animation declarations are confined to `prefers-reduced-motion: no-preference`; reduced-motion users see the static illustration. Savings jars, live totals/counts, calculations, validation, and other goal/budget actions are preserved.

Verified:

- `node --test tests/Unit/dashboard-layout.test.mjs tests/Unit/account-cards.test.mjs tests/Unit/account-carousel.test.mjs tests/Unit/savings-jar-progress.test.mjs tests/Unit/savings-banknotes.test.mjs tests/Unit/app-header-navigation.test.mjs` — **66 passed**. Four new cases cover the single decorative SVG and three bills, initial stillness, restart keys, successful increases through the real Dashboard/allocation callbacks, repeated renders, unchanged totals, releases followed by a new increase, ordinary prop refreshes, cancelled dialogs, and preserved success closure. These use rendered markup/JSX and controlled React state; they do not execute browser animation timelines, React DOM reconciliation, or real HTTP saves.
- `npm.cmd run types:check`, targeted `node_modules/.bin/vp.cmd lint`, targeted `node_modules/.bin/vp.cmd fmt --check`, documentation formatting, and `git diff --check` — **passed**.
- `npm.cmd run build` — **passed**. Existing optional `fontaine` and chunk-size warnings remain. Application chunk: **515.22 kB** minified (**157.05 kB** gzip); Dashboard chunk: **330.74 kB** (**100.42 kB** gzip). No warning limits were changed.
- SHA-256 comparison confirmed **216 existing files/assets unchanged**, including backend actions/controllers/models/requests, routes, database files, server tests, package manifests/lockfile, existing assets, other Dashboard components, finance components, and shared UI. The only changed existing application files are the Dashboard page, SavingsSection, AllocationForm's callback type, and global animation CSS. No PHP/server tests were rerun and no application records, migrations, or seeders were changed or executed.

Pending browser checks:

Connection returned **No browser is available**, and read-only discovery returned an empty list. Live playback remains **unverified**: make a successful savings increase and verify one staggered lift/fan/return; repeat an equal allocation, release funds, reject an unsupported increase, cancel a save, refresh the page, and change the reporting month without replay; verify another increase replays once. Check mobile (including 320px) and desktop in both themes with long amounts/names, no text overlap or clipped bills throughout motion, preserved goal count/actions, and static bills with reduced motion enabled before load and before saving. F4 remains **IN_PROGRESS** pending browser acceptance.

## 2026-12-09 — Savings-first Dashboard

Read `AGENTS.md`, the F4 specification, and the existing Dashboard implementation before editing. `.ai/rules` is absent in this checkout. Preserved the existing uncommitted F4 work and refactored the Dashboard around the supplied mockup. Savings goals is now the first section beneath the shared topbar and workspace title. On desktop, the goal table takes two-thirds of the section and the total saved card takes one-third; mobile stacks the goals before the total.

The total saved card reads `summary.savings_saved_minor` and `goals.length` from existing F4 props, including zero and singular goal counts. It uses the requested bright-to-pale lime gradient and fixed charcoal accent-foreground text in both themes. Its pale endpoint is a semantic token in `resources/css/app.css`. The user explicitly requested this exception to the solid-color rule; the former Available to spend gradient was removed, leaving the gradient only on the total saved card. Other surfaces retain semantic light/dark tokens and shared 10px corners.

Enlarged the existing compact animated jars exactly 25%, from 36×40 to 45×50, preserving their viewBox, proportional clipping, stable goal keys, independent SVG IDs, transitions, and reduced-motion behavior. Rows keep the goal name, saved/target amount, percentage, Manage savings, and labelled Pencil button. The viewport accommodates about three ordinary rows (32px header plus three 72px desktop or 96px mobile rows). Longer content can increase row height. All goals remain rendered inside the native vertical scroll region with sticky headers and keyboard focus for lists over three goals. The fixed-width columns wrap their content; horizontal scrolling is disabled. No goal arrows, pagination, scroll icons, or visible scrollbars were added. Create goal and the existing no-goals illustration/message remain available.

Below savings, four compact summary cards show Available to spend, Total tracked balance, Income, and Expenses beside or above the existing reporting-month controls and Accounts & transactions link as space permits. The existing Accounts carousel follows, then Monthly budgets and Recent transactions in desktop columns, stacked on mobile. Existing calculations, month submission/validation, generated route helpers, goal/budget/allocation dialogs, save callbacks, and empty states were reused.

Verified:

- `node --test tests/Unit/dashboard-layout.test.mjs tests/Unit/account-cards.test.mjs tests/Unit/account-carousel.test.mjs tests/Unit/savings-jar-progress.test.mjs tests/Unit/app-header-navigation.test.mjs` — **62 passed**. Updated the compact jar dimensions assertion and added three rendered-component cases for exact saved totals with zero, one, and four goals. Existing coverage verifies all five goals remain reachable in markup, labelled goal actions, the funding-account breakdown, the empty state, month/finance controls, jar fill geometry, budget calculations, Accounts carousel controls, and topbar navigation. These are rendered-markup and controlled-event checks, not live browser interaction or pixel checks.
- `npm.cmd run types:check` — **passed**.
- Targeted `node_modules/.bin/vp.cmd lint` for the Dashboard page, five changed Dashboard components, and `tests/Unit/dashboard-layout.test.mjs` — **passed**.
- Targeted `node_modules/.bin/vp.cmd fmt --check` for those files and `resources/css/app.css`, followed by the documentation formatting check and `git diff --check` — **passed**.
- `npm.cmd run build` — **passed**. Existing optional `fontaine` and chunk-size warnings remain: application chunk **515.22 kB** minified (**157.04 kB** gzip), Dashboard chunk **328.05 kB** (**99.79 kB** gzip). No dependencies were added and warning limits were not changed.
- SHA-256 comparison confirmed **177 existing files/assets unchanged** from the start of this refactor, including backend calculations/controllers/requests/models, routes, database files, server tests, finance components, shared topbar/UI, Accounts carousel, budget components, goal/allocation form implementations, and `public/savings.png`. Backend suites were not rerun for this presentation change; no application records, migrations, or seeders were changed or executed.

Pending:

Browser connection returned **No browser is available**; read-only browser discovery returned an empty list. Mobile (including 320px), tablet, and desktop appearance in both themes remains **unverified**. Live QA must check empty/one/three/four-plus goals, sticky headers and vertical scrolling by touch/mouse/keyboard, off-screen row focus/actions, long names and large amounts, no horizontal overflow/overlap/clipping, gradient text contrast, and jar animation/reduced motion. Existing Create goal, Pencil edit, and Manage savings dialogs still need live save/error/focus checks, including allocation/release updates to the total saved card. Month controls, the finance link, Accounts carousel, and budget actions also remain pending live interaction checks. F4 remains **IN_PROGRESS**.

## 2026-12-08 — Compact Dashboard budgets and savings table

Read `AGENTS.md`, the F4 specification, and the current Dashboard components before refactoring. Removed the workspace subtitle and made the reporting-month label screen-reader-only. The month input remains labelled, and View month, Accounts & Transactions, the shared topbar, summary cards, dot-based Accounts carousel, and Recent transactions are preserved.

Monthly budgets now show one actual usage percentage on the left with spent/limit amounts below it, plus the exact existing remaining amount as **₱X left** or excess as **₱X over budget**. Removed the progress bars, Within budget/At the limit copy, and repeated section totals. Added compact, blank-center shadcn/ui donut charts on the right, using Recharts `Pie`/`PieChart` and a minimal shared `ChartContainer` adapted to existing CSS theme tokens. Lime represents spent; the gray border token provides a visible soft-gray remainder on the existing card surface in both themes. Donut fill caps at 100%; the displayed percentage remains uncapped (for example, 125%). For a zero limit with spending, the percentage is explicitly unavailable and the ring is full; the exact over-budget amount remains visible. Set budget remains available, and edit controls use Lucide Pencil buttons with tooltips and accessible labels.

Savings goals now use a compact Goal / Progress / Actions table with a smaller 36×40 rendering of the existing animated jar, the goal name, one saved/target copy, one visible percentage, and labelled Manage savings/Pencil actions. Removed row-level remaining amounts, status copy, and funding-account lists. The existing allocation dialog now shows the complete funding-account breakdown before its unchanged account/amount form and Save allocation action. Jar clipping, per-instance SVG IDs, successful-save updates, and reduced-motion behavior are preserved. Create goal and the `/savings.png` empty state remain intact.

The savings scroll region uses native vertical scrolling, a focusable keyboard entry point when there are more than three goals, sticky column headers, and hidden scrollbars. Its maximum height accommodates about three ordinary rows; fewer rows let the card shrink. The title and Create goal stay outside the scroll region. Padding at the sticky header preserves keyboard focus visibility. Goal names, amounts, and actions wrap within fixed table columns; Pencil tooltips also wrap long labels. Both cards align at the top with independent heights and stack on narrow screens. No arrows, scroll icons, or pagination were added to the goal table.

The user explicitly approved adding Recharts after the dependency rule in `AGENTS.md` was identified. Added **Recharts 3.8.0** and its required dependencies to `package.json`/`package-lock.json`; no other direct dependency was changed. This is frontend-only: live props, backend calculations, routes, validation, reservation rules, database records, and save handlers were reused.

Verification:

- `node --test tests/Unit/dashboard-layout.test.mjs tests/Unit/account-cards.test.mjs tests/Unit/account-carousel.test.mjs tests/Unit/savings-jar-progress.test.mjs tests/Unit/app-header-navigation.test.mjs` — **59 passed**, including **16 new Dashboard cases**. Coverage includes one visible goal percentage/amount copy, compact jar geometry, all five goals retained with keyboard access, empty state, exact funding-account amounts in the dialog, accessible month form and preserved routes, 0/70/100/125% budget usage, zero limits, exact left/over amounts, and existing jar/carousel/header regressions. The component-rendering test loader is shared through `tests/Fixtures/load-react-component.mjs`. These are rendered-markup, calculation, and controlled-event checks, not browser layout/gesture tests.
- `npm.cmd run types:check`, targeted `vp lint`, targeted formatting checks, and `git diff --check` — **passed**. The new UI chart follows the existing shadcn component formatting convention.
- `npm.cmd run build` — **passed**. The existing optional `fontaine` warning remains. The build also reports a **new chunk-size warning**: the application chunk is 515.22 kB minified (157.04 kB gzip); the Dashboard chunk is 327.85 kB (99.69 kB gzip). Chunk limits were not raised or suppressed.
- SHA-256 checks confirmed **142 existing files/assets unchanged**, including backend/query code, routes, database files, server tests, finance components, topbar, Accounts carousel/cards, and `public/savings.png`. Only the two approved package manifests changed among the 144 preserved-path snapshot entries. Backend suites were not rerun; no migrations, seeders, or application demo records were created.

Final browser discovery returned **no connected browser**. Pending live QA: mobile/tablet/desktop in both themes; empty/one/three/five-plus goals; card heights and wrapping with long names/large amounts; no horizontal overflow or overlap; blank donut centers and 0/70/100/125% appearances; table-only vertical scrolling by touch, wheel, trackpad, and keyboard with sticky headers; focus/tooltips and off-screen row actions; goal/budget edits, Manage savings funding breakdown and save/error handling; jar animation/reduced motion; and preserved month/finance/carousel actions. F4 remains **IN_PROGRESS** pending browser acceptance.

## 2026-12-08 — Account carousel dot navigation

Replaced the Accounts carousel's left/right buttons and visible scrollbar with centered, clickable dots. The active dot uses lime with an outline and `aria-current`; each dot has an accessible label and controls the card viewport. Dot positions follow the available width and current scroll position, avoiding duplicate destinations when several cards fit. Scrollbar hiding is scoped to this carousel. Swipe, mouse drag, keyboard navigation, reduced motion, account cards, and live balances are preserved. Swipe/keyboard instructions remain available to screen readers; the visible footer contains only dots. Empty and single-account states have no dots.

`node --test tests/Unit/account-cards.test.mjs tests/Unit/account-carousel.test.mjs` — **20 passed**, including dot selection, active-dot synchronization, reachable destinations at different viewport widths, zero/one/many accounts, drag/cancellation, native touch handling, keyboard controls, and reduced motion. `npm.cmd run types:check`, targeted lint/format checks, `git diff --check`, and `npm.cmd run build` passed. The existing optional `fontaine` warning remains. No backend or dependency changes were made.

Browser discovery still reports no connected browser. Mobile/desktop light/dark appearance, hidden scrollbar rendering, dot focus/click behavior, native gestures, and absence of overlap/page overflow remain pending live checks. Interaction tests use controlled DOM geometry/event doubles. F4 remains **IN_PROGRESS**.

## 2026-12-08 — Shared debit-style account cards and Dashboard carousel

Read `AGENTS.md` and the F2/F4 specifications. Restyled the existing `AccountCard` with solid lime-tinted, charcoal, and soft-gray surfaces, the shared 10px radius, and a small decorative SVG chip. Provider, nickname, and tracked balance use live account props. Accounts & Transactions uses the same card in a responsive one/two-column grid, retaining Edit, available-to-spend, and nonzero set-aside amounts. The Dashboard uses its compact presentation below the balance summary, before budgets and savings. Existing savings jars and Dashboard sections remain in place.

No existing carousel was found. The new Accounts carousel uses native horizontal scrolling and scroll snap for touch, with mouse dragging, labelled Previous/Next buttons, and Left/Right/Home/End keyboard navigation. Phones show one card with a peek of the next; tablets show two and desktops three. A single account fills the mobile width, and zero accounts show an Add an account link through the existing generated finance route. Navigation availability follows scrolling and viewport resizing; reduced motion uses immediate scrolling. Mouse capture is released on completion, cancellation, capture loss, and unmount. Horizontal scrolling is contained inside the carousel; text can wrap instead of widening the page.

Dashboard account props already come from the same workspace-scoped `AccountBalances` query used by `FinanceOverview`, including tracked, reserved, and available integer-centavo balances. No new query, balance calculation, backend, route, database, or dependency change was needed. Transaction filters, pagination, forms, account/transaction/category actions, allocation actions, and `/savings.png` are preserved.

Verification:

- `node --test tests/Unit/account-cards.test.mjs tests/Unit/account-carousel.test.mjs tests/Unit/savings-jar-progress.test.mjs tests/Unit/app-header-navigation.test.mjs` — **41 passed**. The **18 new tests** cover full/compact card output and exact amounts, negative/zero balances, zero/one/five-account rendering, navigation boundaries and resize updates, mouse drag/snap/click suppression, cancellation/cleanup, keyboard controls, reduced-motion behavior, and leaving touch events native. Existing jar states (0%, 5%, 50%, 100%) and header navigation remain passing. Carousel interaction tests use controlled DOM geometry/event doubles; they do not verify real gestures, browser layout, or animation playback.
- `npm.cmd run types:check`, targeted `vp lint`, targeted `vp fmt --check`, and `git diff --check` — **passed**.
- `npm.cmd run build` — **passed**. The existing optional `fontaine` warning remains; no dependency was installed.
- Before/after SHA-256 checks confirmed **119 existing files/assets unchanged**, covering backend/query code, routes, database files, server feature tests, finance forms/filters/history, existing Dashboard components and jars, and `public/savings.png`. Backend suites were not rerun for this frontend change. No application demo records were created.

Browser discovery returned **no connected browser**. Source review covers theme classes, explicit Edit-button contrast on the charcoal card, responsive card widths, wrapping, and the locally contained scroll area. Pending live QA: both pages in light/dark mode at mobile (including 320px), tablet, and desktop sizes; zero/one/many accounts; long provider/nickname text and large/negative amounts; no overlap, clipping, or page horizontal overflow; touch swipe and vertical page scrolling; mouse drag/release outside the carousel; Previous/Next and keyboard focus/controls; reduced motion; and existing Edit, filters, transaction actions, and savings dialogs. F4 remains **IN_PROGRESS**. Prior user-reported F2 QA does not verify this redesign.

## 2026-12-08 — Animated savings goal jars

Feature ID: **F4 — IN_PROGRESS**. Replaced each populated goal's progress bar with one reusable `SavingsJarProgress` React component using inline SVG. The rounded glass body, charcoal outline, lime lid, flat yellow coins, and 144×160 size stay fixed. A clip reveals the coin layer from the bottom across a 100-unit interior: 0% is empty, 5% reveals the bottom 5%, 50% reveals half, and 100% reveals the full layer. Each instance has independent SVG IDs. New illustration colors are semantic tokens in the global stylesheet.

The component consumes F4's existing `progress_percent`, clamps the displayed fill and percentage to 0–100%, and displays the existing formatted saved/target amounts alongside the jar. Goal IDs retain the mounted component across allocation saves; confirmed server props change the clip position with a 700ms CSS transition. Transitions apply only under `prefers-reduced-motion: no-preference`; reduced motion updates immediately. The layout wraps the adjacent figures when space is tight, and long amounts can wrap. Source review covers light/dark tokens, the fixed illustration dimensions, and wrapping; live overlap checks remain pending.

The `/savings.png` **No goals yet** state, Edit and Manage allocations actions, allocation form/success handling, remaining amounts, target-reached message, account breakdowns, budget bars, and financial calculations are preserved. This change is frontend-only; no backend, route, database, or dependency change was made for the jar.

Verification:

- `node --test tests/Unit/savings-jar-progress.test.mjs` — **9 passed**. Rendered-component checks verify percentage, exact amounts, fixed SVG size, and bottom-up clip positions for **₱0 / ₱100,000 = 0%**, **₱5,000 / ₱100,000 = 5%**, **₱50,000 / ₱100,000 = 50%**, and **₱100,000 / ₱100,000 = 100%**. Additional checks cover negative/over-100 and non-finite progress, preserving exact over-target amounts, and independent SVG definitions for multiple goals. These check generated markup/geometry, not browser pixels or animation playback.
- `npm.cmd run types:check`, targeted `vp lint`, targeted `vp fmt --check`, and `git diff --check` passed.
- `npm.cmd run build` — **passed**. The existing optional `fontaine` warning remains; no dependency was installed. Backend suites were not rerun for this frontend presentation change.

Browser connection and discovery reported **no browser available**. Pending browser QA: verify all four fill states visually; mobile (including 320px) and desktop in light/dark mode with long names/amounts and multiple goals; no overlap, clipping, or horizontal scrolling; Edit and Manage allocations dialogs; successful allocation increases/releases animate in both directions; rejected saves leave the jar unchanged; and reduced-motion mode updates without animation. No application demo records were created. F4 remains **IN_PROGRESS** pending browser acceptance.

## 2026-12-08 — Savings empty-state alignment

Aligned the highlighted Savings goals section more closely with the supplied mockup: centered the jar and text as one group within the available card body, enlarged the desktop illustration, strengthened the heading typography, and aligned the Create goal button to the text column. The transparent jar retains its lime oval shadow and aspect ratio. The group wraps on narrow screens; populated goal data and actions are preserved. Targeted lint, TypeScript, formatting, the frontend build, and `git diff --check` passed. Browser discovery returned no connected browser, so desktop/mobile and light/dark visual checks remain pending; F4 stays IN_PROGRESS.

## 2026-12-08 — Transparent savings jar and lime shadow

Removed the white tile from the Savings goals empty state and added a decorative lime oval beneath the existing transparent jar. The image keeps its aspect ratio and empty alt text; populated goals and the Create goal action are unchanged. Removed the unused illustration background token. Targeted frontend lint, formatting, and the frontend build passed. Live browser appearance remains unverified; F4 stays IN_PROGRESS.

## 2026-12-08 — Available to spend gradient

Added the user-requested diagonal lime-to-soft-gray gradient to the Available to spend card. The gradient uses the existing accent and a semantic `balance-soft` token defined in the global stylesheet; charcoal text and the 10px corners are preserved in both themes. This styling is scoped to the balance card. Targeted frontend lint, formatting, the frontend build, and `git diff --check` passed. Live browser appearance remains unverified; F4 stays IN_PROGRESS.

## 2026-12-08 — Dashboard layout reference and savings empty state

Feature ID: **F4 — IN_PROGRESS**. Refactored the existing Dashboard using the supplied mockup as a layout reference, with all amounts still supplied by live workspace data. The shared topbar is preserved. A feature-local page header now groups the workspace name, existing Manila month form, and Accounts & transactions link. Desktop summary cards place a wide, solid lime Available to spend card with Total tracked balance beside a compact Income/Expenses card. Monthly budgets and Savings goals share the next row, followed by full-width Recent transactions. Narrow layouts stack the sections and transaction details.

Reused the existing shadcn Cards, buttons, progress meter, dialog forms, semantic theme tokens, shared 10px radius, and F2 money formatter. Budgets and populated goals render compact vertical lists within their section cards, retaining their totals, progress, edit actions, and allocation controls. Recent activity retains source/destination accounts, dates, notes, amounts, and fees, with type icons and income/expense signs. The mockup's sample amounts and decorative gradients were not introduced.

When and only when there are no goals, Savings goals displays the existing `public/savings.png` beside **No goals yet**, the live saved total, and the existing **Create goal** action. The image uses exactly `src="/savings.png"`, `alt=""`, its natural 919×768 dimensions, and `h-auto`/`object-contain` sizing. Its transparent corners sit on a compact white tile with the theme's 10px radius. Added only the semantic `illustration-background` color in the global stylesheet so the tile stays white in both themes; the original PNG bytes were not edited.

Checks passed:

- `npm.cmd run types:check`, targeted `vp lint` for the Dashboard components/page, targeted `vp fmt --check`, `git diff --check`, and `npm.cmd run build` passed. The build retains the existing optional `fontaine` warning; no dependency was installed or changed.
- Source/hash checks across 109 existing files confirmed preservation of backend actions/controllers/models, routes, database and test files, the shared topbar, the budget/goal/allocation form implementations, Dashboard data types, and the savings PNG. The month form still uses the generated Dashboard GET helper, and the finance link still uses `finance.index`. Existing calculations and dialog actions were preserved. No server behavior tests were added or rerun for this presentation-only change.
- Source review confirms the jar/empty message appear only in the zero-goal branch; populated goals keep their existing edit/allocation actions. This is not a browser rendering or interaction pass.

Browser discovery returned no available browser. Phone and desktop rendering in both themes, empty/populated savings states, dialogs, focus/error feedback, finance-link clicks, and absence of clipping/overlap/horizontal scrolling could not be verified live. These required visual checks remain pending; F4 stays **IN_PROGRESS**. Existing unrelated work is preserved, and all changes remain unstaged and uncommitted for review.

## 2026-12-08 — F4 Budgets, Savings & Dashboard resumed

Feature ID: **F4 — IN_PROGRESS**. Resumed the existing worktree after the interrupted session. There were no staged changes; the unstaged and untracked F4 implementation was preserved. Monthly budgets, savings goals, allocation/release actions, the populated Dashboard, shared F2 calculations, workspace policies, and reservation guards were already on disk.

Completed the acceptance review and documentation; added regressions for increasing an existing allocation past availability and an expense edit that must retain its previous record, ledger, budget total, and reservations. Savings progress now uses integer division. Budget and goal titles can shrink within their card headers. Existing F1 policy/invitation code, F2 finance URLs, the Dashboard finance link, theme tokens, and dependencies were preserved. Changes remain uncommitted and unstaged for review.

Monthly limits use PHP integer centavos and Manila calendar months, with one replaceable limit per expense category/month. The shared ledger aggregation counts only expense entries, including fees in their assigned expense category; it excludes transfer principal and savings allocations. The Dashboard shows tracked and available balances, monthly income/expenses, budget usage, savings progress, and five recent transactions. F2 account cards also show availability and reserved savings.

Savings allocations set an exact amount for each goal/account pair, so retries do not add the amount again. A zero amount releases the reservation. Multiple goals share the same holding account's availability. Allocation increases and F2 expense/transfer/opening-balance/transaction edits are serialized by the same workspace lock and reject any result that would leave reserved funds unsupported. Goal targets do not reserve funds; over-target savings are permitted, with remaining clamped at zero and displayed progress capped at 100%. Unreserved accounts retain F2's negative-balance behavior. Full rules and source links are in the [F4 specification](features/F4-budgets-and-savings.md).

Verified in the resumed run:

- Focused F2/F4/Dashboard tests: **82 passed, 1,468 assertions**, including all 48 existing F2 cases. Coverage includes month/year boundaries, fee/category attribution, transaction edits, allocation/release arithmetic, idempotency, rollback on rejected changes, partner access, and workspace isolation.
- Full `php artisan test --compact` run with `F1_MYSQL_CONCURRENCY=1` and `F4_MYSQL_CONCURRENCY=1`: **152 passed, 2 existing disabled two-factor tests skipped, 1,853 assertions**. All five F4 savings races (allocation versus allocation, expense, transfer/fee, opening-balance edit, and income edit) and both F1 invitation races passed. These use temporary local MySQL databases that are dropped afterward; normal application records are not test fixtures.
- TypeScript, targeted frontend lint/format checks, Pint, PHPStan at the unchanged level, and the frontend build passed. The existing optional `fontaine` build warning remains.
- Header navigation tests: **14 passed**. The finance section still selects Dashboard; member/invitation pages select Workspace.
- Read-only local migration status reports the F4 tables already applied in batch 4, alongside the existing F1/F2 migrations. No application migration, seeder, or demo record creation was run during resumed work.

No browser is available. F4 mobile/desktop light/dark visuals, dialogs/focus, long content and overflow, and live finance-link clicks remain unrun. F4 stays **IN_PROGRESS**, and no F4 completion entry was added to `implemented.md`. F3 notifications remain PLANNED and untouched.

## 2026-12-08 — F2 browser QA reported by user

Feature ID: **F2 — IMPLEMENTED**. The user reported completion of F2's remaining browser QA. This is recorded as **user-reported**, not independently rerun or observed by the agent. No additional device/theme matrix, screenshot evidence, or browser-test counts were supplied or inferred. The F2 server regressions passed again during the F4 review. The F2 spec, roadmap, and `implemented.md` now record completion on this basis. This report concerns F2; it does not verify the new F4 Dashboard, allocation dialogs, or availability UI.

## 2026-12-08 — F2 Accounts & Transactions

Feature ID: **F2 — IN_PROGRESS**. Added manually tracked BPI, GoTyme, MariBank, GCash, Maya, Cash, and Custom accounts with nicknames and editable opening balances. The Dashboard links to the workspace finance screen. Reusable shadcn Cards show a generic Wallet icon, provider, nickname, and current tracked balance, using existing light/dark tokens and the 10px radius. Income/expense categories, transaction entry/edit dialogs, inclusive date/type/account/category filters, and 15-record pagination are available. History rows stack on phones.

All finance endpoints reuse F1's Google-session middleware and workspace policy. Nested bindings, workspace-scoped reference validation, and composite foreign keys prevent cross-workspace references. Transfers save both principal ledger entries and any source-account fee in one database transaction. Edits replace every previous effect and preserve the original creator. Balances derive from opening balances and integer-centavo ledger sums; transfer principal and opening balances never enter income/expense totals. Fees count once as expenses.

Confirmed F2 rules: PHP with up to two decimals, Asia/Manila calendar dates and monthly reporting, negative opening/tracked balances permitted, and fees charged to the source account. Monthly summaries cover the whole selected month independently of history filters. No bank integrations or real-money movement were added.

Checks passed:

- `php artisan test --compact tests/Feature/FinanceTest.php`: **48 passed, 899 assertions**. Tests cover both partners, all providers, balance/transaction edits, creator preservation, exact centavos, overdrafts, the documented transfer examples, fees and fee removal, workspace isolation, scoped filters and page 2, Manila month rollover, invalid-input preservation, and rollback after injected destination/fee storage failures on both create and edit.
- Full suite with `F1_MYSQL_CONCURRENCY=1`: **115 passed, 2 existing disabled two-factor tests skipped, 1,238 assertions**. F1's isolated temporary MySQL databases also exercised the F2 migration. F2 balance/rollback tests use SQLite in memory. Dedicated concurrent F2 edit races on MySQL remain unrun.
- After the final ledger indexes, the F2 suite and isolated F1 MySQL race tests passed again: **50 passed, 915 assertions**.
- PHPStan (level unchanged), Pint, TypeScript, targeted frontend lint/format checks, and the frontend build passed. The existing optional `fontaine` build warning remains; dependencies were not changed.

The first F2 test run hit an outdated frontend manifest; the build was refreshed and F2 HTTP tests were isolated from Vite. A later test exposed date-only filter bounds against SQLite timestamps; storing validated calendar dates without a datetime cast fixed it, and the affected suite passed.

Applied only `2026_12_08_000254_create_accounts_table.php` to the verified local MySQL application database after checking `APP_ENV=local`, loopback host, and migration status. The four F2 tables are applied in batch 3; the existing F1 migration state is preserved. No application user, demo account, or financial record was created and no seeder was run.

No connected browser is available. Live authenticated form submissions, dialog focus and validation, mobile overflow, and both-theme visual checks remain pending. The F2 spec and roadmap record this explicitly, and `docs/implemented.md` is unchanged. Existing F1 live Google verification remains pending; F3 and F4 stay PLANNED. Earlier header/logo edits and existing change-log content were preserved.

## 2026-12-07 — iPONatin branding

Confirmed the uploaded logo's exact filename: `public/iPONatin logo.png`. Kept that original file unchanged. Exported tightly cropped, transparent `brand-icon.png` and `brand-wordmark.png` assets from its existing pixels. The icon keeps its uploaded lime-and-charcoal artwork; the wordmark keeps its original lettering and aspect ratio, with its alpha used as a mask for the existing foreground token: charcoal in light mode and soft gray in dark mode.

Replaced the starter mark in the shared `AppLogoIcon` and `AppLogo` components. Reused the full logo in the welcome page, mobile navigation sheet, and authentication layouts, including sign-in and workspace onboarding/invitation screens. The desktop topbar keeps a compact 32px icon and 100px wordmark; below 640px it shows the icon alone. The shared logo always retains the accessible name **iPONatin**. Page titles and the initial document title now use the same spelling. The alternative split authentication layout uses a neutral brand panel to keep the wordmark readable in both themes.

Replaced `favicon.svg`, `favicon.ico`, and `apple-touch-icon.png` with the square icon alone. The SVG embeds the cropped raster artwork rather than inventing vector paths. The ICO contains 16, 32, and 48px PNG images; the Apple icon is 180px. Updated the existing head references with explicit sizes and a cache version.

Checks passed:

- `npm.cmd run build`, `npm.cmd run types:check`, targeted frontend lint, and formatting checks passed. The build retains the existing optional `fontaine` warning; dependencies were not changed.
- Pixel comparisons confirm both cropped assets match their source regions exactly, preserve transparent corners, and retain their aspect ratios. A source hash confirms the uploaded PNG is unchanged. All three favicon formats decode successfully.
- **60 production-build fixture cases** covered welcome, sign-in, workspace onboarding, invitation review, Dashboard, and Workspace at 320, 390, 768, 1024, and 1440px in light and dark modes. **Eight additional live cases** checked welcome and sign-in at 320 and 1440px in both themes. No horizontal overflow, clipped labels, overlapping header controls, stretched icons, or runtime errors were detected. Verified theme-specific wordmark colors, transparent logo containers, compact mobile branding, profile dropdown bounds, and mobile-sheet branding. Phone and desktop screenshots were visually reviewed.
- A fresh Chrome profile loaded both versioned favicon resources with HTTP 200. The live welcome tab reports the title `iPONatin` and selects `/favicon.ico?v=iponatin-1` as its favicon; decoding that selected resource confirms the new lime-and-charcoal icon.
- Source preservation checks retain global CSS/theme tokens, routes, authentication and workspace/invitation logic, feature specifications/statuses, dependencies, instructions, and skills. Edits are limited to branding components/layouts, welcome branding, document titles/head references, icon assets, and this log. Git status/diff is unavailable because the checkout has no `.git` directory.

This is a branding-only change; no behavior tests were added. Browser checks use desktop Chrome viewport emulation, with fixtures for authenticated screens. Physical devices and live Google sign-in remain outside this verification; no application accounts or normal database records were changed.

## 2026-12-07 — Header app layout

Switched `resources/js/layouts/app-layout.tsx` to the existing starter kit `app-header-layout`. Reused its header and shadcn NavigationMenu, Sheet, avatar, and profile dropdown. The topbar shows the Ipon Natin logo, Workspace and Dashboard links, and the profile menu on the right. Active links use the existing theme tokens and `aria-current`; Workspace stays selected on workspace detail routes. Phones and tablets use the compact mobile sheet, which closes after navigation. The signed-in layout no longer renders the desktop sidebar or its toggle. Removed the header's unused starter search and external shortcuts.

Routes, workspace authorization, invitation handling, the welcome mockup, dependencies, and global theme are unchanged. F1 remains **IN_PROGRESS** pending its existing live verification checklist.

Checks passed:

- `npm.cmd run build`, `npm.cmd run types:check`, and targeted frontend lint/format checks passed. The build retains the existing optional `fontaine` warning.
- `php artisan test --compact tests/Feature/DashboardTest.php tests/Feature/WorkspaceTest.php tests/Feature/WorkspaceInvitationTest.php`: **28 passed, 157 assertions**.
- Production-build browser fixtures for Workspace and Dashboard passed **20 cases** at 320, 390, 768, 1024, and 1440px in light and dark themes. Checked active links, navigation between both routes, mobile-sheet closing, profile actions and dropdown bounds, absence of sidebar/toggle, header overlap, and horizontal overflow. Phone and desktop screenshots were visually reviewed.
- Source hashes confirm that backend routes, workspace/invitation logic, global theme, welcome page, dependencies, instructions, and skills are unchanged. In addition to the intended app layout, header, optional logo label, and log edits, the unused `app-sidebar.tsx` differs from the initial snapshot; it was left intact. Git status/diff remains unavailable because this checkout has no `.git` directory.

Browser checks used isolated fixture responses and desktop viewport emulation; they do not verify real Google sessions or physical devices. No application accounts or normal database records were changed.

[Roadmap](README.md) · [Implemented](implemented.md)

## 2026-12-07 — F1 Google login and partner workspace

Feature ID: **F1 — IN_PROGRESS**. F2–F4 are unchanged. `docs/implemented.md` remains unchanged because live Google verification is incomplete.

Added Laravel Socialite 5.33.0, stateful Google redirect/callback routes, verified-subject identity resolution, and Google sign-in buttons on the existing welcome/login pages. Preserved the welcome mockup and preview. Google identity email is separate from the editable profile email; unverified identities and automatic email-based linking to existing local accounts are refused. Callback success regenerates the session and resumes a valid pending invitation. Credentials are read through `config/services.php`; `.env.example` contains only blank credential placeholders and the callback template. The actual `.env` was not changed.

Added workspace, membership, invitation, and nullable Google-identity migrations; focused actions and Form Requests; a common membership policy; and responsive onboarding, invitation review, member display, and private-link copy/manual-copy fallback. Users belong to one workspace, each workspace is capped at two members, and both members have equal access. Invites bind to a trimmed/lowercased verified Google email, expire after 24 hours, are single-use, and replace previous unused links. Acceptance locks the relevant rows and atomically creates membership and consumes the invite. Routes enforce Google-backed authentication and membership on the server; outsiders cannot read workspace records through direct URLs.

Checks passed:

- `php artisan test --compact` with `$env:F1_MYSQL_CONCURRENCY = '1'`: **67 passed, 2 skipped**. The two skips are existing disabled two-factor tests. OAuth callback tests use Socialite fakes; invalid-state rejection also exercises the real stateful provider without contacting Google.
- Same-invitation and different-invitation races ran in two independent PHP processes against isolated local MySQL test schemas: exactly two members and one consumed invite in each case. Test schemas were dropped afterward; no test data was written to the normal application database.
- After confirming `APP_ENV=local`, MySQL on `127.0.0.1`, and that only the four F1 migrations were pending, applied those exact four migration paths to the local application database. `php artisan migrate:status --no-interaction` reports them in batch 2. No seeders, demo accounts, or unrelated migrations were run.
- Final invitation regression file: `php artisan test --compact tests/Feature/WorkspaceInvitationTest.php` — **17 passed**. Coverage includes email binding, unexpected payload fields, expiry/replay/revocation, capacity, and rollback.
- `npm.cmd run build`, `npm.cmd run types:check`, targeted `vp lint`/`vp fmt`, and `php vendor/bin/phpstan analyse --no-progress --error-format=table` passed. Analysis level remains 7; no ignore/baseline entries were added. The build retains the existing optional `fontaine` warning.
- `php vendor/bin/pint --dirty --format agent` cannot run without Git. Explicit changed PHP files were formatted with `php vendor/bin/pint --format agent` instead. Composer scripts were disabled during installation to preserve Boost instructions and skills; package discovery and autoload generation were run explicitly.
- Headless production-build fixtures: **60 screen/theme/width cases passed** at 320, 390, 768, 1024, and 1440px in light/dark modes. Long names/emails fit without detected clipping or horizontal overflow; shared radii remain 10px. All **10 mocked clipboard success/fallback cases** passed, including manual link selection. Screenshots were visually reviewed. These fixtures do not verify live Google or authenticated server-backed browser flows.
- Composer manifest validation passed. Installation added four packages, with zero existing-package updates/removals. Source preservation review retained unrelated work, AGENTS.md, skills, theme CSS, the F2–F4 specs, and `docs/implemented.md`.

Failed or pending:

- Composer audit reports existing advisories in `spomky-labs/cbor-php`, `spomky-labs/pki-framework`, and `web-auth/webauthn-lib`. Those packages were unchanged; remediation is outside F1. No audit pass or production readiness is claimed.
- Git status/diff is unavailable because the checkout has no `.git` directory; no staging, commit, or publication was performed.
- Live Google sign-in, real two-account invite acceptance, and physical-device behavior remain unverified. Configure an approved Google OAuth origin/client before those checks; the local F1 schema is already migrated. Additional deployment environments still need their migration step. The current plain-HTTP Herd `.test` URL is not a verified Google-compatible redirect origin.

The callback path is `/auth/google/callback`; required Google variables are `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, and `GOOGLE_REDIRECT_URI`, with the existing `APP_URL` kept consistent. Actual callback URLs, Google redirect-origin requirements, invitation/email rules, test commands, and the remaining checklist are documented in the [F1 specification](features/F1-google-login-and-partner-workspace.md). No credentials, provider tokens, or private invitation URLs are included in this log.

## 2026-12-07 — Welcome-page mockup

Feature IDs: welcome UI mockup only. **F1 remains PLANNED**; feature implementation statuses and acceptance checklists are unchanged.

Replaced the starter content in `resources/js/pages/welcome.tsx` on the existing `/` route with the Ipon Natin header, “Budget, gastos, at ipon ninyong dalawa.” headline, and the requested supporting text. The shared shadcn Button links to `#sample-dashboard` using a native same-page anchor. The dashboard preview is explicitly labeled “Sample data” and uses shared Card components, semantic theme tokens, 10px corners, and tabular money values.

All preview content is static: ₱24,850 shared balance, ₱3,200 of ₱8,000 grocery budget used (40%), ₱7,500 of ₱15,000 emergency fund saved (50%), and two compact sample transactions: a −₱1,200 grocery run and a +₱1,500 emergency-fund top-up. Lime is limited to the progress fills, with accessible progress values and labels. The hero and dashboard stack on narrow screens and form two columns from the existing desktop breakpoint. No Google login, partner workspace, account/transaction functionality, or persistence was added.

Checks passed:

- `npm.cmd run build` passed. The existing optional `fontaine` fallback-optimization warning remains; no dependency was installed.
- `npm.cmd run types:check`, `npm.cmd exec -- vp lint resources/js/pages/welcome.tsx`, and `npm.cmd exec -- vp fmt resources/js/pages/welcome.tsx docs/changes.md --check` passed.
- `php artisan route:list --name=home --no-interaction` still resolves `GET|HEAD /` to the existing `home` Inertia route. The live public page returned HTTP 200.
- A fresh headless Chrome profile checked the live `http://ipon-natin.test/` page at **320, 390, 768, 1024, and 1440px**, in light and dark themes: **10 combinations passed** with no detected text clipping, element overlap, horizontal overflow, or runtime exceptions. Phone/tablet/desktop screenshots were visually reviewed. The rendered page has one main column below the desktop breakpoint and two at 1024px and 1440px.
- The rendered values and exactly two transaction rows were present in every case. Progress fills measured 40% and 50%, card corners measured 10px, and money uses tabular numerals. Keyboard Tab showed a visible focus ring; Enter moved focus to the sample dashboard and scrolled the phone viewport where needed.
- Source preservation hashes confirmed only the welcome page and this log changed among the inspected source, route, configuration, instruction, skill, and dependency files. Global CSS, shared components, backend routes, and the F1 plan were preserved. The build also regenerated its standard assets and Wayfinder output.

No behavior tests were added for this static copy/layout mockup. Browser checks used desktop Chrome viewport emulation, not physical devices. Git diff/status checks remain unavailable because this checkout has no `.git` directory.

## 2026-12-07 — Three-color theme and permanent UI rules

Feature IDs: shared UI foundation; F1–F4 implementation statuses are unchanged. This entry supersedes the palette in the earlier global-theme entry below.

Defined exactly three base colors in `resources/css/app.css`: soft gray `#f3f4f6`, charcoal `#1f2937`, and lime `#a3e635`. Existing shadcn semantic tokens now use these colors or opacity mixes. Light surfaces are predominantly soft gray, with charcoal text, icons, and primary buttons; dark surfaces are charcoal with soft gray text and contrasting neutral buttons. Lime remains a small accent for selected controls, checked checkboxes, and progress, always paired with charcoal text. The 80/15/5 split is a design target, not a measured pixel ratio.

Set `--radius` to `10px` and mapped the shared medium, large, and extra-large radius aliases to it, covering inputs, buttons, cards, and dialogs. Kept Instrument Sans, inherited tabular numerals, compact spacing, and responsive layout structure. Removed hard-coded colors from pages, shared components, and the Blade shell; the starter illustration now uses semantic foreground opacity variants. Welcome-page actions reuse the shared button variants. Inertia progress styling lives in global CSS as a solid lime bar with a charcoal boundary and no glow. Error text has an explicit “Error” label, alert errors retain their icon, and the account-deletion notice retains its “Warning” heading.

Added permanent UI rules under `AGENTS.md` → Project Rules: semantic token classes, global-only palette values, solid colors without gradients/glow/glass, restrained lime accents, the 10px shared radius, dark mode, and labeled or icon-marked error/warning states. Each added rule appears once; existing Laravel Boost instructions, code rules, and skill activation requirements remain in place. Skills and dependencies were not changed.

Checks passed:

- `npm.cmd run build` and `npm.cmd run types:check` passed. The build retained the existing optional `fontaine` fallback-optimization warning; no dependency was installed.
- Targeted `npm.cmd exec -- vp lint` passed for the 16 changed application, component, layout, and page TSX files. Formatting checks passed for the changed non-shadcn source files and this log; existing shadcn formatter exclusions were retained.
- Source scans found no raw color literals or nonsemantic palette classes in `resources/js` or `resources/views`. Global CSS contains exactly the three base hex literals. The earlier palette remains only in this historical change log.
- Calculated contrast: charcoal on soft gray **13.34:1**, charcoal on lime **9.74:1**, and muted text on subtle surfaces at least **5.63:1**. Input boundaries are at least **3.91:1** against the surrounding surface; focus tokens are at least **10.57:1** against the tested neutral surfaces.
- Rendered the production-built welcome, login, password recovery/reset, dashboard, profile, security, and appearance screens in a fresh headless Chrome profile with fixture props and HTTP requests blocked. All **64 screen/theme/width combinations** passed at **320, 390, 768, and 1440px** in light and dark modes: no detected horizontal page overflow, clipped controls, label/control overlap, runtime exceptions, or theme mismatch.
- All **16 keyboard-focus checks** passed after transitions settled. Inputs and buttons reported 10px corners; all **8 deletion-dialog checks** reported 10px corners, no horizontal overflow, and bounds inside the viewport. The selected appearance control rendered lime with charcoal text. The progress-style fixture rendered lime with no box shadow and a hidden glow element. Phone, tablet, and desktop screenshots were also visually inspected.

Limits and pending live checks:

- The connected browser runtime had no available browsers. Sandboxed standalone renderers crashed; the isolated headless fixture run succeeded outside the sandbox. This verifies rendered frontend fixtures, not authenticated live application flows or real-device behavior.
- `http://ipon-natin.test/login` still returned **HTTP 500** during this task. Live navigation, form submission, server validation errors, and actual network-driven progress remain unverified. No database, credentials, or environment configuration was changed.
- Existing screens have no financial tables or money displays to exercise. No behavior tests were added for this styling/copy change. Git diff/status checks remain unavailable because this checkout has no `.git` directory.

## 2026-12-07 — Global theme

Feature IDs: shared UI foundation; F1–F4 implementation statuses are unchanged.

Applied the light palette through the existing shadcn semantic tokens in `resources/css/app.css`: background `#F7F7F2`, card `#FFFFFF`, foreground `#202720`, muted foreground `#5E675E`, border `#DCE2D9`, primary `#24543E`, primary foreground `#FFFFFF`, accent `#E8F0E9`, and destructive `#A12626`. Added warning text `#805300` with a lighter dark-theme counterpart. Kept Instrument Sans and enabled inherited tabular numerals for money and other numbers. Reduced the base radius to 8px and retained the dark palette, with brighter focus and destructive colors for readable states. Theme aliases use Tailwind's `@theme inline` so utilities resolve tokens in the active theme.

Shared cards use compact padding, subtle borders, and wrapping footers. Buttons, badges, alerts, appearance controls, and dialog headings accommodate longer labels; dialogs can scroll vertically within the viewport. Focus rings use the semantic ring color without reduced opacity. Error messages, destructive controls, and the account-deletion warning consume semantic colors. Shared authentication and settings layouts use more compact spacing. The Blade shell's initial background matches the theme before styles load. No new broad element selectors, dependencies, page layouts, or financial logic were added.

Checks passed:

- `npm.cmd run build` completed, including generated Wayfinder helpers and production assets. It reported the optional `fontaine` fallback-optimization warning; no dependency was installed.
- `npm.cmd run types:check` passed.
- `npm.cmd exec -- vp lint resources/js/components/appearance-tabs.tsx resources/js/components/delete-user.tsx resources/js/components/input-error.tsx resources/js/layouts/auth/auth-simple-layout.tsx resources/js/layouts/settings/layout.tsx` passed.
- `npm.cmd exec -- vp fmt resources/css/app.css resources/js/components/appearance-tabs.tsx resources/js/components/delete-user.tsx resources/js/components/input-error.tsx resources/js/layouts/auth/auth-simple-layout.tsx resources/js/layouts/settings/layout.tsx --check` passed. Existing formatter exclusions for shadcn UI files were retained.
- Calculated contrast for the changed light text tokens against background, card, and accent surfaces is at least 5.05:1. Changed dark destructive and warning text against dark background, sidebar, and accent surfaces is at least 7.21:1. Primary/destructive button pairs are at least 7.45:1, and focus colors against those surfaces are at least 7.49:1. These are token calculations, not browser-rendered accessibility checks.
- Source inspection found no financial tables or money displays in the existing screens; no table transformation or money formatter was required.

Blocked or pending:

- Phone (320px and 390px), tablet (768px), and desktop (1440px) screen verification in light and dark themes remains pending. The browser runtime reported no available browsers. A request to `http://ipon-natin.test/login` returned HTTP 500 because the existing local database lacks the `sessions` table. No database or environment changes were made.
- Clipped labels, overlapping controls, horizontal overflow, actual keyboard focus, and dialog/mobile navigation geometry could not be verified visually. Recheck welcome, login, password recovery/reset, dashboard, profile (including the deletion dialog), security, and appearance screens once local browser access and the application are working.
- Existing page-specific hard-coded colors in the starter welcome screen and authentication status messages remain outside this shared-theme scope. No claim is made that those pages fully consume the new palette.
- No behavior tests were added for this styling-only change. Git diff/status checks remain unavailable because this checkout has no `.git` directory.

## 2026-11-30 — Documentation setup

Feature IDs: F1, F2, F3, F4.

Created the documentation overview, four feature specifications, verified-completion register, and this change log. Recorded the agreed web stack, later Flutter reuse of the backend and data, build order, dependencies, acceptance criteria, and maintenance rules. No prior project documentation set was found; existing repository content was preserved.

Initial status for F1–F4: **PLANNED**. Source and test inspection found starter email/password authentication and a placeholder dashboard, with no feature-specific Google/workspace, financial transaction, FCM inbox/push, budget, or savings implementation. See the [roadmap evidence](README.md) and individual specifications for source links.

Checks passed:

- All seven requested Markdown files exist.
- Relative Markdown links resolve to existing files or directories.
- F1–F4 statuses agree between the roadmap and specifications; every acceptance checkbox remains unchecked.
- The build order and dependencies agree across the roadmap and specifications.
- Documentation has no trailing whitespace or missing final newlines.
- All writes performed for this task target the seven new documentation files.

Not run or unavailable:

- Application tests, builds, browser checks, Google OAuth, FCM delivery, and live MySQL checks were not run for this documentation-only change. Test sources were inspected; no runtime pass is claimed.
- Git status and diff checks are unavailable because this checkout has no `.git` directory.
- The aggregate before/after preservation snapshot of 262 existing files did not match. Recent timestamps were observed on `.env`, `public/hot`, and `public/fonts-manifest.dev.json`; the aggregate snapshot cannot identify the exact changed files. Whole-checkout preservation could not be confirmed in the active local environment. This task did not edit those files or application source.
- `composer show --direct` could not run because the executable returned access denied. Dependency manifests and installed Composer metadata were inspected instead.

Pending: implementation and acceptance verification for F1–F4; actual OAuth callback and configuration variable names; Firebase setup; implementation decisions identified in the feature specs; and the later Flutter application.

## Future entry requirements

Add a dated entry in YYYY-MM-DD format for each feature change. Include the feature ID, what changed, checks that passed with commands or other evidence, and anything failed, unrun, or pending. Update the feature specification and roadmap in the same change. Add a completion record to [Implemented](implemented.md) only once the acceptance criteria are verified.
