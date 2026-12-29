import { Head, router, useForm } from '@inertiajs/react';
import { FormActions } from '@/components/forms/form-actions';
import { FormField } from '@/components/forms/form-field';
import { FormSection } from '@/components/forms/form-section';

type Branch = {
    id: number;
    name: string;
    address: string;
    phone: string | null;
};

type Props = {
    branch: Branch;
};

export default function BranchEdit({ branch }: Props) {
    const { data, setData, put, processing, errors } = useForm({
        name: branch.name,
        address: branch.address,
        phone: branch.phone ?? '',
    });

    return (
        <>
            <Head title="Edit Branch" />

            <div className="flex flex-col gap-6 p-6">
                <h1 className="text-2xl font-semibold">Edit Branch</h1>

                <form
                    className="space-y-6"
                    onSubmit={(e) => {
                        e.preventDefault();
                        put(`/branches/${branch.id}`);
                    }}
                >
                    <FormSection
                        title="Branch Information"
                        description="Update the branch details and contact information."
                    >
                        <FormField
                            name="name"
                            label="Branch Name"
                            type="text"
                            placeholder="Enter branch name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            maxLength={150}
                            error={errors.name}
                            required
                        />

                        <FormField
                            name="phone"
                            label="Phone Number (Optional)"
                            type="tel"
                            placeholder="Enter phone number"
                            value={data.phone}
                            onChange={(e) => setData('phone', e.target.value)}
                            maxLength={30}
                            error={errors.phone}
                        />

                        <div className="md:col-span-2">
                            <FormField
                                name="address"
                                label="Address"
                                type="text"
                                placeholder="Enter branch address"
                                value={data.address}
                                onChange={(e) =>
                                    setData('address', e.target.value)
                                }
                                maxLength={255}
                                error={errors.address}
                                required
                            />
                        </div>
                    </FormSection>

                    <FormActions
                        submitLabel="Update Branch"
                        processing={processing}
                        onCancel={() => router.visit('/branches')}
                    />
                </form>
            </div>
        </>
    );
}

BranchEdit.layout = {
    breadcrumbs: [
        {
            title: 'Branches',
            href: '/branches',
        },
        {
            title: 'Edit Branch',
        },
    ],
};
