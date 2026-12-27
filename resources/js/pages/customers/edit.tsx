import { Head, router, useForm } from '@inertiajs/react';
import { FormActions } from '@/components/forms/form-actions';
import { FormField } from '@/components/forms/form-field';
import { FormSection } from '@/components/forms/form-section';
import type { Customer } from '@/types/customer';

type Props = {
    customer: Customer;
};

export default function CustomerEdit({ customer }: Props) {
    const { data, setData, put, processing, errors } = useForm({
        name: customer.name,
        phone: customer.phone,
        address: customer.address ?? '',
    });

    return (
        <>
            <Head title="Edit Customer" />

            <div className="flex flex-col gap-6 p-6">
                <h1 className="text-2xl font-semibold">Edit Customer</h1>

                <form
                    className="space-y-6"
                    onSubmit={(e) => {
                        e.preventDefault();
                        put(`/customers/${customer.id}`);
                    }}
                >
                    <FormSection
                        title="Customer Information"
                        description="Update the customer's personal and contact information."
                    >
                        <FormField
                            name="name"
                            label="Full Name"
                            type="text"
                            placeholder="Enter customer name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            maxLength={255}
                            error={errors.name}
                            required
                        />

                        <FormField
                            name="phone"
                            label="Phone Number"
                            type="tel"
                            placeholder="Enter phone number"
                            value={data.phone}
                            onChange={(e) => setData('phone', e.target.value)}
                            maxLength={30}
                            error={errors.phone}
                            required
                        />

                        <div className="md:col-span-2">
                            <FormField
                                name="address"
                                label="Address (Optional)"
                                type="text"
                                placeholder="Enter customer address"
                                value={data.address}
                                onChange={(e) =>
                                    setData('address', e.target.value)
                                }
                                maxLength={255}
                                error={errors.address}
                            />
                        </div>
                    </FormSection>

                    <FormActions
                        submitLabel="Update Customer"
                        processing={processing}
                        onCancel={() => router.visit('/customers')}
                    />
                </form>
            </div>
        </>
    );
}

CustomerEdit.layout = {
    breadcrumbs: [
        {
            title: 'Customers',
            href: '/customers',
        },
        {
            title: 'Edit Customer',
        },
    ],
};
