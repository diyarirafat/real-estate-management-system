import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

function Table({ className, ...props }: ComponentProps<'table'>) {
    return (
        <div className="relative w-full overflow-x-auto rounded-xl border border-border bg-card">
            <table
                className={cn(
                    'w-full text-left text-sm text-card-foreground',
                    className,
                )}
                {...props}
            />
        </div>
    );
}

function TableHeader({ className, ...props }: ComponentProps<'thead'>) {
    return (
        <thead
            className={cn(
                'border-b border-border bg-muted/70',
                className,
            )}
            {...props}
        />
    );
}

function TableBody({ className, ...props }: ComponentProps<'tbody'>) {
    return (
        <tbody
            className={cn('divide-y divide-border', className)}
            {...props}
        />
    );
}

function TableRow({ className, ...props }: ComponentProps<'tr'>) {
    return (
        <tr
            className={cn(
                'transition-colors hover:bg-muted/50',
                className,
            )}
            {...props}
        />
    );
}

function TableHead({ className, ...props }: ComponentProps<'th'>) {
    return (
        <th
            scope="col"
            className={cn(
                'h-12 px-4 text-left text-xs font-semibold tracking-wide whitespace-nowrap text-muted-foreground uppercase',
                className,
            )}
            {...props}
        />
    );
}

function TableCell({ className, ...props }: ComponentProps<'td'>) {
    return (
        <td
            className={cn(
                'px-4 py-4 align-middle',
                className,
            )}
            {...props}
        />
    );
}

function TableCaption({ className, ...props }: ComponentProps<'caption'>) {
    return (
        <caption
            className={cn(
                'p-4 text-sm text-muted-foreground',
                className,
            )}
            {...props}
        />
    );
}

function TableEmpty({
    colSpan,
    message = 'No records found.',
}: {
    colSpan: number;
    message?: string;
}) {
    return (
        <TableRow>
            <TableCell
                colSpan={colSpan}
                className="h-32 text-center text-muted-foreground"
            >
                {message}
            </TableCell>
        </TableRow>
    );
}

export {
    Table,
    TableBody,
    TableCaption,
    TableCell,
    TableEmpty,
    TableHead,
    TableHeader,
    TableRow,
};