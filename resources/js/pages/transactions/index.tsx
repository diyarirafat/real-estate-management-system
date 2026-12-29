import { Head, Link } from '@inertiajs/react';
import { Plus, TrendingDown, TrendingUp, Wallet } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableEmpty,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

type Branch = {
    id: number;
    name: string;
};

type Transaction = {
    id: number;
    branch_id: number;
    type: 'income' | 'expense';
    amount: string | number;
    description: string;
    transaction_date: string;
    branch: Branch;
};

type Props = {
    transactions: Transaction[];
    totalIncome: string;
    totalExpenses: string;
    profit: string;
    canCreate: boolean;
};

function formatAmount(amount: string | number) {
    const [whole, decimal] = String(amount).split('.');

    const formatted = whole.replace(/\B(?=(\d{3})+(?!\d))/g, ',');

    if (decimal && decimal !== '00') {
        return `${formatted}.${decimal} IQD`;
    }

    return `${formatted} IQD`;
}

function getTypeColor(type: string) {
    if (type === 'income') {
        return 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300';
    }

    return 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300';
}

export default function TransactionIndex({
    transactions,
    totalIncome,
    totalExpenses,
    profit,
    canCreate,
}: Props) {
    return (
        <>
            <Head title="Financial Management" />

            <div className="flex flex-col gap-6 p-6">
                {/* Page Header */}

                <div className="flex flex-wrap items-center justify-between gap-4">
                    <h1 className="text-2xl font-semibold">
                        Financial Management
                    </h1>

                    {canCreate && (
                        <Button asChild>
                            <Link href="/transactions/create">
                                <Plus className="size-4" />
                                Record Transaction
                            </Link>
                        </Button>
                    )}
                </div>

                {/* Financial Summary */}

                <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                    {/* Total Income */}

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle className="text-sm font-medium">
                                Total Income
                            </CardTitle>

                            <TrendingUp className="size-5 text-green-600 dark:text-green-400" />
                        </CardHeader>

                        <CardContent>
                            <p className="text-2xl font-bold break-words text-green-600 dark:text-green-400">
                                {formatAmount(totalIncome)}
                            </p>
                        </CardContent>
                    </Card>

                    {/* Total Expenses */}

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle className="text-sm font-medium">
                                Total Expenses
                            </CardTitle>

                            <TrendingDown className="size-5 text-red-600 dark:text-red-400" />
                        </CardHeader>

                        <CardContent>
                            <p className="text-2xl font-bold break-words text-red-600 dark:text-red-400">
                                {formatAmount(totalExpenses)}
                            </p>
                        </CardContent>
                    </Card>

                    {/* Net Profit */}

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle className="text-sm font-medium">
                                Net Profit
                            </CardTitle>

                            <Wallet className="size-5 text-muted-foreground" />
                        </CardHeader>

                        <CardContent>
                            <p
                                className={`text-2xl font-bold break-words ${
                                    profit.startsWith('-')
                                        ? 'text-red-600 dark:text-red-400'
                                        : 'text-primary'
                                }`}
                            >
                                {formatAmount(profit)}
                            </p>
                        </CardContent>
                    </Card>
                </div>

                {/* Transaction History */}

                <div className="flex flex-col gap-4">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <h2 className="text-lg font-semibold">
                            Transaction History
                        </h2>

                        <p className="text-sm text-muted-foreground">
                            Total transactions: {transactions.length}
                        </p>
                    </div>

                    <div className="overflow-hidden rounded-xl border bg-card">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>ID</TableHead>
                                    <TableHead>Date</TableHead>
                                    <TableHead>Branch</TableHead>
                                    <TableHead>Type</TableHead>
                                    <TableHead>Description</TableHead>
                                    <TableHead className="text-right">
                                        Amount
                                    </TableHead>
                                </TableRow>
                            </TableHeader>

                            <TableBody>
                                {transactions.length === 0 && (
                                    <TableEmpty
                                        colSpan={6}
                                        message="No financial transactions found."
                                    />
                                )}

                                {transactions.map((transaction) => (
                                    <TableRow key={transaction.id}>
                                        <TableCell>{transaction.id}</TableCell>

                                        <TableCell>
                                            {transaction.transaction_date}
                                        </TableCell>

                                        <TableCell>
                                            {transaction.branch.name}
                                        </TableCell>

                                        <TableCell>
                                            <span
                                                className={`rounded-full px-3 py-1 text-xs font-medium capitalize ${getTypeColor(transaction.type)}`}
                                            >
                                                {transaction.type}
                                            </span>
                                        </TableCell>

                                        <TableCell className="max-w-xs break-words whitespace-normal">
                                            {transaction.description}
                                        </TableCell>

                                        <TableCell
                                            className={`text-right font-medium whitespace-nowrap ${
                                                transaction.type === 'income'
                                                    ? 'text-green-600 dark:text-green-400'
                                                    : 'text-red-600 dark:text-red-400'
                                            }`}
                                        >
                                            {transaction.type === 'income'
                                                ? '+'
                                                : '-'}

                                            {formatAmount(transaction.amount)}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                </div>
            </div>
        </>
    );
}

TransactionIndex.layout = {
    breadcrumbs: [
        {
            title: 'Financial Management',
            href: '/transactions',
        },
    ],
};
