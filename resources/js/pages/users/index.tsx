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

type UserRow = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    is_active: boolean;
    role: {
        name: string;
    };
    branch: {
        name: string;
    } | null;
};

type Props = {
    users: UserRow[];
};

export default function UserIndex({ users }: Props) {
    return (
        <>
            <Head title="Users" />
            <div className="flex flex-col gap-6 p-6">
                <div className="flex items-center justify-between gap-4">
                    <h1 className="text-2xl font-semibold">Users</h1>

                    <Button asChild>
                        <Link href="/users/create">
                            <Plus />
                            Add User
                        </Link>
                    </Button>
                </div>

                <div className="overflow-hidden rounded-xl border bg-card">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Name</TableHead>
                                <TableHead>Email</TableHead>
                                <TableHead>Phone</TableHead>
                                <TableHead>Role</TableHead>
                                <TableHead>Branch</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Actions</TableHead>
                            </TableRow>
                        </TableHeader>

                        <TableBody>
                            {users.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={7}
                                        className="h-32 text-center text-muted-foreground"
                                    >
                                        No users found.
                                    </TableCell>
                                </TableRow>
                            )}

                            {users.map((user) => (
                                <TableRow key={user.id}>
                                    <TableCell>{user.name}</TableCell>

                                    <TableCell>{user.email}</TableCell>

                                    <TableCell>{user.phone ?? '—'}</TableCell>

                                    <TableCell>{user.role.name}</TableCell>

                                    <TableCell>
                                        {user.branch?.name ?? '—'}
                                    </TableCell>

                                    <TableCell>
                                        <span
                                            className={
                                                user.is_active
                                                    ? 'text-emerald-600 dark:text-emerald-400'
                                                    : 'text-red-600 dark:text-red-400'
                                            }
                                        >
                                            {user.is_active
                                                ? 'Active'
                                                : 'Inactive'}
                                        </span>
                                    </TableCell>
                                    <TableCell>
                                        {[
                                            'Branch Manager',
                                            'Employee',
                                        ].includes(user.role.name) && (
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                asChild
                                            >
                                                <Link
                                                    href={`/users/${user.id}/edit`}
                                                >
                                                    <Pencil />
                                                    Edit
                                                </Link>
                                            </Button>
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>
            </div>
        </>
    );
}

UserIndex.layout = {
    breadcrumbs: [
        {
            title: 'Users',
            href: '/users',
        },
    ],
};
