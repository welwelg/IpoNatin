# Changes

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
