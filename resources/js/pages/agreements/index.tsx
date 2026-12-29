import { Head, Link, router } from '@inertiajs/react';
import { Eye, Pencil, Plus } from 'lucide-react';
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
import {
    Table,
    TableBody,
    TableCell,
    TableEmpty,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { Agreement } from '@/types/agreement';

type Props = {
    agreements: Agreement[];
    canCreate: boolean;
    canManage: boolean;
};

function getStatusColor(status: string) {
    if (status === 'active') {
        return 'text-emerald-600 dark:text-emerald-400';
    }

    if (status === 'completed') {
        return 'text-blue-600 dark:text-blue-400';
    }

    if (status === 'cancelled') {
        return 'text-red-600 dark:text-red-400';
    }

    return 'text-muted-foreground';
}

export default function AgreementIndex({
    agreements,
    canCreate,
    canManage,
}: Props) {
    const [selectedAgreement, setSelectedAgreement] =
        useState<Agreement | null>(null);

    const [action, setAction] = useState<'cancel' | 'complete'>('cancel');

    const [processing, setProcessing] = useState(false);

    const [actionError, setActionError] = useState('');

    // Confirm cancellation or completion

    function confirmAction() {
        if (!selectedAgreement || !canManage || processing) {
            return;
        }

        if (
            selectedAgreement.status !== 'active' ||
            selectedAgreement.type !== 'rent'
        ) {
            return;
        }

        setProcessing(true);
        setActionError('');

        router.patch(
            `/agreements/${selectedAgreement.id}/${action}`,
            {},
            {
                preserveScroll: true,
                preserveState: true,

                onSuccess: () => {
                    setSelectedAgreement(null);
                },

                onError: (errors) => {
                    setActionError(
                        String(
                            errors.agreement ||
                                'Could not update the agreement.',
                        ),
                    );
                },

                onFinish: () => {
                    setProcessing(false);
                },
            },
        );
    }

    return (
        <>
            <Head title="Agreements" />

            <div className="flex flex-col gap-6 p-6">
                <div className="flex items-center justify-between gap-4">
                    <h1 className="text-2xl font-semibold">Agreements</h1>

                    {canCreate && (
                        <Button asChild>
                            <Link href="/agreements/create">
                                <Plus />
                                Add Agreement
                            </Link>
                        </Button>
                    )}
                </div>

                {/* Agreements table */}

                <div className="overflow-hidden rounded-xl border bg-card">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>ID</TableHead>
                                <TableHead>Property</TableHead>
                                <TableHead>Customer</TableHead>
                                <TableHead>Employee</TableHead>
                                <TableHead>Type</TableHead>
                                <TableHead>Amount</TableHead>
                                <TableHead>Agreement Date</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Actions</TableHead>
                            </TableRow>
                        </TableHeader>

                        <TableBody>
                            {agreements.length === 0 && (
                                <TableEmpty
                                    colSpan={9}
                                    message="No agreements found."
                                />
                            )}

                            {agreements.map((agreement) => (
                                <TableRow key={agreement.id}>
                                    <TableCell>{agreement.id}</TableCell>

                                    <TableCell>
                                        {agreement.property.title}
                                    </TableCell>

                                    <TableCell>
                                        {agreement.customer.name}
                                    </TableCell>

                                    <TableCell>
                                        {agreement.user?.name || '—'}
                                    </TableCell>

                                    <TableCell className="capitalize">
                                        {agreement.type}
                                    </TableCell>

                                    <TableCell className="whitespace-nowrap">
                                        {Number(
                                            agreement.amount,
                                        ).toLocaleString('en-US')}{' '}
                                        IQD
                                    </TableCell>

                                    <TableCell>
                                        {agreement.agreement_date}
                                    </TableCell>

                                    <TableCell>
                                        <span
                                            className={
                                                'font-medium capitalize ' +
                                                getStatusColor(agreement.status)
                                            }
                                        >
                                            {agreement.status}
                                        </span>
                                    </TableCell>

                                    <TableCell>
                                        <div className="flex items-center gap-2">
                                            {/* View agreement */}

                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link
                                                    href={`/agreements/${agreement.id}`}
                                                >
                                                    <Eye />
                                                    View
                                                </Link>
                                            </Button>

                                            {/* Management actions */}

                                            {canManage &&
                                                agreement.status === 'active' &&
                                                agreement.type === 'rent' && (
                                                    <>
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            asChild
                                                        >
                                                            <Link
                                                                href={`/agreements/${agreement.id}/edit`}
                                                            >
                                                                <Pencil />
                                                                Edit
                                                            </Link>
                                                        </Button>

                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() => {
                                                                setActionError(
                                                                    '',
                                                                );

                                                                setAction(
                                                                    'complete',
                                                                );

                                                                setSelectedAgreement(
                                                                    agreement,
                                                                );
                                                            }}
                                                        >
                                                            Complete
                                                        </Button>

                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            variant="destructive"
                                                            onClick={() => {
                                                                setActionError(
                                                                    '',
                                                                );

                                                                setAction(
                                                                    'cancel',
                                                                );

                                                                setSelectedAgreement(
                                                                    agreement,
                                                                );
                                                            }}
                                                        >
                                                            Cancel
                                                        </Button>
                                                    </>
                                                )}
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>

                <p className="text-sm text-muted-foreground">
                    Total agreements: {agreements.length}
                </p>
            </div>

            {/* Agreement confirmation dialog */}

            <Dialog
                open={selectedAgreement !== null}
                onOpenChange={(open) => {
                    if (!open && !processing) {
                        setSelectedAgreement(null);
                        setActionError('');
                    }
                }}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {action === 'cancel'
                                ? 'Cancel Agreement?'
                                : 'Complete Agreement?'}
                        </DialogTitle>

                        <DialogDescription>
                            Are you sure you want to {action} the rental
                            agreement for {selectedAgreement?.property.title}?
                            The property will become available if there are no
                            other conflicting agreements.
                        </DialogDescription>
                    </DialogHeader>

                    {actionError && (
                        <p role="alert" className="text-sm text-destructive">
                            {actionError}
                        </p>
                    )}

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={processing}
                            onClick={() => setSelectedAgreement(null)}
                        >
                            Go Back
                        </Button>

                        <Button
                            type="button"
                            variant={
                                action === 'cancel' ? 'destructive' : 'default'
                            }
                            disabled={processing || !canManage}
                            onClick={confirmAction}
                        >
                            {processing
                                ? 'Processing...'
                                : action === 'cancel'
                                  ? 'Cancel Agreement'
                                  : 'Complete Agreement'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

AgreementIndex.layout = {
    breadcrumbs: [
        {
            title: 'Agreements',
            href: '/agreements',
        },
    ],
};
