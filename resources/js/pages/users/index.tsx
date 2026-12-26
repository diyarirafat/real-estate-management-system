import { Head } from '@inertiajs/react';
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
                <h1 className="text-2xl font-semibold">Users</h1>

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
                            </TableRow>
                        </TableHeader>

                        <TableBody>
                            {users.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={6}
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
