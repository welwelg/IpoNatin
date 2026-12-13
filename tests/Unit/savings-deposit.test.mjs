import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { Children, createElement, isValidElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import {
    loadControlledComponent,
    loadReactComponent,
    loadReactModule,
} from '../Fixtures/load-react-component.mjs';

const { depositPreview } = loadReactModule(
    'components/dashboard/savings-deposit',
);
const AccountOptions = loadReactComponent(
    'components/dashboard/savings-account-options',
);
const Jar = loadReactComponent('components/dashboard/savings-jar-progress');
const Ring = loadReactComponent('components/dashboard/savings-progress-ring');
const Options = loadReactComponent(
    'components/dashboard/savings-movement-options',
);
const { RadioGroup } = loadReactModule('components/ui/radio-group');
const { Button } = loadReactModule('components/ui/button');
const { Input } = loadReactModule('components/ui/input');
const accounts = [
    {
        id: 1,
        provider: 'MariBank',
        nickname: 'Wel Wel',
        balance_minor: 6_800_000,
        available_minor: 6_800_000,
    },
    {
        id: 2,
        provider: 'GCash',
        nickname: 'Lara',
        balance_minor: 1_100_000,
        available_minor: 1_100_000,
    },
];
const goal = {
    id: 1,
    name: 'Thailand',
    saved_minor: 1_500_000,
    target_minor: 3_000_000,
    progress_percent: 50,
};
const props = {
    workspaceId: 1,
    accounts,
    categories: [],
    goal,
    nowManila: '2026-12-13T10:30',
    onSaved() {},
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
const component = (node, type) => find(node, (item) => item.type === type);
const field = (node, name) => find(node, (item) => item.props.name === name);
const body = (form, errors = {}, processing = false) =>
    form.props.children({ errors, processing });
const submit = (node) =>
    find(node, (item) => item.type === Button && item.props.type === 'submit');

void test('previews additional savings in integer centavos and permits spending the exact available balance', () => {
    assert.deepEqual(depositPreview('2000.01', accounts[0], goal.saved_minor), {
        error: null,
        remaining: 6_599_999,
        saved: 1_700_001,
    });
    assert.deepEqual(depositPreview('68000', accounts[0], goal.saved_minor), {
        error: null,
        remaining: 0,
        saved: 8_300_000,
    });
    assert.deepEqual(depositPreview('0.29', accounts[0], goal.saved_minor), {
        error: null,
        remaining: 6_799_971,
        saved: 1_500_029,
    });
});

for (const [amount, message] of [
    ['', /Enter an additional deposit/],
    ['0', /positive amount/],
    ['-1', /positive amount/],
    ['1.001', /two decimal places/],
    ['1e2', /positive amount/],
    ['NaN', /positive amount/],
    ['1000000000', /positive amount/],
    ['68000.01', /insufficient funds/],
]) {
    void test(`withholds the preview for invalid or unavailable deposit ${JSON.stringify(amount)}`, () => {
        const preview = depositPreview(amount, accounts[0], goal.saved_minor);
        assert.match(preview.error, message);
        assert.equal(preview.saved, null);
        assert.equal(preview.remaining, null);
    });
}

void test('uses account availability for validation and tracked balance for the remaining-balance preview', () => {
    const account = { ...accounts[0], available_minor: 100 };
    assert.match(
        depositPreview('1.01', account, 0).error,
        /insufficient funds/,
    );
    assert.deepEqual(depositPreview('1', account, 0), {
        error: null,
        remaining: 6_799_900,
        saved: 100,
    });
    assert.match(
        depositPreview('1', undefined, 0).error,
        /Select a source account/,
    );
});

for (const count of [0, 1, 3, 8]) {
    void test(`renders ${count} accessible source accounts without dropping options`, () => {
        const items = Array.from({ length: count }, (_, index) => ({
            ...accounts[0],
            id: index + 1,
            nickname: `Partner ${index + 1}`,
        }));
        const markup = renderToStaticMarkup(
            createElement(AccountOptions, {
                accounts: items,
                value: '1',
                onValueChange() {},
                disabled: false,
            }),
        );
        assert.equal((markup.match(/role="radio"/g) ?? []).length, count);
        if (count === 0) {
            assert.match(markup, /Add an account/);
            return;
        }
        assert.match(markup, /role="radiogroup"/);
        assert.match(markup, /aria-orientation="vertical"/);
        assert.match(markup, /max-h-42/);
        assert.doesNotMatch(markup, /class="[^"]*\sh-42[\s"]/);
        assert.match(markup, /touch-pan-y/);
        assert.match(markup, /overflow-y-auto/);
        assert.match(markup, /MariBank · Partner/);
        assert.match(markup, /₱68,000.00/);
    });
}

void test('keeps a focused radio row visible using nearest scrolling', () => {
    const tree = AccountOptions({
        accounts,
        value: '1',
        onValueChange() {},
        disabled: false,
    });
    const group = component(tree, RadioGroup);
    let scrollOptions;
    group.props.onFocusCapture({
        target: {
            getAttribute: () => 'radio',
            closest: (selector) => {
                assert.equal(selector, 'label');
                return {
                    scrollIntoView: (options) => {
                        scrollOptions = options;
                    },
                };
            },
        },
    });
    assert.deepEqual(scrollOptions, { block: 'nearest', inline: 'nearest' });
});

void test('source selection updates the preview and invalid amounts disable Ipon', () => {
    const render = loadControlledComponent(
        'components/dashboard/allocation-form',
    );
    let form = render(props);
    assert.equal(submit(body(form)).props.disabled, true);
    component(body(form), Input).props.onChange({ target: { value: '2000' } });
    form = render(props);
    let markup = renderToStaticMarkup(body(form));
    assert.match(markup, /₱66,000.00/);
    assert.match(markup, /₱17,000.00/);
    component(body(form), AccountOptions).props.onValueChange('2');
    form = render(props);
    markup = renderToStaticMarkup(body(form));
    assert.match(markup, /GCash · Lara remaining/);
    assert.match(markup, /₱9,000.00/);
    component(body(form), Input).props.onChange({
        target: { value: '11000.01' },
    });
    form = render(props);
    assert.equal(submit(body(form)).props.disabled, true);
    assert.match(renderToStaticMarkup(body(form)), /insufficient funds/);
    assert.equal(form.props.onBefore(), false);
});

void test('failed saves retain the amount and retry key without a celebration and duplicate submits are blocked', () => {
    const render = loadControlledComponent(
        'components/dashboard/allocation-form',
    );
    let form = render(props);
    component(body(form), Input).props.onChange({ target: { value: '2000' } });
    form = render(props);
    const key = field(body(form), 'operation_key').props.value;
    assert.equal(form.props.onBefore(), undefined);
    assert.equal(form.props.onBefore(), false);
    assert.equal(form.props.disableWhileProcessing, true);
    assert.equal(submit(body(form, {}, true)).props.disabled, true);
    form.props.onFinish();
    form = render(props);
    const failed = body(form, {
        amount: 'The source account has insufficient funds.',
    });
    assert.match(
        renderToStaticMarkup(failed),
        /The source account has insufficient funds/,
    );
    assert.equal(field(failed, 'operation_key').props.value, key);
    assert.equal(field(failed, 'amount').props.value, '2000');
    assert.equal(component(failed, Jar).props.celebration, 0);
    assert.equal(form.props.onBefore(), undefined);
    form.props.onFinish();
});

void test('network failures retain deposit details and allow an idempotent retry without playing the coin', () => {
    const render = loadControlledComponent(
        'components/dashboard/allocation-form',
    );
    let form = render(props);
    component(body(form), Input).props.onChange({ target: { value: '2000' } });
    form = render(props);
    const key = field(body(form), 'operation_key').props.value;
    form.props.onBefore();
    assert.equal(form.props.onNetworkError(), false);
    form.props.onFinish();
    form = render(props);
    assert.match(
        renderToStaticMarkup(body(form)),
        /Could not confirm the save/,
    );
    assert.equal(field(body(form), 'operation_key').props.value, key);
    assert.equal(field(body(form), 'amount').props.value, '2000');
    assert.equal(component(body(form), Jar).props.celebration, 0);
    assert.equal(form.props.onBefore(), undefined);
    form.props.onFinish();
});

void test('keeps the active goal current after server props refresh and prevents dismissal while saving', () => {
    const render = loadControlledComponent('pages/dashboard');
    const AllocationForm = loadReactComponent(
        'components/dashboard/allocation-form',
    );
    const SavingsSection = loadReactComponent(
        'components/dashboard/savings-section',
    );
    const { Dialog, DialogContent } = loadReactModule('components/ui/dialog');
    const local = {
        ...props,
        workspace: { id: 1, name: 'Shared', savings_version: 2 },
        goals: [goal],
        summary: { savings_saved_minor: goal.saved_minor },
        recentTransactions: [],
        budgets: [],
        month: '2026-12',
    };
    component(render(local), SavingsSection).props.onAllocate(goal);
    let tree = render(local);
    component(tree, AllocationForm).props.onProcessingChange(true);
    tree = render(local);
    component(tree, Dialog).props.onOpenChange(false);
    let prevented = false;
    component(tree, DialogContent).props.onEscapeKeyDown({
        preventDefault: () => {
            prevented = true;
        },
    });
    assert.equal(prevented, true);
    assert.ok(component(render(local), AllocationForm));
    component(tree, AllocationForm).props.onSaved({
        flash: { savings: { created: true, kind: 'savings_in' } },
    });
    local.goals = [{ ...goal, saved_minor: 1_700_000, progress_percent: 56 }];
    local.summary = { savings_saved_minor: 1_700_000 };
    tree = render(local);
    assert.equal(
        component(tree, AllocationForm).props.goal.saved_minor,
        1_700_000,
    );
    assert.equal(component(tree, SavingsSection).props.saved, 1_700_000);
    component(tree, AllocationForm).props.onProcessingChange(false);
    tree = render(local);
    component(tree, Dialog).props.onOpenChange(false);
    assert.equal(component(render(local), AllocationForm), undefined);
});

void test('a successful deposit resets the amount and key and displays refreshed balances with one coin drop', () => {
    const render = loadControlledComponent(
        'components/dashboard/allocation-form',
    );
    let saved;
    const local = {
        ...props,
        onSaved: (page) => {
            saved = page;
        },
    };
    let form = render(local);
    component(body(form), Input).props.onChange({ target: { value: '2000' } });
    form = render(local);
    const key = field(body(form), 'operation_key').props.value;
    const page = { flash: { savings: { created: true, kind: 'savings_in' } } };
    form.props.onBefore();
    form.props.onSuccess(page);
    form.props.onFinish();
    local.goal = { ...goal, saved_minor: 1_700_000, progress_percent: 56 };
    local.accounts = [
        {
            ...accounts[0],
            balance_minor: 6_600_000,
            available_minor: 6_600_000,
        },
        accounts[1],
    ];
    form = render(local);
    const updated = body(form);
    assert.equal(saved, page);
    assert.notEqual(field(updated, 'operation_key').props.value, key);
    assert.equal(field(updated, 'amount').props.value, '');
    assert.equal(component(updated, Jar).props.celebration, 1);
    assert.equal(component(updated, Ring).props.goal.saved_minor, 1_700_000);
    const markup = renderToStaticMarkup(updated);
    assert.match(markup, /Savings updated/);
    assert.match(markup, /₱66,000.00/);
    assert.match(markup, /₱17,000.00/);
    assert.match(markup, /savings-deposit-coin/);
    assert.equal(component(body(render(local)), Jar).props.celebration, 1);
});

void test('retries withdrawals and purchases never trigger a deposit coin and cancel calls the supplied handler', () => {
    for (const result of [
        { created: false, kind: 'savings_in' },
        { created: true, kind: 'savings_out' },
        { created: true, kind: 'savings_purchase' },
    ]) {
        const render = loadControlledComponent(
            'components/dashboard/allocation-form',
        );
        let cancelled = false;
        const local = {
            ...props,
            onCancel: () => {
                cancelled = true;
            },
        };
        render(local).props.onSuccess({ flash: { savings: result } });
        const updated = body(render(local));
        assert.equal(component(updated, Jar).props.celebration, 0);
        find(
            updated,
            (item) => item.type === Button && item.props.children === 'Cancel',
        ).props.onClick();
        assert.equal(cancelled, true);
    }
});

void test('retains withdrawals and direct purchases behind the English More options control', () => {
    const render = loadControlledComponent(
        'components/dashboard/allocation-form',
    );
    let form = render(props);
    component(body(form), Options).props.onKindChange('savings_out');
    form = render(props);
    assert.equal(field(body(form), 'kind').props.value, 'savings_out');
    assert.equal(submit(body(form)).props.children, 'Withdraw');
    component(body(form), Options).props.onKindChange('savings_purchase');
    form = render(props);
    assert.equal(submit(body(form)).props.disabled, true);
    assert.match(renderToStaticMarkup(body(form)), /Add an expense category/);
});

void test('keeps coin motion opt-in and the jar still on remount', () => {
    const css = readFileSync(
        new URL('../../resources/css/app.css', import.meta.url),
        'utf8',
    );
    assert.match(
        css,
        /@media \(prefers-reduced-motion: no-preference\)\s*\{\s*\.savings-deposit-coin\s*\{\s*animation: savings-coin-drop/,
    );
    assert.doesNotMatch(
        renderToStaticMarkup(
            createElement(Jar, {
                label: 'Trip',
                saved: 0,
                target: 100,
                progress: 0,
                jarOnly: true,
            }),
        ),
        /savings-deposit-coin/,
    );
});
