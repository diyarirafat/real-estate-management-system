import { Form, Head, router } from '@inertiajs/react';
import { FormActions } from '@/components/forms/form-actions';
import { FormField } from '@/components/forms/form-field';
import { FormSection } from '@/components/forms/form-section';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';

type Role = {
    id: number;
    name: string;
};

type Branch = {
    id: number;
    name: string;
};

type Props = {
    roles: Role[];
    branches: Branch[];
};

export default function CreateUser({ roles, branches }: Props) {
    return (
        <>
            <Head title="Create User" />

            <div className="flex flex-col gap-6 p-6">
                <h1 className="text-2xl font-semibold">Create User</h1>

                <Form action="/users" method="post">
                    {({ errors, processing }) => (
                        <div className="space-y-6">
                            <FormSection
                                title="Personal Information"
                                description="Enter the user's personal details."
                            >
                                <FormField
                                    name="name"
                                    label="Full Name"
                                    placeholder="Enter full name"
                                    error={errors.name}
                                    required
                                />

                                <FormField
                                    name="email"
                                    label="Email Address"
                                    type="email"
                                    placeholder="Enter email address"
                                    error={errors.email}
                                    required
                                />

                                <FormField
                                    name="phone"
                                    label="Phone Number"
                                    type="tel"
                                    placeholder="Enter phone number"
                                    error={errors.phone}
                                />
                            </FormSection>

                            <FormSection
                                title="Account Information"
                                description="Set the login password."
                            >
                                <FormField
                                    name="password"
                                    label="Password"
                                    type="password"
                                    autoComplete="new-password"
                                    placeholder="Enter password"
                                    error={errors.password}
                                    required
                                />

                                <FormField
                                    name="password_confirmation"
                                    label="Confirm Password"
                                    type="password"
                                    autoComplete="new-password"
                                    placeholder="Confirm password"
                                    error={errors.password_confirmation}
                                    required
                                />
                            </FormSection>

                            <FormSection
                                title="Role and Branch"
                                description="Assign the user's role and branch."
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
                                        className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                        required
                                        defaultValue=""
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
                                        className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                        required
                                        defaultValue=""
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
                                submitLabel="Create User"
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

CreateUser.layout = {
    breadcrumbs: [
        {
            title: 'Users',
            href: '/users',
        },
        {
            title: 'Create User',
            href: '/users/create',
        },
    ],
};
