import assert from 'node:assert/strict';
import { test } from 'node:test';
import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import {
    loadReactComponent,
    loadReactModule,
} from '../Fixtures/load-react-component.mjs';
import {
    budgetUsage,
    formatBudgetPercentage,
} from '../../resources/js/components/dashboard/budget-usage.ts';

const GoalList = loadReactComponent('components/dashboard/goal-list');
const SavingsSection = loadReactComponent(
    'components/dashboard/savings-section',
);
const AllocationForm = loadReactComponent(
    'components/dashboard/allocation-form',
);
const DashboardHeader = loadReactComponent('components/dashboard/page-header');
const BudgetList = loadReactComponent('components/dashboard/budget-list');
const TransactionHistory = loadReactComponent(
    'pages/finance/transaction-history',
);
const { TooltipProvider } = loadReactModule('components/ui/tooltip');
const accounts = [
    {
        id: 1,
        nickname: 'Shared',
        provider: 'BPI',
        balance_minor: 1_000_000,
        available_minor: 800_000,
        reserved_minor: 200_000,
    },
    {
        id: 2,
        nickname: 'Daily',
        provider: 'GCash',
        balance_minor: 500_000,
        available_minor: 200_000,
        reserved_minor: 300_000,
    },
];
const goal = {
    id: 1,
    name: 'Emergency fund',
    target_minor: 1_000_000,
    saved_minor: 500_000,
    remaining_minor: 500_000,
    progress_percent: 50,
    allocations: [
        { id: 1, account_id: 1, amount_minor: 200_000 },
        { id: 2, account_id: 2, amount_minor: 300_000 },
    ],
};
const callbacks = {
    onCreate: () => {},
    onEdit: () => {},
    onAllocate: () => {},
};

function render(component, props) {
    return renderToStaticMarkup(
        createElement(TooltipProvider, null, createElement(component, props)),
    );
}

void test('keeps one visible percentage and saved/target copy per goal with accessible pencil and Ipon actions', () => {
    const markup = render(GoalList, { goals: [goal], accounts, ...callbacks });
    const visibleText = markup.replace(/<[^>]*>/g, '');

    assert.match(markup, /<th[^>]*>Goal<\/th>/);
    assert.match(markup, /<th[^>]*>Progress<\/th>/);
    assert.match(markup, /<th[^>]*>Actions<\/th>/);
    assert.equal((visibleText.match(/50%/g) ?? []).length, 1);
    assert.equal(
        (visibleText.match(/₱5,000.00 of ₱10,000.00 saved/g) ?? []).length,
        1,
    );
    assert.match(markup, /width="45" height="50" viewBox="0 0 144 160"/);
    assert.match(markup, /translateY\(50px\)/);
    assert.match(markup, /aria-label="Edit goal Emergency fund"/);
    assert.match(markup, /aria-label="Ipon for Emergency fund"/);
    assert.doesNotMatch(
        visibleText,
        /Remaining|Target reached|Manage allocations|BPI|GCash/,
    );
});

void test('retains all goals and keyboard access when the list has more than three rows', () => {
    const goals = Array.from({ length: 5 }, (_, index) => ({
        ...goal,
        id: index + 1,
        name: `Goal ${index + 1}`,
    }));

    const markup = render(GoalList, { goals, accounts, ...callbacks });

    assert.match(markup, /aria-label="Savings goal rows" tabindex="0"/);
    assert.equal((markup.match(/role="progressbar"/g) ?? []).length, 5);
    assert.match(markup, /aria-label="Ipon for Goal 5"/);
});

void test('preserves the no-goals image and Tara Ipon! action', () => {
    const markup = render(SavingsSection, {
        goals: [],
        accounts,
        saved: 0,
        ...callbacks,
    });

    assert.match(markup, /src="\/savings.png"/);
    assert.match(markup, /No goals yet/);
    assert.match(markup, />Tara Ipon!<\/button>/);
    assert.doesNotMatch(markup, /<table/);
});

for (const { goalCount, saved, amount, countLabel } of [
    { goalCount: 0, saved: 0, amount: '₱0.00', countLabel: 'Across 0 goals' },
    {
        goalCount: 1,
        saved: 500_000,
        amount: '₱5,000.00',
        countLabel: 'Across 1 goal',
    },
    {
        goalCount: 4,
        saved: 6_500_000,
        amount: '₱65,000.00',
        countLabel: 'Across 4 goals',
    },
]) {
    void test(`shows the F4 saved total across ${goalCount} goals`, () => {
        const markup = render(SavingsSection, {
            goals: Array.from({ length: goalCount }, (_, index) => ({
                ...goal,
                id: index + 1,
            })),
            accounts,
            saved,
            ...callbacks,
        });
        const visibleText = markup.replace(/<[^>]*>/g, '');

        assert.ok(visibleText.includes(`${amount} saved`));
        assert.ok(visibleText.includes(countLabel));
    });
}

void test('opens a positive savings movement with a stable operation key Manila time and goal history', () => {
    const markup = render(AllocationForm, {
        workspaceId: 1,
        accounts,
        categories: [],
        nowManila: '2026-12-12T10:30',
        goal,
        onSaved: () => {},
    });

    assert.match(markup, /After saving/);
    assert.match(markup, /name="operation_key"/);
    assert.match(markup, /name="effective_at"/);
    assert.match(markup, /value="2026-12-12T10:30"/);
    assert.match(markup, /min="0.01"/);
    assert.match(markup, /name="amount"/);
    assert.match(markup, />Ipon<\/button>/);
    assert.match(markup, /savings_goal_id=1/);
    assert.doesNotMatch(markup, /Save allocation|replaces the amount/);
});

void test('an empty achieved goal retains completion text while its current jar stays empty', () => {
    const markup = render(GoalList, {
        goals: [
            {
                ...goal,
                saved_minor: 0,
                progress_percent: 0,
                achievement_id: 'achievement-1',
            },
        ],
        accounts,
        ...callbacks,
    });
    assert.match(markup, /Goal reached/);
    assert.match(markup, /₱0.00 of ₱10,000.00 saved/);
    assert.match(markup, /translateY\(100px\)/);
});

void test('savings history displays immutable endpoint labels member time and migration provenance with escaped text', () => {
    const markup = render(TransactionHistory, {
        workspaceId: 1,
        accounts,
        categories: [],
        onEdit: () => {},
        transactions: {
            current_page: 1,
            last_page: 1,
            total: 2,
            prev_page_url: null,
            next_page_url: null,
            data: [
                {
                    id: 1,
                    kind: 'savings_in',
                    account_id: 1,
                    destination_account_id: null,
                    category_id: null,
                    amount_minor: 30000,
                    fee_minor: 0,
                    occurred_on: '2026-12-12',
                    effective_at: '2026-12-12 10:30:00',
                    source: 'Original card',
                    destination: 'Trip',
                    goal_name: 'Trip',
                    creator: '<script>member</script>',
                },
                {
                    id: 2,
                    kind: 'savings_opening',
                    account_id: 1,
                    destination_account_id: null,
                    category_id: null,
                    amount_minor: 30000,
                    fee_minor: 0,
                    occurred_on: '2026-12-12',
                    effective_at: null,
                    source: 'Original card',
                    destination: 'Trip',
                    creator: 'System migration · original member unknown',
                    note: 'Original movements and effective time cannot be reconstructed.',
                },
            ],
        },
    });
    assert.match(markup, /Original card → Trip/);
    assert.match(markup, /2026-12-12 10:30:00 Manila/);
    assert.match(markup, /Migrated opening savings/);
    assert.match(markup, /date only, time unknown/);
    assert.match(markup, /original member unknown/);
    assert.match(markup, /&lt;script&gt;member&lt;\/script&gt;/);
    assert.doesNotMatch(markup, /<script>|>Edit<\/button>/);
});

void test('keeps an accessible month selector and existing month/finance actions without the subtitle', () => {
    const markup = render(DashboardHeader, {
        month: '2026-12',
    });

    assert.match(markup, /<label[^>]*sr-only[^>]*for="dashboard-month"/);
    assert.match(markup, /name="month"/);
    assert.match(markup, /value="2026-12"/);
    assert.match(markup, />View month<\/button>/);
    assert.match(markup, /href="\/finance"/);
    assert.doesNotMatch(markup, /Your shared budget in PHP/);
});

for (const { spent, limit, percentage, fill } of [
    { spent: 0, limit: 1_000_000, percentage: 0, fill: 0 },
    { spent: 700_000, limit: 1_000_000, percentage: 70, fill: 70 },
    { spent: 1_000_000, limit: 1_000_000, percentage: 100, fill: 100 },
    { spent: 1_250_000, limit: 1_000_000, percentage: 125, fill: 100 },
    { spent: 0, limit: 0, percentage: 0, fill: 0 },
    { spent: 100, limit: 0, percentage: null, fill: 100 },
]) {
    void test(`shows truthful usage for ${spent}/${limit} and caps only the progress fill`, () => {
        assert.deepEqual(budgetUsage(spent, limit), { percentage, fill });
    });
}

void test('formats percentage precision without redundant decimal zeroes', () => {
    assert.equal(formatBudgetPercentage(70), '70');
    assert.equal(formatBudgetPercentage(125.5), '125.5');
});

void test('handles spending against a zero budget without an infinite percentage', () => {
    const markup = render(BudgetList, {
        budgets: [
            {
                id: 1,
                category_id: 1,
                limit_minor: 0,
                spent_minor: 100,
                remaining_minor: -100,
                over_minor: 100,
            },
        ],
        categories: [{ id: 1, name: 'Rent', kind: 'expense' }],
        onEdit: () => {},
    });
    const visibleText = markup.replace(/<[^>]*>/g, '');

    assert.match(visibleText, /Percentage unavailable for a zero budget/);
    assert.match(visibleText, /₱1.00 over budget/);
    assert.doesNotMatch(visibleText, /Infinity|NaN/);
});

for (const { spent, remaining, over, usage, status, fill } of [
    {
        spent: 700_000,
        remaining: 300_000,
        over: 0,
        usage: '70%',
        fill: 70,
        status: '₱3,000.00 left',
    },
    {
        spent: 1_000_000,
        remaining: 0,
        over: 0,
        usage: '100%',
        fill: 100,
        status: '₱0.00 left',
    },
    {
        spent: 1_250_000,
        remaining: -250_000,
        over: 250_000,
        usage: '125%',
        fill: 100,
        status: '₱2,500.00 over budget',
    },
]) {
    void test(`shows actual budget usage ${usage} once and reports ${status}`, () => {
        const markup = render(BudgetList, {
            budgets: [
                {
                    id: 1,
                    category_id: 1,
                    limit_minor: 1_000_000,
                    spent_minor: spent,
                    remaining_minor: remaining,
                    over_minor: over,
                },
            ],
            categories: [{ id: 1, name: 'Rent', kind: 'expense' }],
            onEdit: () => {},
        });
        const visibleText = markup.replace(/<[^>]*>/g, '');

        assert.equal(visibleText.split(usage).length - 1, 1);
        assert.ok(visibleText.includes(status));
        assert.match(markup, /aria-label="Edit budget for Rent"/);
        assert.doesNotMatch(visibleText, /Within budget|At the limit/);
        assert.match(
            markup,
            new RegExp(
                `<progress aria-label="Rent budget usage" value="${fill}" max="100"`,
            ),
        );
    });
}
