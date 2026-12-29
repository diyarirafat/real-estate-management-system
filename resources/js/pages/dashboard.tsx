import { Head } from '@inertiajs/react';
import {
    Building2,
    CircleCheck,
    FileText,
    Users,
    Wallet,
    TrendingDown,
    TrendingUp,
} from 'lucide-react';
import { dashboard } from '@/routes';

type Stats = {
    properties?: number;
    available?: number;
    customers?: number;
    agreements?: number;
    income?: string;
    expenses?: string;
    profit?: string;
};

const counts = [
    ['properties', 'Total properties', Building2],
    ['available', 'Available properties', CircleCheck],
    ['customers', 'Total customers', Users],
    ['agreements', 'Total agreements', FileText],
] as const;

const money = [
    ['income', 'Total income', TrendingUp],
    ['expenses', 'Total expenses', TrendingDown],
    ['profit', 'Total profit', Wallet],
] as const;

const currency = new Intl.NumberFormat('en-US', {
    maximumFractionDigits: 2,
    minimumFractionDigits: 2,
});

const accents = {
    properties: 'text-sky-600 dark:text-sky-400',
    available: 'text-emerald-600 dark:text-emerald-400',
    customers: 'text-violet-600 dark:text-violet-400',
    agreements: 'text-amber-600 dark:text-amber-400',
    income: 'text-emerald-600 dark:text-emerald-400',
    expenses: 'text-rose-600 dark:text-rose-400',
    profit: 'text-teal-600 dark:text-teal-400',
};

const card =
    'group relative isolate overflow-hidden rounded-2xl border bg-card p-5 shadow-sm transition-[translate,box-shadow,border-color] duration-300 ease-out hover:border-current/40 hover:shadow-lg motion-safe:hover:-translate-y-1 motion-reduce:transition-none';

function CardAccent({ icon: Icon }: { icon: typeof Building2 }) {
    return (
        <>
            <div
                aria-hidden="true"
                className="pointer-events-none absolute -top-12 -right-10 -z-10 size-40 rounded-full bg-current opacity-[0.07] blur-2xl transition-opacity duration-300 group-hover:opacity-[0.16] motion-reduce:transition-none"
            />
            <span className="grid size-10 shrink-0 place-items-center rounded-xl bg-current/10 ring-1 ring-current/15 transition-transform duration-300 motion-safe:group-hover:scale-110 motion-safe:group-hover:-rotate-6 motion-reduce:transition-none">
                <Icon aria-hidden="true" className="size-5" />
            </span>
        </>
    );
}

export default function Dashboard({ stats }: { stats: Stats }) {
    const visible = counts.filter(([key]) => stats[key] !== undefined);
    const available = stats.available ?? 0;
    const percent = stats.properties ? (available / stats.properties) * 100 : 0;

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex flex-col gap-7 p-4 md:p-6">
                <h1 className="text-2xl font-semibold tracking-tight">
                    Dashboard
                </h1>
                {visible.length > 0 && (
                    <section
                        aria-label="Overview"
                        className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
                    >
                        {visible.map(([key, label, Icon]) => (
                            <div
                                key={key}
                                className={`${card} ${accents[key]}`}
                            >
                                <div className="flex items-center justify-between gap-2">
                                    <h2 className="text-sm font-medium text-muted-foreground">
                                        {label}
                                    </h2>
                                    <CardAccent icon={Icon} />
                                </div>
                                <p className="mt-2 text-4xl font-semibold tracking-tight text-card-foreground tabular-nums">
                                    {stats[key]?.toLocaleString('en-US')}
                                </p>
                                {key === 'customers' && (
                                    <p className="mt-2 text-xs text-muted-foreground">
                                        Across all branches
                                    </p>
                                )}
                                {key === 'available' && !!stats.properties && (
                                    <div className="mt-3">
                                        <div className="h-1.5 overflow-hidden rounded-full bg-muted">
                                            <div
                                                className="h-full rounded-full bg-linear-to-r from-emerald-500 to-teal-400"
                                                style={{ width: percent + '%' }}
                                            />
                                        </div>
                                        <p className="mt-2 text-xs text-muted-foreground">
                                            {percent.toFixed(1)}% available
                                        </p>
                                    </div>
                                )}
                            </div>
                        ))}
                    </section>
                )}
                {stats.income !== undefined && (
                    <section>
                        <h2 className="mb-4 text-lg font-semibold">
                            Financial summary{' '}
                            <span className="ml-2 inline-block rounded-full border bg-muted/50 px-2.5 py-1 align-middle text-xs font-medium text-muted-foreground">
                                All time
                            </span>
                        </h2>
                        <div className="grid gap-4 lg:grid-cols-3">
                            {money.map(([key, label, Icon]) => {
                                const value = Number(stats[key]);
                                const negative =
                                    key === 'expenses' || value < 0;
                                return (
                                    <div
                                        key={key}
                                        className={`${card} ${negative ? accents.expenses : accents[key]}`}
                                    >
                                        <div className="flex items-center gap-3">
                                            <CardAccent icon={Icon} />
                                            <h3 className="text-sm font-medium text-card-foreground">
                                                {label}
                                            </h3>
                                        </div>
                                        <p className="mt-4 text-2xl font-semibold tracking-tight break-all text-card-foreground tabular-nums">
                                            {currency.format(value)}{' '}
                                            <span className="text-sm text-muted-foreground">
                                                IQD
                                            </span>
                                        </p>
                                    </div>
                                );
                            })}
                        </div>
                    </section>
                )}
                {!visible.length && stats.income === undefined && (
                    <p className="text-muted-foreground">
                        Your role has no dashboard statistics enabled.
                    </p>
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
