import { Head, router, useForm } from '@inertiajs/react';
import { FormActions } from '@/components/forms/form-actions';
import { FormField } from '@/components/forms/form-field';
import { FormSection } from '@/components/forms/form-section';

export default function BranchCreate() {
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        address: '',
        phone: '',
    });

    return (
        <>
            <Head title="Create Branch" />

            <div className="flex flex-col gap-6 p-6">
                <h1 className="text-2xl font-semibold">Create Branch</h1>

                <form
                    className="space-y-6"
                    onSubmit={(e) => {
                        e.preventDefault();
                        post('/branches');
                    }}
                >
                    <FormSection
                        title="Branch Information"
                        description="Enter the branch details and contact information."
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
                        submitLabel="Create Branch"
                        processing={processing}
                        onCancel={() => router.visit('/branches')}
                    />
                </form>
            </div>
        </>
    );
}

BranchCreate.layout = {
    breadcrumbs: [
        {
            title: 'Branches',
            href: '/branches',
        },
        {
            title: 'Create Branch',
            href: '/branches/create',
        },
    ],
};
