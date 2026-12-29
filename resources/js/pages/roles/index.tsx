import { Head, useForm } from '@inertiajs/react';
import { Lock, Save } from 'lucide-react';
import { Button } from '@/components/ui/button';

type Permission = {
    id: number;
    name: string;
};

type Role = {
    id: number;
    name: string;
    users_count: number;
    permissions: number[];
    can_edit: boolean;
};

type Props = {
    roles: Role[];
    permissions: Permission[];
};

const permissionLabels: Record<string, string> = {
    'users.manage': 'Manage Users',
    'roles.manage': 'Manage Roles',
    'branches.manage': 'Manage Branches',
    'properties.view': 'View Properties',
    'properties.create': 'Create Properties',
    'properties.edit': 'Edit Properties',
    'properties.delete': 'Delete Properties',
    'customers.manage': 'Manage Customers',
    'agreements.create': 'View and Create Agreements',
    'agreements.manage': 'View and Manage Agreements',
    'finance.view': 'View Finance',
    'finance.manage': 'Manage Finance',
    'dashboard.view': 'View Dashboard',
};

const restrictedPermissions = [
    'users.manage',
    'roles.manage',
    'branches.manage',
];

function RoleCard({
    role,
    permissions,
}: {
    role: Role;
    permissions: Permission[];
}) {
    const {
        data,
        setData,
        put,
        processing,
        errors,
        isDirty,
        setDefaults,
        recentlySuccessful,
    } = useForm({
        permissions: role.permissions,
    });

    const isStaff = ['Branch Manager', 'Employee'].includes(role.name);

    function togglePermission(id: number) {
        const selected = data.permissions.includes(id);

        setData(
            'permissions',
            selected
                ? data.permissions.filter((value) => value !== id)
                : [...data.permissions, id],
        );
    }

    function savePermissions() {
        put(`/roles/${role.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                setDefaults('permissions', data.permissions);
            },
        });
    }

    return (
        <div className="flex flex-col rounded-xl border bg-card shadow-sm">
            <div className="flex items-center justify-between border-b p-5">
                <div>
                    <h2 className="text-lg font-semibold">{role.name}</h2>

                    <p className="text-sm text-muted-foreground">
                        {role.users_count} users
                    </p>
                </div>

                {!role.can_edit && (
                    <div className="flex items-center gap-2 text-sm text-muted-foreground">
                        <Lock className="size-4" />
                        Protected
                    </div>
                )}
            </div>

            <div className="flex flex-1 flex-col gap-1 p-4">
                {permissions.map((permission) => {
                    const locked =
                        !role.can_edit ||
                        permission.name === 'dashboard.view' ||
                        (isStaff &&
                            restrictedPermissions.includes(permission.name));

                    return (
                        <label
                            key={permission.id}
                            className={`flex items-center justify-between gap-3 rounded-lg px-3 py-2.5 ${
                                locked
                                    ? 'cursor-not-allowed text-muted-foreground'
                                    : 'cursor-pointer hover:bg-muted'
                            }`}
                        >
                            <span className="flex items-center gap-3 text-sm">
                                <input
                                    type="checkbox"
                                    className="size-4 accent-emerald-600"
                                    checked={data.permissions.includes(
                                        permission.id,
                                    )}
                                    disabled={locked || processing}
                                    onChange={() =>
                                        togglePermission(permission.id)
                                    }
                                />

                                {permissionLabels[permission.name] ??
                                    permission.name}
                            </span>

                            {locked && <Lock className="size-3.5 shrink-0" />}
                        </label>
                    );
                })}
            </div>

            <div className="space-y-3 border-t p-5">
                <p className="text-sm text-muted-foreground">
                    {data.permissions.length} of {permissions.length}{' '}
                    permissions
                </p>

                {errors.permissions && (
                    <p className="text-sm text-destructive" role="alert">
                        {errors.permissions}
                    </p>
                )}

                {recentlySuccessful && !isDirty && (
                    <p className="text-sm text-emerald-600 dark:text-emerald-400">
                        Permissions updated successfully.
                    </p>
                )}

                {role.can_edit && (
                    <Button
                        type="button"
                        className="w-full"
                        onClick={savePermissions}
                        disabled={processing || !isDirty}
                    >
                        <Save className="size-4" />
                        {processing ? 'Saving...' : 'Save Changes'}
                    </Button>
                )}
            </div>
        </div>
    );
}

export default function RoleIndex({ roles, permissions }: Props) {
    return (
        <>
            <Head title="Roles & Permissions" />
            <div className="flex flex-col gap-6 p-6">
                <div>
                    <h1 className="text-2xl font-semibold">
                        Roles & Permissions
                    </h1>

                    <p className="mt-1 text-sm text-muted-foreground">
                        Manage access permissions for each user role.
                    </p>
                </div>

                <div className="grid grid-cols-1 gap-5 md:grid-cols-2 2xl:grid-cols-4">
                    {roles.map((role) => (
                        <RoleCard
                            key={role.id}
                            role={role}
                            permissions={permissions}
                        />
                    ))}
                </div>
            </div>
        </>
    );
}

RoleIndex.layout = {
    breadcrumbs: [
        {
            title: 'Roles & Permissions',
            href: '/roles',
        },
    ],
};
