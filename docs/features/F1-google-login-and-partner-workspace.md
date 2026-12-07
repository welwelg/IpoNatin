# F1 — Google Login & Partner Workspace

Status: IN_PROGRESS

[Roadmap](../README.md) · [Implemented](../implemented.md) · [Changes](../changes.md)

## Goal

Let each partner use their own Google login to access one shared workspace with equal permissions and private records.

## Scope

- Continue with Google through Laravel Socialite.
- Create a workspace and invite one partner through a private, expiring, single-use link bound to that partner's verified Google email.
- Enforce a maximum of two members per workspace on the server, including concurrent invite acceptance.
- Authorize shared record access through membership. Workspace creation does not confer greater access than the partner receives.

## Workflow

1. A user selects Continue with Google and completes Google's sign-in flow through Socialite.
2. The backend establishes the user's identity and verified Google email. Cancellation or an invalid callback must not grant access.
3. The signed-in user creates a workspace, becomes its first member, and enters their intended partner's email to generate a private invitation link.
4. The partner opens the link, signs in through their own Google account if needed, and accepts it. The server verifies the invitation, expiry, unused state, verified Google email match, and available member slot.
5. Membership creation and invitation consumption succeed together. Concurrent requests must not reuse an invitation or admit a third member; failed acceptance must leave membership unchanged.
6. Both members access the same workspace records with equal permissions. Every protected read and write checks workspace membership, including direct record URLs and later notification links.

## Dependencies

No feature prerequisite. Laravel Socialite 5.33.0 is installed with the Google, workspace, invitation, and authorization implementation below. Live Google configuration and acceptance verification remain required; package installation and mocked callbacks alone do not complete F1.

## OAuth configuration record

Implemented routes:

- Start: `GET /auth/google/redirect` (`google.redirect`).
- Callback: `GET /auth/google/callback` (`google.callback`).
- The current Herd application callback route is `http://ipon-natin.test/auth/google/callback`. This is an application URL, **not a verified Google-compatible redirect origin**. No deployed production hostname has been supplied or verified.

Required environment variables, read only through [service configuration](../../config/services.php):

| Variable               | Purpose                                                                     |
| ---------------------- | --------------------------------------------------------------------------- |
| `GOOGLE_CLIENT_ID`     | Google OAuth web application's client ID                                    |
| `GOOGLE_CLIENT_SECRET` | Server-side client secret; never expose through `VITE_*`                    |
| `GOOGLE_REDIRECT_URI`  | Exact authorized callback URL, ending in `/auth/google/callback`            |
| `APP_URL`              | Existing application origin, also used to generate private invitation links |

[`.env.example`](../../.env.example) contains blank credential placeholders and a callback derived from `APP_URL`. The real `.env` and credentials were not changed. Missing configuration produces a clear sign-in error rather than attempting OAuth.

Before live testing:

1. Install the locked PHP dependencies and apply the new migrations to each target environment with `php artisan migrate --no-interaction`. The four F1 migrations have been applied to this verified local Herd/MySQL application; no seeders or demo accounts were created. Other deployment environments still require their normal migration step.
2. Configure a Google OAuth **Web application** client and its consent/test-user settings. Register the exact callback origin and path used by the browser; set the variables above in the server environment.
3. Use a Google-approved HTTPS origin or a correctly routed localhost origin for this application. Plain HTTP on `ipon-natin.test` does not meet Google's web redirect requirements. A localhost example is `http://localhost/auth/google/callback`, **only if that origin is configured to serve this Herd site**. No server or domain routing was changed here. See [Google's redirect URI validation rules](https://developers.google.com/identity/protocols/oauth2/web-server#uri-validation).
4. Keep `APP_URL`, the browser's origin, session cookies, and `GOOGLE_REDIRECT_URI` consistent. Refresh cached configuration through the normal deployment process after setting the variables.

OAuth uses Socialite's stateful redirect and callback, requests the Google identity/email scopes, checks `email_verified === true`, and regenerates the application session after login. Google subject IDs identify repeat users; access/refresh tokens are not persisted. Accounts are **not automatically linked by email** to existing local accounts. Such collisions are rejected rather than silently granting an existing password-based account access.

## Workspace and invitation rules

- A user belongs to at most one workspace, enforced by a unique membership constraint. Workspaces have no owner/admin role; the creator is simply the first member.
- Workspace routes require an authenticated, verified Google identity and the matching Google-authenticated session marker. The legacy password login remains available for existing personal authentication/settings, but cannot substitute for Google sign-in to workspace routes.
- Both members use the same [workspace policy](../../app/Policies/WorkspacePolicy.php). Direct requests from outsiders receive 404 for workspace records. Pending invite details disclose the workspace name only after the invited Google identity has been established.
- An invite is bound to the Google-verified email, stored separately from the editable profile email. Comparison trims whitespace and lowercases both addresses; dots and `+` aliases are not removed or treated as equivalent.
- Invites expire **24 hours** after creation. At `expires_at` itself they are expired. A new link revokes previous unused links for that workspace. A full workspace cannot issue another invite; either partner can invite when one slot is available.
- Links contain 256-bit random tokens. The invitation table stores only their SHA-256 hashes. The current invite token is retained in the server session for OAuth resumption; a newly issued link is flashed once to the creating member for copying. Refreshing the page does not recover its raw token; a member can generate a replacement.
- Viewing a link never accepts it. Acceptance is a CSRF-protected POST, checks the verified Google email again, and atomically adds membership and consumes the invitation. Invalid links return 404; expired, revoked, or used links return 410; a mismatched verified email is refused. Failed requests do not add membership or consume an available invitation.
- Acceptance locks the workspace, accepting user, and invitation in a transaction and performs a locked membership-capacity read. Creation also locks the user to prevent simultaneous creation of multiple memberships. MySQL process tests cover both the same invitation and different invitations competing for the last slot.
- A valid pending link is resumed after Google login. An invitation that expires while login is underway is cleared from the resume state so it cannot trap subsequent sign-ins.
- Onboarding, invitation review, member display, and copy/manual-copy fallback use the existing shadcn components, semantic colors, and shared radii. The welcome mockup, preview anchor, and static sample amounts remain present.

## Acceptance criteria

The checked items below have automated evidence. They do not claim a live Google consent/callback or a live two-account browser session.

- [x] Continue with Google uses Laravel Socialite and establishes a session for the correct Google identity; repeat sign-in resolves to that same user. Verified with mocked Socialite identities; live verification is pending.
- [x] Cancelled, invalid, or unverified Google sign-in cannot grant workspace access.
- [x] A signed-in user can create a workspace and generate a private invitation bound to the intended partner's verified Google email.
- [x] The intended partner can accept a valid link using their own Google login; a different or unverified email cannot accept it. Verified with mocked Google login and HTTP acceptance tests.
- [x] Expired, invalid, and already-used invitations are rejected without membership changes; expiry behavior is tested against the documented lifetime.
- [x] Acceptance consumes the invitation and adds membership as one operation; failure leaves no partial membership change.
- [x] Server enforcement prevents more than two members, including simultaneous acceptance of the same invitation or different invitations for the last slot. Verified against isolated MySQL databases.
- [x] Both partners have equal workspace access, and unauthenticated users and non-members cannot read or modify its records through direct requests.
- [x] The implemented OAuth callback URL, configuration variable names, and non-secret setup requirements are documented here without credentials.
- [ ] Relevant authentication, invitation, membership, and isolation tests pass; Google sign-in is verified in a configured environment, with evidence recorded before completion.

## Verification record — 2026-12-07

- [Google callback tests](../../tests/Feature/GoogleAuthTest.php): Socialite fakes for verified/unverified identities, repeat identity, local-account collision rejection, cancellation/provider errors, pending invitation resumption and expiry, plus a real-provider invalid-state rejection without a Google network call.
- [Workspace tests](../../tests/Feature/WorkspaceTest.php) and [invitation tests](../../tests/Feature/WorkspaceInvitationTest.php): creation, validation, one-workspace membership, email binding, expiry boundary, revocation, replay, full-capacity rejection, rollback, equal member permissions, and outsider isolation.
- [Concurrency tests](../../tests/Feature/WorkspaceConcurrencyTest.php): two independent PHP processes accept simultaneously against newly created local MySQL schemas named `ipon_natin_f1_test_*`. Test schemas are dropped afterward. The normal application database is not used for these writes. Both same-link and different-link races leave exactly two members and one consumed invitation.
- Full suite with MySQL concurrency enabled: **67 passed, 2 skipped**. The skips are the existing disabled two-factor feature tests, not the F1 concurrency tests. The final invitation regression file also passed independently: **17 tests**.
- Local migration verification: Herd reported `APP_ENV=local`, MySQL on `127.0.0.1`, and only four F1 migrations pending. Those exact four paths were migrated without seeders; `php artisan migrate:status --no-interaction` now lists all four in batch 2. No unrelated migration or application records were created by the migration step.
- `npm.cmd run build`, `npm.cmd run types:check`, targeted frontend lint/formatting, and PHPStan at the unchanged configured level 7 passed. Pint's `--dirty` mode is unavailable without Git; explicit changed PHP files were formatted instead.
- Headless production-build fixtures checked six welcome/onboarding/invitation/member/capacity states at 320, 390, 768, 1024, and 1440px in both themes: **60 cases passed**. Long workspace names and emails fit, shared corners remain 10px, and all **10 copy success/fallback cases** passed without writing to the system clipboard. These are isolated frontend fixtures, not live OAuth or live server-backed onboarding.
- Composer manifest validation passed. The read-only dependency audit reported existing advisories in `spomky-labs/cbor-php`, `spomky-labs/pki-framework`, and `web-auth/webauthn-lib`. Those versions were unchanged; the dependency operation added Socialite and three transitive packages with zero existing-package updates/removals. Remediation of the existing advisories is outside F1 and remains pending.
- Git status/diff is unavailable because this checkout has no `.git` directory. Source hashes were used for preservation review. Agent instructions, skills, theme tokens, unrelated feature specs, and `docs/implemented.md` were preserved.

To reproduce the isolated MySQL cases in PowerShell, set `$env:F1_MYSQL_CONCURRENCY = '1'` and run `php artisan test --compact tests/Feature/WorkspaceConcurrencyTest.php`. The configured local MySQL user needs permission to create/drop the temporary test schemas; the tests refuse non-local hosts. Without that opt-in, these two cases are explicitly skipped.

## Remaining checks before completion

- Configure a Google-approved callback origin and OAuth client. Apply migrations in any additional deployment environment; the local F1 schema is already migrated.
- Verify real Google consent, callback, repeat sign-in, cancellation, and session establishment for two real test accounts. No live Google sign-in is claimed by this task.
- In separate browser sessions, create a workspace, copy/share its private link, resume it after Google login, and accept using the intended partner account. Verify both accounts see the same workspace and a third account is refused. Keep invite URLs, credentials, and provider tokens out of the evidence log.
- Recheck expiry/replay and clipboard behavior in the configured live environment, including its actual HTTPS/browser permissions. Physical-device behavior remains unverified.
- Resolve or separately assess the existing dependency-audit findings before a production readiness decision.

F1 remains **IN_PROGRESS**. Do not add a completion record to [Implemented](../implemented.md) until the live checks have supporting evidence.

## Initial evidence — 2026-11-30 (historical)

At the initial review, the login page and authentication tests covered only email/password authentication; the User model, routes, and migrations had no workspace or invitation implementation, and dependencies/service configuration had no Socialite integration. That historical snapshot is superseded by the implementation and verification record above.
