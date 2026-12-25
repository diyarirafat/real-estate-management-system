import { Moon, Sun } from 'lucide-react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useAppearance } from '@/hooks/use-appearance';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const { updateAppearance } = useAppearance();

    function toggleTheme() {
        const isDark = document.documentElement.classList.contains('dark');

        updateAppearance(isDark ? 'light' : 'dark');
    }

    return (
        <header className="flex h-16 shrink-0 items-center justify-between gap-3 border-b border-border bg-background px-4 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-6">
            <div className="flex min-w-0 items-center gap-3">
                <SidebarTrigger className="-ml-1" />

                <div className="h-5 w-px shrink-0 bg-border" />

                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>

            <div className="flex shrink-0 items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    onClick={toggleTheme}
                    className="size-9 rounded-xl transition-colors hover:bg-accent hover:text-accent-foreground"
                >
                    <Moon className="size-4 dark:hidden" />
                    <Sun className="hidden size-4 dark:block" />

                    <span className="sr-only">
                        Toggle light and dark mode
                    </span>
                </Button>
            </div>
        </header>
    );
}