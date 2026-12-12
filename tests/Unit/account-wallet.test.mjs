import * as inertia from '@inertiajs/react';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { test } from 'node:test';
import { compileFunction } from 'node:vm';
import * as react from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import ts from 'typescript';
import {
    loadReactComponent,
    loadReactModule,
} from '../Fixtures/load-react-component.mjs';
import {
    setupAccountWallet,
    walletIndex,
} from '../../resources/js/components/dashboard/account-wallet-interactions.ts';

const AccountWallet = loadReactComponent('components/dashboard/account-wallet');
const AccountCard = loadReactComponent('pages/finance/account-card');
const accounts = Array.from({ length: 5 }, (_, index) => ({
    id: index + 1,
    provider: ['MariBank', 'GCash', 'GoTyme', 'BPI', 'Maya'][index],
    nickname: `Account ${index + 1}`,
    balance_minor: 123_456,
    available_minor: 100_000,
    reserved_minor: 23_456,
}));

for (const count of [0, 1, 2, 5]) {
    await test(`renders a ${count}-account wallet with one accessible front card and reachable dots`, () => {
        const markup = renderToStaticMarkup(
            react.createElement(AccountWallet, {
                accounts: accounts.slice(0, count),
            }),
        );

        assert.match(markup, /aria-label="Account wallet"/);
        if (count === 0) {
            assert.match(markup, /No accounts yet/);
            assert.match(markup, /href="\/finance"/);
            assert.doesNotMatch(markup, /Account cards|Choose account/);
            return;
        }
        assert.equal(
            (markup.match(/aria-roledescription="slide"/g) ?? []).length,
            count,
        );
        assert.equal((markup.match(/aria-hidden="false"/g) ?? []).length, 1);
        assert.equal((markup.match(/inert=""/g) ?? []).length, count - 1);
        assert.equal(
            (markup.match(/aria-label="Show /g) ?? []).length,
            count > 1 ? count : 0,
        );
        assert.equal(
            (markup.match(/data-position="[012]"/g) ?? []).length,
            Math.min(3, count),
        );
        if (count > 1) {
            assert.match(markup, /tabindex="0"/);
            assert.match(markup, /aria-current="true"/);
            assert.match(markup, /role="status"/);
        } else {
            assert.doesNotMatch(markup, /tabindex="0"|Choose account/);
        }
    });
}

function controlledWallet() {
    const state = [];
    let cursor = 0;
    const hooks = {
        ...react,
        useId: () => 'wallet',
        useRef: () => ({ current: null }),
        useEffect: () => {},
        useState(initial) {
            const index = cursor++;
            if (!(index in state)) {
                state[index] = initial;
            }
            return [
                state[index],
                (value) => {
                    state[index] = value;
                },
            ];
        },
    };
    const url = new URL(
        '../../resources/js/components/dashboard/account-wallet.tsx',
        import.meta.url,
    );
    const require = createRequire(url);
    const module = { exports: {} };
    const { outputText } = ts.transpileModule(readFileSync(url, 'utf8'), {
        compilerOptions: {
            module: ts.ModuleKind.CommonJS,
            jsx: ts.JsxEmit.ReactJSX,
        },
    });
    compileFunction(outputText, ['require', 'module', 'exports'])(
        (specifier) => {
            if (specifier === 'react') {
                return hooks;
            }
            if (specifier === '@inertiajs/react') {
                return inertia;
            }
            if (specifier.startsWith('@/')) {
                return loadReactModule(specifier.slice(2));
            }
            return specifier.startsWith('.')
                ? loadReactModule(`components/dashboard/${specifier.slice(2)}`)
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

function find(node, predicate) {
    if (!react.isValidElement(node)) {
        return undefined;
    }
    return predicate(node)
        ? node
        : react.Children.toArray(node.props.children)
              .map((child) => find(child, predicate))
              .find(Boolean);
}

await test('selects any account by dot and retains its identity and live balance after refresh or reorder', () => {
    const render = controlledWallet();
    let tree = render({ accounts });
    find(tree, (node) =>
        node.props['aria-label']?.startsWith('Show Account 5'),
    ).props.onClick();
    tree = render({ accounts });

    let front = find(tree, (node) => node.props['aria-hidden'] === false);
    assert.equal(front.props.children.props.account.id, 5);
    assert.equal(
        find(tree, (node) => node.props['aria-current'] === 'true').props[
            'aria-label'
        ],
        'Show Account 5 (Maya), account 5 of 5',
    );

    const refreshed = [
        { ...accounts[4], balance_minor: -12_345 },
        ...accounts.slice(0, 4),
    ];
    tree = render({ accounts: refreshed });
    front = find(tree, (node) => node.props['aria-hidden'] === false);
    assert.equal(front.props.children.props.account.id, 5);
    assert.match(renderToStaticMarkup(front.props.children), /-₱123.45/);

    tree = render({ accounts: accounts.slice(0, 2) });
    assert.equal(
        find(tree, (node) => node.props['aria-hidden'] === false).props.children
            .props.account.id,
        1,
    );
    assert.doesNotThrow(() => render({ accounts: [] }));
});

await test('escapes account names and preserves unknown providers and exact large balances', () => {
    const markup = renderToStaticMarkup(
        react.createElement(AccountCard, {
            account: {
                ...accounts[0],
                provider: 'Custom',
                nickname: '<script>name</script>',
                balance_minor: 99_999_999_999,
            },
        }),
    );

    assert.match(markup, /&lt;script&gt;name&lt;\/script&gt;/);
    assert.match(markup, /data-provider="Custom"/);
    assert.match(markup, /₱999,999,999.99/);
});

class Viewport extends EventTarget {
    clientWidth = 320;
    dataset = {};
    properties = new Map();
    style = {
        setProperty: (key, value) => this.properties.set(key, value),
        removeProperty: (key) => this.properties.delete(key),
    };
    captured = null;
    focus() {}
    setPointerCapture(id) {
        this.captured = id;
    }
    hasPointerCapture(id) {
        return this.captured === id;
    }
    releasePointerCapture() {
        this.captured = null;
    }
}

function pointer(viewport, type, x, overrides = {}) {
    const event = new Event(type, { cancelable: true });
    Object.assign(event, {
        pointerId: 1,
        pointerType: 'mouse',
        button: 0,
        isPrimary: true,
        clientX: x,
        clientY: 0,
        ...overrides,
    });
    viewport.dispatchEvent(event);
    return event;
}

for (const pointerType of ['mouse', 'touch', 'pen']) {
    await test(`switches one card per completed ${pointerType} gesture in either direction and wraps at each end`, () => {
        const viewport = new Viewport();
        let selected = 0;
        const cleanup = setupAccountWallet(
            viewport,
            (step) => {
                selected = walletIndex(selected + step, 5);
            },
            () => {},
        );

        pointer(viewport, 'pointerdown', 200, { pointerType });
        pointer(viewport, 'pointermove', 20, { pointerType });
        assert.equal(viewport.dataset.dragging, 'true');
        assert.equal(viewport.properties.get('--wallet-drag-x'), '-32px');
        pointer(viewport, 'pointerup', 20, { pointerType });
        assert.equal(selected, 1);
        pointer(viewport, 'pointerdown', 20, { pointerType });
        pointer(viewport, 'pointermove', 200, { pointerType });
        pointer(viewport, 'pointerup', 200, { pointerType });
        assert.equal(selected, 0);
        pointer(viewport, 'pointerdown', 20, { pointerType });
        pointer(viewport, 'pointermove', 200, { pointerType });
        pointer(viewport, 'pointerup', 200, { pointerType });
        assert.equal(selected, 4);
        assert.equal(viewport.captured, null);
        assert.equal(viewport.dataset.dragging, undefined);
        assert.equal(viewport.properties.size, 0);
        cleanup();
    });
}

await test('keeps vertical scrolling, short drags, cancelled gestures, and other pointers from switching cards', () => {
    const viewport = new Viewport();
    const steps = [];
    const cleanup = setupAccountWallet(
        viewport,
        (step) => steps.push(step),
        () => {},
    );

    pointer(viewport, 'pointerdown', 100);
    assert.equal(
        pointer(viewport, 'pointermove', 90, { clientY: 80 }).defaultPrevented,
        false,
    );
    pointer(viewport, 'pointerup', 0, { clientY: 100 });
    pointer(viewport, 'pointerdown', 100);
    pointer(viewport, 'pointermove', 80);
    pointer(viewport, 'pointerup', 80);
    for (const end of ['pointercancel', 'lostpointercapture']) {
        pointer(viewport, 'pointerdown', 100);
        pointer(viewport, 'pointermove', 0);
        pointer(viewport, end, 0);
        pointer(viewport, 'pointerup', 0);
    }
    for (const overrides of [{ button: 2 }, { isPrimary: false }]) {
        pointer(viewport, 'pointerdown', 100, overrides);
        pointer(viewport, 'pointermove', 0);
        pointer(viewport, 'pointerup', 0);
    }
    pointer(viewport, 'pointerdown', 100);
    pointer(viewport, 'pointermove', 0, { pointerId: 2 });
    pointer(viewport, 'pointerup', 0, { pointerId: 2 });
    pointer(viewport, 'pointercancel', 0);

    assert.deepEqual(steps, []);
    assert.equal(viewport.captured, null);
    cleanup();
});

await test('supports arrows, Home and End without hijacking modified keys or descendant controls', () => {
    const viewport = new Viewport();
    const actions = [];
    const cleanup = setupAccountWallet(
        viewport,
        (step) => actions.push(step),
        (boundary) => actions.push(boundary),
    );
    for (const key of ['ArrowRight', 'ArrowLeft', 'Home', 'End']) {
        const event = new Event('keydown', { cancelable: true });
        Object.assign(event, { key });
        viewport.dispatchEvent(event);
        assert.equal(event.defaultPrevented, true);
    }
    for (const extra of [
        { ctrlKey: true },
        { metaKey: true },
        { altKey: true },
        { shiftKey: true },
        { target: {} },
    ]) {
        const event = new Event('keydown', { cancelable: true });
        Object.defineProperties(
            event,
            Object.fromEntries(
                Object.entries({ key: 'ArrowRight', ...extra }).map(
                    ([key, value]) => [key, { value }],
                ),
            ),
        );
        viewport.dispatchEvent(event);
        assert.equal(event.defaultPrevented, false);
    }
    assert.deepEqual(actions, [1, -1, 'first', 'last']);
    cleanup();
});

await test('releases capture and removes event listeners when unmounted during a drag', () => {
    const viewport = new Viewport();
    const steps = [];
    const cleanup = setupAccountWallet(
        viewport,
        (step) => steps.push(step),
        () => {},
    );
    pointer(viewport, 'pointerdown', 200);
    pointer(viewport, 'pointermove', 0);

    cleanup();
    pointer(viewport, 'pointerup', 0);
    pointer(viewport, 'pointerdown', 200);
    pointer(viewport, 'pointermove', 0);
    pointer(viewport, 'pointerup', 0);

    assert.deepEqual(steps, []);
    assert.equal(viewport.captured, null);
    assert.equal(viewport.properties.size, 0);
    assert.equal(viewport.dataset.dragging, undefined);
    assert.equal(walletIndex(3, 0), 0);
    assert.equal(walletIndex(3, 1), 0);
});
