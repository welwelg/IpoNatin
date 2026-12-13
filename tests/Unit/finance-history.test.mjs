import { Link } from '@inertiajs/react';
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { Children, createElement, isValidElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import {
    loadControlledComponent,
    loadReactComponent,
} from '../Fixtures/load-react-component.mjs';

const HistoryFilters = loadReactComponent('pages/finance/history-filters');
const TransactionHistory = loadReactComponent(
    'pages/finance/transaction-history',
);
const filters = {
    kind: 'income',
    account_id: '1',
    category_id: '2',
    savings_goal_id: '3',
    from: '2026-12-01',
    to: '2026-12-31',
    month: '2026-12',
};
const filterProps = {
    workspaceId: 1,
    accounts: [],
    categories: [],
    goals: [],
    filters,
    month: '2026-12',
};

function find(node, predicate) {
    if (!isValidElement(node)) {
        return undefined;
    }
    if (predicate(node)) {
        return node;
    }
    return Children.toArray(node.props.children)
        .map((child) => find(child, predicate))
        .find(Boolean);
}

void test('Accounts and transactions links back to the existing Dashboard route through Inertia', () => {
    const render = loadControlledComponent('pages/finance/show');
    const tree = render({
        ...filterProps,
        workspace: { id: 1, name: 'Shared' },
        providers: [],
        transactions: {},
        summary: { month: '2026-12' },
    });
    const link = find(
        tree,
        (node) =>
            node.type === Link && node.props.children === 'Back to Dashboard',
    );
    assert.deepEqual(link.props.href, { url: '/dashboard', method: 'get' });
});

void test('applying filters submits page one to the clean workspace route and Reset drops the filters', () => {
    const form = HistoryFilters({
        ...filterProps,
        filters: { ...filters, page: '2' },
    });
    const markup = renderToStaticMarkup(
        createElement(HistoryFilters, filterProps),
    );
    assert.equal(form.props.action, '/workspaces/1/finance');
    assert.equal(form.props.method, 'get');
    assert.match(markup, /type="hidden" name="page" value="1"/);
    assert.match(markup, /href="\/workspaces\/1\/finance"[^>]*>Reset</);
    assert.deepEqual(
        form.props.transform({
            kind: 'all',
            account_id: 'all',
            page: '1',
            month: '2026-12',
        }),
        { kind: '', account_id: '', page: '1', month: '2026-12' },
    );
});

for (const { current, label, destination, absent } of [
    { current: 1, label: 'Next', destination: 2, absent: 'Previous' },
    { current: 2, label: 'Previous', destination: 1, absent: 'Next' },
]) {
    void test(`history page ${current} renders the existing ${label} control with all filters intact`, () => {
        const query = new URLSearchParams({
            ...filters,
            page: String(destination),
        });
        const url = `/workspaces/1/finance?${query}`;
        const markup = renderToStaticMarkup(
            createElement(TransactionHistory, {
                ...filterProps,
                onEdit() {},
                transactions: {
                    data: [
                        {
                            id: 1,
                            kind: 'income',
                            account_id: 1,
                            destination_account_id: null,
                            category_id: null,
                            fee_category_id: null,
                            amount_minor: 100,
                            fee_minor: 0,
                            occurred_on: '2026-12-08',
                            creator: 'Partner',
                        },
                    ],
                    current_page: current,
                    last_page: 2,
                    total: 16,
                    prev_page_url: current === 2 ? url : null,
                    next_page_url: current === 1 ? url : null,
                },
            }),
        );
        assert.ok(markup.includes(`href="${url.replaceAll('&', '&amp;')}"`));
        assert.ok(markup.includes(`>${label}</a>`));
        assert.ok(!markup.includes(`>${absent}</a>`));
        assert.ok(markup.includes(`Page ${current} of 2`));
        assert.match(markup, /16 transactions/);
        assert.match(markup, /aria-label="Transaction pages"/);
    });
}

void test('empty history retains its explanation and has no pagination links', () => {
    const markup = renderToStaticMarkup(
        createElement(TransactionHistory, {
            ...filterProps,
            onEdit() {},
            transactions: {
                data: [],
                current_page: 1,
                last_page: 1,
                total: 0,
                prev_page_url: null,
                next_page_url: null,
            },
        }),
    );
    assert.match(markup, /No transactions match these filters/);
    assert.match(markup, /Page 1 of 1/);
    assert.match(markup, /0 transactions/);
    assert.doesNotMatch(markup, /href=|>Next<|>Previous</);
});
