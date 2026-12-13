import * as inertia from '@inertiajs/react';
import * as icons from 'lucide-react';
import * as react from 'react';
import assert from 'node:assert/strict';
import { existsSync, readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { compileFunction } from 'node:vm';
import ts from 'typescript';

const sourceRoot = fileURLToPath(
    new URL('../../resources/js/', import.meta.url),
);
const modules = new Map();

function loadModule(path) {
    const filename = [
        path,
        `${path}.tsx`,
        `${path}.ts`,
        resolve(path, 'index.ts'),
    ].find(
        (candidate) => existsSync(candidate) && /\.(tsx?|mjs)$/.test(candidate),
    );
    assert.ok(filename, `Cannot resolve ${path}`);
    if (modules.has(filename)) {
        return modules.get(filename).exports;
    }

    const module = { exports: {} };
    modules.set(filename, module);
    const require = createRequire(filename);
    const { outputText } = ts.transpileModule(readFileSync(filename, 'utf8'), {
        compilerOptions: {
            module: ts.ModuleKind.CommonJS,
            jsx: ts.JsxEmit.ReactJSX,
        },
    });
    compileFunction(outputText, ['require', 'module', 'exports'], { filename })(
        (specifier) => {
            if (specifier === '@inertiajs/react') {
                return inertia;
            }
            if (specifier === 'lucide-react') {
                return icons;
            }
            if (specifier.startsWith('@/')) {
                return loadModule(resolve(sourceRoot, specifier.slice(2)));
            }
            return specifier.startsWith('.')
                ? loadModule(resolve(dirname(filename), specifier))
                : require(specifier);
        },
        module,
        module.exports,
    );
    return module.exports;
}

export const loadReactModule = (path) => loadModule(resolve(sourceRoot, path));
export const loadReactComponent = (path) => loadReactModule(path).default;

export function loadControlledComponent(path) {
    const filename = resolve(sourceRoot, `${path}.tsx`);
    const require = createRequire(filename);
    const state = [];
    let cursor = 0;
    const hooks = {
        ...react,
        useState(initial) {
            const index = cursor++;
            if (!(index in state)) {
                state[index] =
                    typeof initial === 'function' ? initial() : initial;
            }
            return [
                state[index],
                (next) => {
                    state[index] =
                        typeof next === 'function' ? next(state[index]) : next;
                },
            ];
        },
        useRef(initial) {
            const index = cursor++;
            state[index] ??= { current: initial };
            return state[index];
        },
    };
    const module = { exports: {} };
    const { outputText } = ts.transpileModule(readFileSync(filename, 'utf8'), {
        compilerOptions: {
            module: ts.ModuleKind.CommonJS,
            jsx: ts.JsxEmit.ReactJSX,
        },
    });
    compileFunction(outputText, ['require', 'module', 'exports'], { filename })(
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
            if (specifier.startsWith('.')) {
                return loadModule(resolve(dirname(filename), specifier));
            }
            return require(specifier);
        },
        module,
        module.exports,
    );
    return (props) => {
        cursor = 0;
        return module.exports.default(props);
    };
}
