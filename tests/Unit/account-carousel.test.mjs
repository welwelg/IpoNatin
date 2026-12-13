import assert from 'node:assert/strict';
import { after, test } from 'node:test';
import {
    scrollAccounts,
    scrollToAccount,
    setupAccountCarousel,
} from '../../resources/js/components/dashboard/account-carousel.ts';

const originalWindow = globalThis.window;
const originalResizeObserver = globalThis.ResizeObserver;
let reducedMotion = false;
let observer;
globalThis.window = { matchMedia: () => ({ matches: reducedMotion }) };
globalThis.ResizeObserver = class {
    constructor(callback) {
        this.callback = callback;
        this.disconnected = false;
        observer = this;
    }
    observe() {}
    disconnect() {
        this.disconnected = true;
    }
};
after(() => {
    globalThis.window = originalWindow;
    globalThis.ResizeObserver = originalResizeObserver;
});

class Viewport extends EventTarget {
    constructor(count = 4, width = 300) {
        super();
        this.clientWidth = width;
        this.scrollWidth = count === 0 ? width : count * 264 + (count - 1) * 12;
        this.children = Array.from({ length: count }, (_, index) => ({
            offsetLeft: index * 276,
        }));
        this.dataset = {};
        this.position = 0;
        this.capturedPointer = null;
        this.scrollCalls = [];
    }
    get scrollLeft() {
        return this.position;
    }
    set scrollLeft(left) {
        this.position = Math.max(
            0,
            Math.min(left, Math.max(0, this.scrollWidth - this.clientWidth)),
        );
        this.dispatchEvent(new Event('scroll'));
    }
    scrollBy(options) {
        this.scrollTo({ ...options, left: this.scrollLeft + options.left });
    }
    scrollTo(options) {
        this.scrollCalls.push(options);
        this.scrollLeft = options.left;
    }
    setPointerCapture(id) {
        this.capturedPointer = id;
    }
    hasPointerCapture(id) {
        return this.capturedPointer === id;
    }
    releasePointerCapture() {
        this.capturedPointer = null;
    }
}

function pointer(viewport, type, x, overrides = {}) {
    const event = Object.assign(new Event(type, { cancelable: true }), {
        pointerType: 'mouse',
        button: 0,
        isPrimary: true,
        pointerId: 1,
        clientX: x,
        ...overrides,
    });
    viewport.dispatchEvent(event);
    return event;
}

function keyboard(viewport, key, overrides = {}) {
    const event = Object.assign(new Event('keydown', { cancelable: true }), {
        key,
        ...overrides,
    });
    viewport.dispatchEvent(event);
    return event;
}

for (const count of [0, 1]) {
    void test(`keeps one scroll position for ${count} accounts and ignores mouse dragging`, () => {
        const viewport = new Viewport(count);
        const navigation = [];
        const cleanup = setupAccountCarousel(viewport, (state) =>
            navigation.push(state),
        );

        pointer(viewport, 'pointerdown', 300);
        pointer(viewport, 'pointermove', 100);

        assert.deepEqual(navigation.at(-1), { positions: [0], activeIndex: 0 });
        assert.equal(viewport.scrollLeft, 0);
        assert.equal(viewport.capturedPointer, null);
        cleanup();
    });
}

void test('moves one card per keyboard step, clamps at both ends, and updates the active dot', () => {
    const viewport = new Viewport();
    const navigation = [];
    const cleanup = setupAccountCarousel(viewport, (state) =>
        navigation.push(state),
    );

    assert.deepEqual(navigation.at(-1), {
        positions: [0, 276, 552, 792],
        activeIndex: 0,
    });
    scrollAccounts(viewport, 1);
    assert.equal(viewport.scrollLeft, 276);
    assert.deepEqual(navigation.at(-1), {
        positions: [0, 276, 552, 792],
        activeIndex: 1,
    });
    scrollAccounts(viewport, 1);
    scrollAccounts(viewport, 1);
    assert.equal(viewport.scrollLeft, 792);
    assert.deepEqual(navigation.at(-1), {
        positions: [0, 276, 552, 792],
        activeIndex: 3,
    });
    for (let index = 0; index < 4; index++) {
        scrollAccounts(viewport, -1);
    }
    assert.equal(viewport.scrollLeft, 0);
    assert.deepEqual(navigation.at(-1), {
        positions: [0, 276, 552, 792],
        activeIndex: 0,
    });
    cleanup();
});

void test('rechecks overflow when the viewport changes between desktop and mobile sizes', () => {
    const viewport = new Viewport(4, 1200);
    const navigation = [];
    const cleanup = setupAccountCarousel(viewport, (state) =>
        navigation.push(state),
    );

    assert.deepEqual(navigation.at(-1), { positions: [0], activeIndex: 0 });
    viewport.clientWidth = 300;
    observer.callback();
    assert.deepEqual(navigation.at(-1), {
        positions: [0, 276, 552, 792],
        activeIndex: 0,
    });
    cleanup();
    assert.equal(observer.disconnected, true);
});

void test('offers distinct reachable dots when multiple cards fit and recalculates after resize', () => {
    const viewport = new Viewport(4, 816);
    const pagination = [];
    const cleanup = setupAccountCarousel(viewport, (state) =>
        pagination.push(state),
    );

    assert.deepEqual(pagination.at(-1), {
        positions: [0, 276],
        activeIndex: 0,
    });
    viewport.clientWidth = 815.5;
    observer.callback();
    assert.deepEqual(pagination.at(-1), {
        positions: [0, 276.5],
        activeIndex: 0,
    });
    viewport.clientWidth = 600;
    observer.callback();
    assert.deepEqual(pagination.at(-1), {
        positions: [0, 276, 492],
        activeIndex: 0,
    });
    viewport.scrollLeft = 450;
    assert.equal(pagination.at(-1).activeIndex, 2);
    cleanup();
});

void test('selects a dot position and synchronizes the active dot in either direction', () => {
    const viewport = new Viewport();
    const pagination = [];
    const cleanup = setupAccountCarousel(viewport, (state) =>
        pagination.push(state),
    );

    scrollToAccount(viewport, 552);
    assert.equal(viewport.scrollLeft, 552);
    assert.equal(pagination.at(-1).activeIndex, 2);
    scrollToAccount(viewport, 792);
    assert.equal(pagination.at(-1).activeIndex, 3);
    reducedMotion = true;
    scrollToAccount(viewport, 0);
    assert.equal(pagination.at(-1).activeIndex, 0);
    assert.equal(viewport.scrollCalls.at(-1).behavior, 'auto');
    reducedMotion = false;
    cleanup();
});

void test('drags with the mouse, snaps on release, and suppresses only the resulting click', () => {
    const viewport = new Viewport();
    const cleanup = setupAccountCarousel(viewport, () => {});

    pointer(viewport, 'pointerdown', 300);
    const move = pointer(viewport, 'pointermove', 100);
    assert.equal(viewport.scrollLeft, 200);
    assert.equal(viewport.dataset.dragging, 'true');
    assert.equal(move.defaultPrevented, true);
    pointer(viewport, 'pointerup', 100);
    assert.equal(viewport.scrollLeft, 276);
    assert.equal(viewport.dataset.dragging, undefined);
    assert.equal(viewport.capturedPointer, null);
    const click = new Event('click', { cancelable: true });
    viewport.dispatchEvent(click);
    assert.equal(click.defaultPrevented, true);
    const nextClick = new Event('click', { cancelable: true });
    viewport.dispatchEvent(nextClick);
    assert.equal(nextClick.defaultPrevented, false);
    cleanup();
});

void test('leaves touch swipes native and updates controls from the resulting scroll', () => {
    const viewport = new Viewport();
    const navigation = [];
    const cleanup = setupAccountCarousel(viewport, (state) =>
        navigation.push(state),
    );

    pointer(viewport, 'pointerdown', 300, { pointerType: 'touch' });
    const move = pointer(viewport, 'pointermove', 100, {
        pointerType: 'touch',
    });
    assert.equal(move.defaultPrevented, false);
    assert.equal(viewport.capturedPointer, null);
    assert.equal(viewport.scrollCalls.length, 0);
    viewport.scrollLeft = 276;
    assert.deepEqual(navigation.at(-1), {
        positions: [0, 276, 552, 792],
        activeIndex: 1,
    });
    cleanup();
});

void test('does not start a drag for secondary mouse buttons or another pointer', () => {
    const viewport = new Viewport();
    const cleanup = setupAccountCarousel(viewport, () => {});

    pointer(viewport, 'pointerdown', 300, { button: 2 });
    pointer(viewport, 'pointermove', 100);
    assert.equal(viewport.scrollLeft, 0);
    pointer(viewport, 'pointerdown', 300);
    pointer(viewport, 'pointermove', 100, { pointerId: 2 });
    assert.equal(viewport.scrollLeft, 0);
    pointer(viewport, 'pointermove', 296);
    pointer(viewport, 'pointerup', 296);
    assert.equal(viewport.scrollCalls.length, 0);
    cleanup();
});

for (const ending of ['pointercancel', 'lostpointercapture']) {
    void test(`releases an active drag after ${ending}`, () => {
        const viewport = new Viewport();
        const cleanup = setupAccountCarousel(viewport, () => {});

        pointer(viewport, 'pointerdown', 300);
        pointer(viewport, 'pointermove', 100);
        pointer(viewport, ending, 100);
        pointer(viewport, 'pointermove', 0);

        assert.equal(viewport.dataset.dragging, undefined);
        assert.equal(viewport.capturedPointer, null);
        assert.equal(viewport.scrollLeft, 276);
        cleanup();
    });
}

void test('supports Left, Right, Home and End without intercepting other or modified keys', () => {
    const viewport = new Viewport();
    const cleanup = setupAccountCarousel(viewport, () => {});

    assert.equal(keyboard(viewport, 'ArrowRight').defaultPrevented, true);
    assert.equal(viewport.scrollLeft, 276);
    keyboard(viewport, 'ArrowLeft');
    assert.equal(viewport.scrollLeft, 0);
    keyboard(viewport, 'End');
    assert.equal(viewport.scrollLeft, 792);
    keyboard(viewport, 'Home');
    assert.equal(viewport.scrollLeft, 0);
    assert.equal(keyboard(viewport, 'Enter').defaultPrevented, false);
    assert.equal(
        keyboard(viewport, 'ArrowRight', { ctrlKey: true }).defaultPrevented,
        false,
    );
    assert.equal(viewport.scrollLeft, 0);
    cleanup();
});

void test('uses immediate scrolling for reduced motion and smooth scrolling otherwise', () => {
    const viewport = new Viewport();
    const cleanup = setupAccountCarousel(viewport, () => {});

    scrollAccounts(viewport, 1);
    assert.equal(viewport.scrollCalls.at(-1).behavior, 'smooth');
    reducedMotion = true;
    scrollAccounts(viewport, -1);
    assert.equal(viewport.scrollCalls.at(-1).behavior, 'auto');
    pointer(viewport, 'pointerdown', 300);
    pointer(viewport, 'pointermove', 100);
    pointer(viewport, 'pointerup', 100);
    assert.equal(viewport.scrollCalls.at(-1).behavior, 'auto');
    reducedMotion = false;
    cleanup();
});

void test('removes listeners and releases capture when the carousel unmounts', () => {
    const viewport = new Viewport();
    const cleanup = setupAccountCarousel(viewport, () => {});
    pointer(viewport, 'pointerdown', 300);
    pointer(viewport, 'pointermove', 100);

    cleanup();
    const position = viewport.scrollLeft;
    pointer(viewport, 'pointermove', 0);
    keyboard(viewport, 'End');

    assert.equal(viewport.scrollLeft, position);
    assert.equal(viewport.capturedPointer, null);
    assert.equal(viewport.dataset.dragging, undefined);
    assert.equal(observer.disconnected, true);
});
