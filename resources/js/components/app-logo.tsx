import { Building2 } from 'lucide-react';

export default function AppLogo() {
    return (
        <>
            <div className="flex aspect-square size-9 shrink-0 items-center justify-center rounded-xl bg-sidebar-primary text-sidebar-primary-foreground">
                <Building2 className="size-5" />
            </div>

            <div className="ml-1 grid flex-1 text-left group-data-[collapsible=icon]:hidden">
                <span className="truncate text-sm font-bold tracking-tight">
                    Estate Manager
                </span>

                <span className="truncate text-[10px] font-medium tracking-wider text-sidebar-foreground/70 uppercase">
                    Real Estate Management
                </span>
            </div>
        </>
    );
}
