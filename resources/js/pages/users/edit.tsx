import { Form, Head, router } from '@inertiajs/react';
import { FormActions } from '@/components/forms/form-actions';
import { FormField } from '@/components/forms/form-field';
import { FormSection } from '@/components/forms/form-section';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';

type User = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    role_id: number;
    branch_id: number | null;
};

type Role = {
    id: number;
    name: string;
};

type Branch = {
    id: number;
    name: string;
};

type Props = {
    user: User;
    roles: Role[];
    branches: Branch[];
};

export default function EditUser({ user, roles, branches }: Props) {
    return (
        <>
            <Head title="Edit User" />

            <div className="flex flex-col gap-6 p-6">
                <h1 className="text-2xl font-semibold">Edit User</h1>

                <Form action={`/users/${user.id}`} method="put">
                    {({ errors, processing }) => (
                        <div className="space-y-6">
                            <FormSection
                                title="Personal Information"
                                description="Update the user's personal details."
                            >
                                <FormField
                                    name="name"
                                    label="Full Name"
                                    defaultValue={user.name}
                                    error={errors.name}
                                    required
                                />

                                <FormField
                                    name="email"
                                    label="Email Address"
                                    type="email"
                                    defaultValue={user.email}
                                    error={errors.email}
                                    required
                                />

                                <FormField
                                    name="phone"
                                    label="Phone Number"
                                    type="tel"
                                    defaultValue={user.phone ?? ''}
                                    error={errors.phone}
                                />
                            </FormSection>

                            <FormSection
                                title="Role and Branch"
                                description="Update the user's role and branch."
                            >
                                <div className="grid content-start gap-2">
                                    <Label htmlFor="role_id">
                                        Role
                                        <span className="text-destructive">
                                            *
                                        </span>
                                    </Label>

                                    <select
                                        id="role_id"
                                        name="role_id"
                                        defaultValue={user.role_id}
                                        className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                        required
                                    >
                                        <option value="">Select role</option>

                                        {roles.map((role) => (
                                            <option
                                                key={role.id}
                                                value={role.id}
                                            >
                                                {role.name}
                                            </option>
                                        ))}
                                    </select>

                                    <InputError message={errors.role_id} />
                                </div>

                                <div className="grid content-start gap-2">
                                    <Label htmlFor="branch_id">
                                        Branch
                                        <span className="text-destructive">
                                            *
                                        </span>
                                    </Label>

                                    <select
                                        id="branch_id"
                                        name="branch_id"
                                        defaultValue={user.branch_id ?? ''}
                                        className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                        required
                                    >
                                        <option value="">Select branch</option>

                                        {branches.map((branch) => (
                                            <option
                                                key={branch.id}
                                                value={branch.id}
                                            >
                                                {branch.name}
                                            </option>
                                        ))}
                                    </select>

                                    <InputError message={errors.branch_id} />
                                </div>
                            </FormSection>

                            <FormActions
                                submitLabel="Update User"
                                processing={processing}
                                onCancel={() => router.visit('/users')}
                            />
                        </div>
                    )}
                </Form>
            </div>
        </>
    );
}

EditUser.layout = {
    breadcrumbs: [
        {
            title: 'Users',
            href: '/users',
        },
        {
            title: 'Edit User',
        },
    ],
};
