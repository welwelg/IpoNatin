# Implemented

[Roadmap](README.md) · [Changes](changes.md)

## F5 review checkpoint — 2026-12-12 (not completion)

Status: **IN_PROGRESS**. [Specification and per-subfeature evidence](features/F5-savings-transactions-and-goal-lifecycle.md).

Ipon, Bawi, goal purchases, shared/goal history, durable achievements, linked reversals, ledger calculations and the local reservation transition are implemented with automated verification. Actual local total funds reconciled at **PHP 99,000 = PHP 29,000 accounts + PHP 70,000 goals**; backup restore and rollback were rehearsed on isolated data.

No F5 completion is recorded: live browser/reduced-motion acceptance is unavailable, and the backup was taken before financial conversion but already includes the additive schema. The original pre-schema sequencing item cannot be verified retrospectively. All remaining acceptance items are explicit in the F5 checklist. This checkpoint does not change F1/F4 statuses or F2's earlier completion record.

## F2 — Accounts & Transactions

Status: **IMPLEMENTED**. Completion date: **2026-12-08**. [Specification](features/F2-accounts-and-transactions.md).

Delivered manually tracked accounts for all seven providers, income/expense categories, precise balances, atomic two-sided transfers with single-counted fees, creator-preserving edits, and scoped filtered/paginated history. F1's membership policy and Google-session checks protect access. Implementation and regression evidence are linked in the F2 spec and [FinanceTest](../tests/Feature/FinanceTest.php).

The 48 F2 server tests passed again during F4 review. The remaining F2 browser acceptance is **user-reported** on 2026-12-08; it was not independently rerun or observed by the agent, and no device matrix or additional browser-test counts are claimed. F4's new Dashboard and availability UI still require their own visual acceptance.

F1 remains IN_PROGRESS for its separately recorded live checks. F3 remains PLANNED. F4 remains IN_PROGRESS; its completion is not recorded here.

## Initial documentation snapshot (2026-11-30)

No F1–F4 features have been verified as IMPLEMENTED as of 2026-11-30. All four remain PLANNED after inspection of the code, configuration, and test sources. Existing starter authentication, UI components, and dashboard placeholders do not satisfy these feature specifications. Application tests and external integrations were not run for this documentation setup.

When a feature's acceptance criteria are verified, add a completion record with:

- Feature ID and link to its specification.
- Status: IMPLEMENTED.
- Completion date in YYYY-MM-DD format.
- Summary of the delivered behavior.
- Verification evidence: relevant implementation and test paths, executed commands and results, and any required manual or integration checks with their dates and outcomes.

Record incomplete work and checks that remain pending in the feature specification and [Changes](changes.md), keeping the feature IN_PROGRESS until its acceptance criteria are verified. Keep the [roadmap](README.md) status synchronized in the same change.
