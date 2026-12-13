import assert from 'node:assert/strict';
import { test } from 'node:test';
import { getActiveHeaderSection } from '../../resources/js/components/app-header-navigation.ts';

for (const component of [
    'dashboard',
    'dashboard/reports',
    'finance/show',
    'finance/accounts/show',
    'finance/transactions/edit',
]) {
    void test(`selects only Dashboard for ${component}`, () => {
        assert.equal(getActiveHeaderSection(component), 'dashboard');
    });
}

for (const component of [
    'workspaces/show',
    'workspaces/members/index',
    'workspaces/invitations/show',
    'auth/workspace-invitation',
    'auth/workspace-onboarding',
]) {
    void test(`selects only Workspace for ${component}`, () => {
        assert.equal(getActiveHeaderSection(component), 'workspace');
    });
}

for (const component of [
    'welcome',
    'auth/login',
    'settings/profile',
    'finance-tools/show',
]) {
    void test(`leaves both tabs unselected for ${component}`, () => {
        assert.equal(getActiveHeaderSection(component), null);
    });
}
