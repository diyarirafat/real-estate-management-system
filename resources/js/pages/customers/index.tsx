import { Head, Link, router } from '@inertiajs/react';
import { Eye, Pencil, Plus, Search } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableEmpty,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { Customer } from '@/types/customer';

type Props = {
    customers: Customer[];
    search: string;
    canDelete: boolean;
};

export default function CustomerIndex({ customers, search, canDelete }: Props) {
    const [term, setTerm] = useState(search);

    const [selectedCustomer, setSelectedCustomer] = useState<Customer | null>(
        null,
    );

    const [deleting, setDeleting] = useState(false);

    const [deleteError, setDeleteError] = useState('');

    function confirmDelete() {
        if (!selectedCustomer || !canDelete || deleting) {
            return;
        }

        setDeleting(true);
        setDeleteError('');

        router.delete(`/customers/${selectedCustomer.id}`, {
            preserveScroll: true,
            preserveState: true,

            onSuccess: () => {
                setSelectedCustomer(null);
            },

            onError: (errors) => {
                setDeleteError(
                    String(
                        errors.customer || 'Could not delete this customer.',
                    ),
                );
            },

            onFinish: () => {
                setDeleting(false);
            },
        });
    }

    return (
        <>
            <Head title="Customers" />

            <div className="flex flex-col gap-6 p-6">
                <div className="flex items-center justify-between gap-4">
                    <h1 className="text-2xl font-semibold">Customers</h1>

                    <Button asChild>
                        <Link href="/customers/create">
                            <Plus />
                            Add Customer
                        </Link>
                    </Button>
                </div>

                {/* Search customers */}

                <form
                    className="flex flex-wrap items-center gap-2"
                    onSubmit={(e) => {
                        e.preventDefault();

                        router.get(
                            '/customers',
                            term.trim() ? { search: term.trim() } : {},
                        );
                    }}
                >
                    <Input
                        type="search"
                        className="max-w-sm"
                        placeholder="Search by name, phone or address"
                        aria-label="Search customers"
                        value={term}
                        onChange={(e) => setTerm(e.target.value)}
                    />

                    <Button type="submit" variant="outline">
                        <Search />
                        Search
                    </Button>

                    {search && (
                        <Button variant="ghost" asChild>
                            <Link href="/customers">Clear</Link>
                        </Button>
                    )}
                </form>

                {/* Customers table */}

                <div className="overflow-hidden rounded-xl border bg-card">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>ID</TableHead>
                                <TableHead>Customer Name</TableHead>
                                <TableHead>Phone</TableHead>
                                <TableHead>Address</TableHead>
                                <TableHead>Actions</TableHead>
                            </TableRow>
                        </TableHeader>

                        <TableBody>
                            {customers.length === 0 && (
                                <TableEmpty
                                    colSpan={5}
                                    message={
                                        search
                                            ? 'No matching customers.'
                                            : 'No customers found.'
                                    }
                                />
                            )}

                            {customers.map((customer) => (
                                <TableRow key={customer.id}>
                                    <TableCell>{customer.id}</TableCell>

                                    <TableCell>{customer.name}</TableCell>

                                    <TableCell>{customer.phone}</TableCell>

                                    <TableCell>
                                        {customer.address || '—'}
                                    </TableCell>

                                    <TableCell>
                                        <div className="flex items-center gap-2">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link
                                                    href={`/customers/${customer.id}`}
                                                >
                                                    <Eye />
                                                    View
                                                </Link>
                                            </Button>

                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link
                                                    href={`/customers/${customer.id}/edit`}
                                                >
                                                    <Pencil />
                                                    Edit
                                                </Link>
                                            </Button>

                                            {canDelete && (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="destructive"
                                                    onClick={() => {
                                                        setDeleteError('');
                                                        setSelectedCustomer(
                                                            customer,
                                                        );
                                                    }}
                                                >
                                                    Delete
                                                </Button>
                                            )}
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>

                <p className="text-sm text-muted-foreground">
                    {search ? 'Matching customers' : 'Total customers'}:{' '}
                    {customers.length}
                </p>
            </div>

            {/* Delete confirmation dialog */}

            {canDelete && (
                <Dialog
                    open={selectedCustomer !== null}
                    onOpenChange={(open) => {
                        if (!open && !deleting) {
                            setSelectedCustomer(null);
                            setDeleteError('');
                        }
                    }}
                >
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>Delete Customer?</DialogTitle>

                            <DialogDescription>
                                Are you sure you want to delete{' '}
                                {selectedCustomer?.name}? This action cannot be
                                undone.
                            </DialogDescription>
                        </DialogHeader>

                        {deleteError && (
                            <p
                                role="alert"
                                className="text-sm text-destructive"
                            >
                                {deleteError}
                            </p>
                        )}

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                disabled={deleting}
                                onClick={() => setSelectedCustomer(null)}
                            >
                                Cancel
                            </Button>

                            <Button
                                type="button"
                                variant="destructive"
                                disabled={deleting}
                                onClick={confirmDelete}
                            >
                                {deleting ? 'Deleting...' : 'Delete Customer'}
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
            )}
        </>
    );
}

CustomerIndex.layout = {
    breadcrumbs: [
        {
            title: 'Customers',
            href: '/customers',
        },
    ],
};
