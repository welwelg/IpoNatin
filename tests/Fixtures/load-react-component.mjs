import * as inertia from '@inertiajs/react';
import * as icons from 'lucide-react';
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
