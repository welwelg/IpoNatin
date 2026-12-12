import * as inertia from '@inertiajs/react';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';
import { compileFunction } from 'node:vm';
import * as react from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import ts from 'typescript';
import {
    loadReactComponent,
    loadReactModule,
} from '../Fixtures/load-react-component.mjs';

const SavingsBanknotes = loadReactComponent(
    'components/dashboard/savings-banknotes',
);
const SavingsSection = loadReactComponent(
    'components/dashboard/savings-section',
);
const AllocationForm = loadReactComponent(
    'components/dashboard/allocation-form',
);

function controlledComponent(path) {
    const url = new URL(`../../resources/js/${path}.tsx`, import.meta.url);
    const require = createRequire(url);
    const state = [];
    let cursor = 0;
    const hooks = {
        ...react,
        useState(initial) {
            const index = cursor++;
            if (!(index in state)) {
                state[index] = initial;
            }
            return [
                state[index],
                (next) => {
                    state[index] =
                        typeof next === 'function' ? next(state[index]) : next;
                },
            ];
        },
    };
    const module = { exports: {} };
    const { outputText } = ts.transpileModule(readFileSync(url, 'utf8'), {
        compilerOptions: {
            module: ts.ModuleKind.CommonJS,
            jsx: ts.JsxEmit.ReactJSX,
        },
    });
    compileFunction(outputText, ['require', 'module', 'exports'], {
        filename: fileURLToPath(url),
    })(
        (specifier) => {
            if (specifier === 'react') {
                return hooks;
            }
            if (specifier === '@inertiajs/react') {
                return inertia;
            }
            return specifier.startsWith('@/')
                ? loadReactModule(specifier.slice(2))
                : require(specifier);
        },
        module,
        module.exports,
    );

    return (props) => {
        cursor = 0;
        return module.exports.default(props);
    };
}

function findComponent(node, component) {
    if (!react.isValidElement(node)) {
        return undefined;
    }
    if (node.type === component) {
        return node;
    }
    return react.Children.toArray(node.props.children)
        .map((child) => findComponent(child, component))
        .find(Boolean);
}

test('renders three decorative peso bills in one SVG and stays still initially', () => {
    const markup = renderToStaticMarkup(react.createElement(SavingsBanknotes));

    assert.equal((markup.match(/<svg/g) ?? []).length, 1);
    assert.equal(
        (markup.match(/class="savings-banknote savings-banknote-/g) ?? [])
            .length,
        3,
    );
    assert.match(markup, /aria-hidden="true" focusable="false"/);
    assert.match(markup, /data-celebrate="false"/);
    assert.ok(markup.includes('₱'));
});

test('restarts the bill groups only when the celebration changes', () => {
    const first = SavingsBanknotes({ celebration: 1 });
    const same = SavingsBanknotes({ celebration: 1 });
    const next = SavingsBanknotes({ celebration: 2 });

    assert.equal(first.props.children.props['data-celebrate'], true);
    assert.equal(first.props.children.key, same.props.children.key);
    assert.notEqual(first.props.children.key, next.props.children.key);
});

test('celebrates confirmed new funding and ignores retries withdrawals and purchases', () => {
    const renderDashboard = controlledComponent('pages/dashboard');
    const renderAllocation = controlledComponent(
        'components/dashboard/allocation-form',
    );
    const props = {
        workspace: { id: 1, name: 'Shared savings' },
        accounts: [],
        categories: [],
        month: '2026-12',
        budgets: [],
        goals: [],
        summary: { savings_saved_minor: 500_000 },
        recentTransactions: [],
    };
    const goal = { id: 1, allocations: [] };
    let tree = renderDashboard(props);

    assert.equal(findComponent(tree, SavingsSection).props.celebration, 0);

    for (const { saved, celebration, created, kind } of [
        { saved: 600_000, celebration: 1, created: true, kind: 'savings_in' },
        { saved: 600_000, celebration: 1, created: false, kind: 'savings_in' },
        { saved: 400_000, celebration: 1, created: true, kind: 'savings_out' },
        {
            saved: 300_000,
            celebration: 1,
            created: true,
            kind: 'savings_purchase',
        },
        { saved: 500_000, celebration: 2, created: true, kind: 'savings_in' },
    ]) {
        findComponent(tree, SavingsSection).props.onAllocate(goal);
        tree = renderDashboard(props);
        const allocation = findComponent(tree, AllocationForm);
        const form = renderAllocation(allocation.props);

        form.props.onSuccess({
            props: { summary: { savings_saved_minor: saved } },
            flash: { savings: { created, kind, achievement: null } },
        });
        props.summary = { savings_saved_minor: saved };
        tree = renderDashboard(props);

        assert.equal(
            findComponent(tree, SavingsSection).props.celebration,
            celebration,
        );
        assert.equal(findComponent(tree, AllocationForm), undefined);
        tree = renderDashboard(props);
        assert.equal(
            findComponent(tree, SavingsSection).props.celebration,
            celebration,
        );
    }
});

test('keeps bills still on prop refresh and cancelled dialogs', () => {
    const renderDashboard = controlledComponent('pages/dashboard');
    const props = {
        workspace: { id: 1, name: 'Shared savings' },
        accounts: [],
        categories: [],
        month: '2026-12',
        budgets: [],
        goals: [],
        summary: { savings_saved_minor: 500_000 },
        recentTransactions: [],
    };
    let tree = renderDashboard(props);
    props.summary = { savings_saved_minor: 600_000 };
    tree = renderDashboard(props);
    assert.equal(findComponent(tree, SavingsSection).props.celebration, 0);

    findComponent(tree, SavingsSection).props.onAllocate({
        id: 1,
        allocations: [],
    });
    tree = renderDashboard(props);
    const { Dialog } = loadReactModule('components/ui/dialog');
    findComponent(tree, Dialog).props.onOpenChange(false);
    tree = renderDashboard(props);

    assert.equal(findComponent(tree, AllocationForm), undefined);
    assert.equal(findComponent(tree, SavingsSection).props.celebration, 0);
});

void test('a new achievement is announced once while a retry and remount retain only static goal state', () => {
    const renderDashboard = controlledComponent('pages/dashboard');
    const props = {
        workspace: { id: 1, name: 'Shared savings', savings_version: 2 },
        accounts: [],
        categories: [],
        month: '2026-12',
        budgets: [],
        goals: [],
        summary: { savings_saved_minor: 0 },
        recentTransactions: [],
    };
    let tree = renderDashboard(props);
    findComponent(tree, SavingsSection).props.onAllocate({
        id: 1,
        allocations: [],
    });
    tree = renderDashboard(props);
    findComponent(tree, AllocationForm).props.onSaved({
        flash: {
            savings: {
                created: true,
                kind: 'savings_in',
                achievement: 'achievement-1',
            },
        },
    });
    tree = renderDashboard(props);
    const announcement = findComponent(tree, 'p');
    assert.equal(announcement.props.role, 'status');
    assert.match(announcement.key, /achievement-1$/);
    findComponent(tree, SavingsSection).props.onAllocate({
        id: 1,
        allocations: [],
    });
    tree = renderDashboard(props);
    findComponent(tree, AllocationForm).props.onSaved({
        flash: {
            savings: { created: false, kind: 'savings_in', achievement: null },
        },
    });
    tree = renderDashboard(props);
    assert.equal(findComponent(tree, SavingsSection).props.celebration, 1);
    assert.equal(findComponent(tree, 'p').key, announcement.key);
    const remount = controlledComponent('pages/dashboard');
    assert.doesNotMatch(
        findComponent(remount(props), 'p').props.className,
        /goal-reached/,
    );
});
