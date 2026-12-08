export type HeaderSection = 'dashboard' | 'workspace';

export function getActiveHeaderSection(
    component: string,
): HeaderSection | null {
    if (
        component === 'dashboard' ||
        component.startsWith('dashboard/') ||
        component.startsWith('finance/')
    ) {
        return 'dashboard';
    }

    if (
        component.startsWith('workspaces/') ||
        component === 'auth/workspace-invitation' ||
        component === 'auth/workspace-onboarding'
    ) {
        return 'workspace';
    }

    return null;
}
