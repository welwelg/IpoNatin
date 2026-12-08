import { Link, usePage } from '@inertiajs/react';
import { LayoutGrid, Menu, Users } from 'lucide-react';
import { getActiveHeaderSection } from '@/components/app-header-navigation';
import type { HeaderSection } from '@/components/app-header-navigation';
import AppLogo from '@/components/app-logo';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    NavigationMenu,
    NavigationMenuItem,
    NavigationMenuList,
    navigationMenuTriggerStyle,
} from '@/components/ui/navigation-menu';
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { UserMenuContent } from '@/components/user-menu-content';
import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { index as workspace } from '@/routes/workspaces';
import type { BreadcrumbItem, NavItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

const mainNavItems: (NavItem & { section: HeaderSection })[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
        section: 'dashboard',
    },
    {
        title: 'Workspace',
        href: workspace(),
        icon: Users,
        section: 'workspace',
    },
];

export function AppHeader({ breadcrumbs = [] }: Props) {
    const {
        props: { auth },
        component,
    } = usePage();
    const getInitials = useInitials();
    const activeSection = getActiveHeaderSection(component);
    const navItems = mainNavItems.map((item) => ({
        ...item,
        isActive: item.section === activeSection,
    }));

    return (
        <>
            <header className="border-b border-border">
                <div className="mx-auto flex h-16 w-full max-w-7xl items-center gap-2 px-4 md:px-6 lg:grid lg:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)]">
                    <div className="shrink-0 lg:hidden">
                        <Sheet>
                            <SheetTrigger asChild>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    aria-label="Open navigation menu"
                                >
                                    <Menu
                                        className="size-5"
                                        aria-hidden="true"
                                    />
                                </Button>
                            </SheetTrigger>
                            <SheetContent
                                side="left"
                                className="w-64 max-w-[calc(100%-1rem)] gap-2 bg-background"
                            >
                                <SheetHeader className="pr-10">
                                    <SheetTitle className="sr-only">
                                        Navigation menu
                                    </SheetTitle>
                                    <SheetClose asChild>
                                        <Link
                                            href={dashboard()}
                                            className="flex items-center gap-2"
                                        >
                                            <AppLogo />
                                        </Link>
                                    </SheetClose>
                                    <SheetDescription className="sr-only">
                                        Navigate your workspace and dashboard.
                                    </SheetDescription>
                                </SheetHeader>
                                <nav
                                    aria-label="Mobile navigation"
                                    className="grid gap-1 px-4"
                                >
                                    {navItems.map((item) => (
                                        <SheetClose asChild key={item.title}>
                                            <Link
                                                href={item.href}
                                                aria-current={
                                                    item.isActive
                                                        ? 'page'
                                                        : undefined
                                                }
                                                data-active={item.isActive}
                                                className={cn(
                                                    navigationMenuTriggerStyle(),
                                                    'w-full justify-start gap-2',
                                                )}
                                            >
                                                {item.icon && (
                                                    <item.icon
                                                        className="size-4 shrink-0"
                                                        aria-hidden="true"
                                                    />
                                                )}
                                                {item.title}
                                            </Link>
                                        </SheetClose>
                                    ))}
                                </nav>
                            </SheetContent>
                        </Sheet>
                    </div>

                    <Link
                        href={dashboard()}
                        className="flex shrink-0 items-center justify-self-start rounded-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                    >
                        <AppLogo compact />
                    </Link>

                    <div className="hidden lg:flex lg:justify-self-center">
                        <NavigationMenu aria-label="Main navigation">
                            <NavigationMenuList>
                                {navItems.map((item) => (
                                    <NavigationMenuItem key={item.title}>
                                        <Link
                                            href={item.href}
                                            aria-current={
                                                item.isActive
                                                    ? 'page'
                                                    : undefined
                                            }
                                            data-active={item.isActive}
                                            className={cn(
                                                navigationMenuTriggerStyle(),
                                                'gap-2 px-3',
                                            )}
                                        >
                                            {item.icon && (
                                                <item.icon
                                                    className="size-4 shrink-0"
                                                    aria-hidden="true"
                                                />
                                            )}
                                            {item.title}
                                        </Link>
                                    </NavigationMenuItem>
                                ))}
                            </NavigationMenuList>
                        </NavigationMenu>
                    </div>

                    <div className="ml-auto shrink-0 lg:ml-0 lg:justify-self-end">
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    aria-label="Open profile menu"
                                >
                                    <Avatar className="size-8">
                                        <AvatarImage
                                            src={auth.user?.avatar}
                                            alt=""
                                        />
                                        <AvatarFallback className="bg-muted text-foreground">
                                            {getInitials(auth.user?.name ?? '')}
                                        </AvatarFallback>
                                    </Avatar>
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent
                                className="w-56 max-w-[calc(100vw-2rem)]"
                                align="end"
                            >
                                {auth.user && (
                                    <UserMenuContent user={auth.user} />
                                )}
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                </div>
            </header>
            {breadcrumbs.length > 1 && (
                <div className="border-b border-border">
                    <div className="mx-auto flex min-h-12 w-full max-w-7xl items-center px-4 py-3 text-muted-foreground md:px-6">
                        <Breadcrumbs breadcrumbs={breadcrumbs} />
                    </div>
                </div>
            )}
        </>
    );
}
