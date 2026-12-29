import { Head, Link } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

type BranchRow = {
    id: number;
    name: string;
    address: string;
    phone: string | null;
    users_count: number;
    properties_count: number;
};

type Props = {
    branches: BranchRow[];
};

export default function BranchIndex({ branches }: Props) {
    return (
        <>
            <Head title="Branches" />

            <div className="flex flex-col gap-6 p-6">
                <div className="flex items-center justify-between gap-4">
                    <h1 className="text-2xl font-semibold">Branches</h1>
                    <Button asChild>
                        <Link href="/branches/create">
                            <Plus />
                            Add Branch
                        </Link>
                    </Button>
                </div>

                <div className="overflow-hidden rounded-xl border bg-card">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>ID</TableHead>
                                <TableHead>Branch Name</TableHead>
                                <TableHead>Address</TableHead>
                                <TableHead>Phone</TableHead>
                                <TableHead>Users</TableHead>
                                <TableHead>Properties</TableHead>
                                <TableHead>Actions</TableHead>
                            </TableRow>
                        </TableHeader>

                        <TableBody>
                            {branches.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={7}
                                        className="h-32 text-center text-muted-foreground"
                                    >
                                        No branches found.
                                    </TableCell>
                                </TableRow>
                            )}

                            {branches.map((branch) => (
                                <TableRow key={branch.id}>
                                    <TableCell>{branch.id}</TableCell>

                                    <TableCell>{branch.name}</TableCell>

                                    <TableCell>{branch.address}</TableCell>

                                    <TableCell>{branch.phone ?? '—'}</TableCell>

                                    <TableCell>{branch.users_count}</TableCell>

                                    <TableCell>
                                        {branch.properties_count}
                                    </TableCell>
                                    <TableCell>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            asChild
                                        >
                                            <Link
                                                href={`/branches/${branch.id}/edit`}
                                            >
                                                <Pencil />
                                                Edit
                                            </Link>
                                        </Button>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>

                <p className="text-sm text-muted-foreground">
                    Total branches: {branches.length}
                </p>
            </div>
        </>
    );
}

BranchIndex.layout = {
    breadcrumbs: [
        {
            title: 'Branches',
            href: '/branches',
        },
    ],
};
