import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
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
import { usePermission } from '@/hooks/use-permission';
import { create, destroy, edit, index } from '@/routes/properties';
import type { PropertyListItem } from '@/types/property';

type Props = {
    properties: PropertyListItem[];
    canCreate: boolean;
};

function getStatusColor(status: string) {
    if (status === 'available') {
        return 'text-emerald-600 dark:text-emerald-400';
    }

    if (status === 'rented') {
        return 'text-blue-600 dark:text-blue-400';
    }

    if (status === 'sold') {
        return 'text-red-600 dark:text-red-400';
    }

    return 'text-muted-foreground';
}

export default function PropertyIndex({ properties, canCreate }: Props) {
    const { can } = usePermission();
    const canEdit = can('properties.edit');
    const canDelete = can('properties.delete');
    const showActions = canEdit || canDelete;

    const [selectedProperty, setSelectedProperty] =
        useState<PropertyListItem | null>(null);
    const [deleting, setDeleting] = useState(false);
    const [deleteError, setDeleteError] = useState('');

    async function confirmDelete() {
        if (!selectedProperty || !canDelete || deleting) {
            return;
        }

        setDeleting(true);
        setDeleteError('');

        try {
            const token = document.cookie
                .split('; ')
                .find((cookie) => cookie.startsWith('XSRF-TOKEN='))
                ?.slice('XSRF-TOKEN='.length);

            if (!token) {
                setDeleteError('Refresh the page and try again.');
                return;
            }

            const response = await fetch(destroy.url(selectedProperty.id), {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': decodeURIComponent(token),
                },
            });

            const result = await response.json();

            if (!response.ok) {
                setDeleteError(
                    result.message || 'Could not delete this property.',
                );
                return;
            }

            setSelectedProperty(null);
            toast.success('Property deleted successfully.');
            router.reload({ only: ['properties'] });
        } catch {
            setDeleteError(
                'Could not confirm deletion. Refresh the page to check.',
            );
        } finally {
            setDeleting(false);
        }
    }

    return (
        <>
            <Head title="Properties" />

            <div className="flex flex-col gap-6 p-6">
                <div className="flex items-center justify-between gap-4">
                    <h1 className="text-2xl font-semibold">Properties</h1>

                    {canCreate && (
                        <Button asChild>
                            <Link href={create()}>
                                <Plus />
                                Add Property
                            </Link>
                        </Button>
                    )}
                </div>

                <div className="overflow-hidden rounded-xl border bg-card">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>ID</TableHead>
                                <TableHead>Property Title</TableHead>
                                <TableHead>Branch ID</TableHead>
                                <TableHead>Type</TableHead>
                                <TableHead>Purpose</TableHead>
                                <TableHead>Area</TableHead>
                                <TableHead>Price</TableHead>
                                <TableHead>Status</TableHead>
                                {showActions && <TableHead>Actions</TableHead>}
                            </TableRow>
                        </TableHeader>

                        <TableBody>
                            {properties.length === 0 && (
                                <TableEmpty
                                    colSpan={showActions ? 9 : 8}
                                    message="No properties found."
                                />
                            )}

                            {properties.map((property) => (
                                <TableRow key={property.id}>
                                    <TableCell>{property.id}</TableCell>
                                    <TableCell>{property.title}</TableCell>
                                    <TableCell>{property.branch_id}</TableCell>
                                    <TableCell className="capitalize">
                                        {property.type}
                                    </TableCell>
                                    <TableCell className="capitalize">
                                        {property.purpose}
                                    </TableCell>
                                    <TableCell className="whitespace-nowrap">
                                        {Number(property.area)} m²
                                    </TableCell>
                                    <TableCell className="whitespace-nowrap">
                                        {Number(property.price).toLocaleString(
                                            'en-US',
                                        )}{' '}
                                        IQD
                                    </TableCell>
                                    <TableCell>
                                        <span
                                            className={
                                                'capitalize ' +
                                                getStatusColor(property.status)
                                            }
                                        >
                                            {property.status}
                                        </span>
                                    </TableCell>
                                    {showActions && (
                                        <TableCell>
                                            <div className="flex items-center gap-2">
                                                {canEdit && (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        asChild
                                                    >
                                                        <Link
                                                            href={edit(
                                                                property.id,
                                                            )}
                                                        >
                                                            <Pencil />
                                                            Edit
                                                        </Link>
                                                    </Button>
                                                )}
                                                {canDelete && (
                                                    <Button
                                                        type="button"
                                                        variant="destructive"
                                                        size="sm"
                                                        onClick={() => {
                                                            setDeleteError('');
                                                            setSelectedProperty(
                                                                property,
                                                            );
                                                        }}
                                                    >
                                                        Delete
                                                    </Button>
                                                )}
                                            </div>
                                        </TableCell>
                                    )}
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>

                <p className="text-sm text-muted-foreground">
                    Total properties: {properties.length}
                </p>
            </div>

            <Dialog
                open={selectedProperty !== null}
                onOpenChange={(open) => {
                    if (!open && !deleting) {
                        setSelectedProperty(null);
                        setDeleteError('');
                    }
                }}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Delete property?</DialogTitle>
                        <DialogDescription>
                            You are about to delete “{selectedProperty?.title}”{' '}
                            (ID {selectedProperty?.id}). This cannot be undone.
                        </DialogDescription>
                    </DialogHeader>

                    {deleteError && (
                        <p role="alert" className="text-sm text-destructive">
                            {deleteError}
                        </p>
                    )}

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={deleting}
                            onClick={() => setSelectedProperty(null)}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            disabled={deleting || !canDelete}
                            onClick={confirmDelete}
                        >
                            {deleting ? 'Deleting...' : 'Delete Property'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

PropertyIndex.layout = {
    breadcrumbs: [
        {
            title: 'Properties',
            href: index().url,
        },
    ],
};
