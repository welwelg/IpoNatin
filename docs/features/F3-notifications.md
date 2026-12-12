# F3 — Notifications

Status: PLANNED

[Roadmap](../README.md) · [Implemented](../implemented.md) · [Changes](../changes.md)

## Goal

Keep the other partner informed of successfully saved financial activity through a private in-app inbox and optional device push notifications.

## Scope

- An in-app notification bell with inbox entries and unread/read state.
- Firebase Cloud Messaging push notifications to each enabled device belonging to the other workspace member.
- One recipient inbox entry per transaction, with retry handling that prevents duplicate inbox entries.
- Generic lock-screen content and authenticated, membership-protected transaction destinations.
- Committed F5 Savings In, Savings Out, and Savings Purchase events, with goal-achievement context where applicable. F3 delivery is planned after F5; migration/conversion records must not generate retrospective user alerts.

## Workflow

1. A member successfully saves an expense, income, or transfer through F2, or Savings In, Savings Out, or Savings Purchase through F5. Notification work begins only after the financial operation commits; rejected, rolled-back, or migration-generated operations do not trigger user alerts.
2. The backend identifies the other workspace member. If no partner has joined, there is no partner recipient; the creator receives no self-alert.
3. Create one inbox entry for that transaction and recipient. Reprocessing the event or retrying delivery reuses that identity instead of creating another entry. A transfer's two balance effects and fee do not create separate transaction alerts. A savings movement's account/goal postings likewise produce one logical alert. A purchase is one savings transaction/expense, not two alerts. Goal reached context may accompany that entry without duplicating it.
4. Deliver a generic FCM push to each enabled device for the recipient. Push permission denial or a delivery failure must not remove the inbox entry or roll back the saved transaction. Retry failed delivery without recreating the inbox entry.
5. The recipient opens the bell or push alert. Require sign-in and current workspace membership before showing the transaction; an identifier in a push payload does not authorize access.
6. The recipient can read the entry and see its read state reflected in the bell.

## Privacy and delivery rules

Use generic text such as “New activity in your shared workspace.” Lock-screen titles and bodies must not expose amounts, account labels, goal names or completion details, categories, notes, or partner identities. Fetch transaction details only after authorization.

Device registration and enabled state belong to the signed-in recipient. Unauthorized users must not read another user's inbox or register a device for another user. Dispatch must respect current recipient membership and device enablement. Invalid or disabled devices must not block delivery to other enabled devices.

One inbox entry per transaction and recipient is the deduplication contract. It does not guarantee that an external push provider will display a push exactly once. Decide how transaction edits affect an existing entry during implementation; edits must never create a second entry for the same transaction and recipient.

## Dependencies

[F2 — Accounts & Transactions](F2-accounts-and-transactions.md) supplies committed transactions, creators, and transaction destinations. [F1 — Google Login & Partner Workspace](F1-google-login-and-partner-workspace.md) supplies authentication and membership. [F5 — Savings Transactions & Goal Lifecycle](F5-savings-transactions-and-goal-lifecycle.md), depending on F4's goals/budgets and migration plan, supplies committed savings movement identities, responsible members, goal destinations, and durable achievement context. **Plan F3 after F5** so these events share the notification contract from the start; F5 financial correctness must not depend on FCM or inbox delivery.

Delivery also requires an FCM integration, enabled-device management, persistent inbox storage, and retry handling. Decide how any standalone achievement notice would be identified/deduplicated before implementing it; do not weaken the existing one-entry-per-transaction/recipient rule or replay migration history. Document actual Firebase configuration variable names and non-secret setup requirements when implemented; never include credentials or device tokens. F3 remains **PLANNED**; no notification functionality is delivered by this documentation change.

## Acceptance criteria

- [ ] The bell shows the recipient's transaction inbox and unread/read state.
- [ ] Each successfully committed expense, income, and transfer generates one inbox entry for the other workspace member, with no self-alert.
- [ ] Each successfully committed Savings In, Savings Out, and Savings Purchase generates one inbox entry for the other workspace member using the F5 transaction identity; goal context and responsible-member attribution are resolved only after authorization.
- [ ] Account/goal postings and a purchase's expense reporting do not duplicate alerts. Goal reached context does not replay an achievement or create a second entry for the same transaction/recipient.
- [ ] Rejected savings writes, financial rollbacks, idempotent submission retries, and F4-to-F5 migration records produce no additional user alerts; notification failures never roll back or duplicate F5 balances/purchases.
- [ ] A transfer and its fee produce one logical transaction alert; failed or rolled-back saves generate no alert.
- [ ] Event replay, job retries, and concurrent processing do not create duplicate inbox entries for the same transaction and recipient.
- [ ] FCM sends a generic push to each enabled recipient device, skipping disabled devices and handling invalid registrations without blocking the others.
- [ ] Push denial or failure leaves the saved transaction and inbox entry intact; delivery retries do not recreate the entry.
- [ ] Lock-screen titles and bodies contain no financial details or identifying partner information.
- [ ] Opening either an inbox or push link requires sign-in and current membership; guests, outsiders, and former members cannot view the transaction.
- [ ] Inbox and device endpoints prevent access to another user's entries or device registrations.
- [ ] Notification tests cover recipient selection, no partner, commit/rollback, deduplication, device delivery failures, privacy, and authorization; actual FCM delivery is verified on enabled devices before completion.

## Initial evidence

The [User model](../../app/Models/User.php) uses the framework's notification trait, and [password reset tests](../../tests/Feature/Auth/PasswordResetTest.php) exercise password reset notifications. Neither implements transaction alerts. No transaction inbox, enabled-device management, FCM configuration, or corresponding feature tests were found in [application source](../../app/), [service configuration](../../config/services.php), [dependencies](../../package.json), or [tests](../../tests/). No F3 acceptance criteria have been verified.
