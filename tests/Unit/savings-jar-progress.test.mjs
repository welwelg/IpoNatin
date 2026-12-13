import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';
import { compileFunction } from 'node:vm';
import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import ts from 'typescript';

const componentUrl = new URL(
    '../../resources/js/components/dashboard/savings-jar-progress.tsx',
    import.meta.url,
);
const require = createRequire(componentUrl);
const componentModule = { exports: {} };
const { outputText } = ts.transpileModule(readFileSync(componentUrl, 'utf8'), {
    compilerOptions: {
        module: ts.ModuleKind.CommonJS,
        jsx: ts.JsxEmit.ReactJSX,
    },
});
compileFunction(outputText, ['require', 'module', 'exports'], {
    filename: fileURLToPath(componentUrl),
})(
    (specifier) =>
        require(
            specifier === '@/pages/finance/format'
                ? '../../pages/finance/format.ts'
                : specifier,
        ),
    componentModule,
    componentModule.exports,
);
const SavingsJarProgress = componentModule.exports.default;

for (const { progress, saved, amount, hidden } of [
    { progress: 0, saved: 0, amount: '₱0.00', hidden: 100 },
    { progress: 5, saved: 500_000, amount: '₱5,000.00', hidden: 95 },
    { progress: 50, saved: 5_000_000, amount: '₱50,000.00', hidden: 50 },
    { progress: 100, saved: 10_000_000, amount: '₱100,000.00', hidden: 0 },
]) {
    void test(`renders ${progress}% with proportional bottom-up fill and exact PHP amounts`, () => {
        const markup = renderToStaticMarkup(
            createElement(SavingsJarProgress, {
                label: 'Emergency Fund savings progress',
                progress,
                saved,
                target: 10_000_000,
            }),
        );

        assert.match(markup, /role="progressbar"/);
        assert.match(markup, /aria-label="Emergency Fund savings progress"/);
        assert.ok(markup.includes(`aria-valuenow="${progress}"`));
        assert.ok(markup.includes(`translateY(${hidden}px)`));
        assert.ok(markup.includes(`>${progress}%</p>`));
        assert.ok(markup.includes(`Saved ${amount} of ₱100,000.00`));
        assert.match(markup, /width="144" height="160" viewBox="0 0 144 160"/);
    });
}

for (const { progress, percentage, hidden } of [
    { progress: -10, percentage: 0, hidden: 100 },
    { progress: 150, percentage: 100, hidden: 0 },
    { progress: NaN, percentage: 0, hidden: 100 },
    { progress: Infinity, percentage: 0, hidden: 100 },
]) {
    void test(`keeps ${progress} progress within the jar and accessible range`, () => {
        const markup = renderToStaticMarkup(
            createElement(SavingsJarProgress, {
                label: 'Savings progress',
                progress,
                saved: 15_000_000,
                target: 10_000_000,
            }),
        );

        assert.ok(markup.includes(`aria-valuenow="${percentage}"`));
        assert.ok(markup.includes(`translateY(${hidden}px)`));
        assert.ok(markup.includes(`>${percentage}%</p>`));
        assert.ok(markup.includes('Saved ₱150,000.00 of ₱100,000.00'));
    });
}

void test('keeps SVG definitions independent when several goals render together', () => {
    const markup = renderToStaticMarkup(
        createElement(
            'div',
            null,
            ...[5, 25, 50].map((progress) =>
                createElement(SavingsJarProgress, {
                    key: progress,
                    label: `Goal ${progress}`,
                    progress,
                    saved: progress * 100_000,
                    target: 10_000_000,
                }),
            ),
        ),
    );

    const ids = [...markup.matchAll(/\bid="([^"]+)"/g)].map(
        (match) => match[1],
    );
    const references = [
        ...markup.matchAll(/(?:href="#|clip-path="url\(#)([^")]+)/g),
    ].map((match) => match[1]);
    assert.equal(new Set(ids).size, ids.length);
    assert.equal((markup.match(/role="progressbar"/g) ?? []).length, 3);
    assert.ok(references.length > 0);
    for (const reference of references) {
        assert.ok(
            ids.includes(reference),
            `Missing SVG definition ${reference}`,
        );
    }
});
