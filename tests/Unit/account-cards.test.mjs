import assert from 'node:assert/strict';
import { test } from 'node:test';
import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { loadReactComponent } from '../Fixtures/load-react-component.mjs';

const AccountCard = loadReactComponent('pages/finance/account-card');
const AccountsCarousel = loadReactComponent(
    'components/dashboard/accounts-carousel',
);

function account(id, overrides = {}) {
    return {
        id,
        provider: 'GoTyme',
        nickname: `Shared account ${id}`,
        opening_balance_minor: 0,
        balance_minor: 1_500_000,
        available_minor: 500_000,
        reserved_minor: 1_000_000,
        ...overrides,
    };
}

void test('keeps provider, nickname, tracked, available, reserved amounts and Edit in the full card', () => {
    const markup = renderToStaticMarkup(
        createElement(AccountCard, {
            account: account(1),
            onEdit: () => {},
        }),
    );

    assert.match(markup, />GoTyme</);
    assert.match(markup, />Shared account 1</);
    assert.match(markup, />₱15,000.00</);
    assert.match(markup, /Available to spend: ₱5,000.00/);
    assert.match(markup, /Set aside: ₱10,000.00/);
    assert.match(markup, /aria-label="Edit account Shared account 1"/);
    assert.match(markup, /aria-hidden="true" focusable="false"/);
});

void test('reuses the card for a compact balance summary without edit or reservation details', () => {
    const markup = renderToStaticMarkup(
        createElement(AccountCard, {
            account: account(2, { provider: 'GCash' }),
            compact: true,
        }),
    );

    assert.match(markup, />GCash</);
    assert.match(markup, />Shared account 2</);
    assert.match(markup, />₱15,000.00</);
    assert.doesNotMatch(markup, /Available to spend|Set aside|<button/);
});

void test('preserves negative tracked balances and zero availability without inventing reservations', () => {
    const markup = renderToStaticMarkup(
        createElement(AccountCard, {
            account: account(3, {
                balance_minor: -12_345,
                available_minor: 0,
                reserved_minor: 0,
            }),
            onEdit: () => {},
        }),
    );

    assert.match(markup, />-₱123.45</);
    assert.match(markup, /Available to spend: ₱0.00/);
    assert.doesNotMatch(markup, /Set aside:/);
});

for (const count of [0, 1, 5]) {
    void test(`renders the ${count}-account carousel state with dots only for multiple accounts`, () => {
        const accounts = Array.from({ length: count }, (_, index) =>
            account(index + 1),
        );

        const markup = renderToStaticMarkup(
            createElement(AccountsCarousel, { accounts }),
        );

        assert.match(markup, /aria-roledescription="carousel"/);
        assert.equal((markup.match(/data-slot="card"/g) ?? []).length, count);
        if (count === 0) {
            assert.match(markup, /No accounts yet/);
            assert.match(markup, /href="\/finance"/);
            assert.doesNotMatch(markup, /aria-label="Account cards"/);
        } else {
            assert.match(markup, /tabindex="0" aria-label="Account cards"/);
            assert.match(
                markup,
                new RegExp(`aria-label="Account ${count} of ${count}"`),
            );
        }
        if (count > 1) {
            assert.match(markup, /aria-label="Account pages"/);
            assert.match(markup, /aria-label="Go to account page 1 of 1"/);
            assert.match(markup, /aria-current="page"/);
            assert.match(
                markup,
                /Keyboard: use Left and Right arrows, Home, or End/,
            );
        } else {
            assert.doesNotMatch(markup, /aria-label="Account pages"/);
        }
        assert.doesNotMatch(markup, /aria-label="(?:Previous|Next) accounts"/);
    });
}
