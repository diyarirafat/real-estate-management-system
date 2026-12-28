import { Head, router, useForm } from '@inertiajs/react';
import { FormActions } from '@/components/forms/form-actions';
import { FormField } from '@/components/forms/form-field';
import { FormSection } from '@/components/forms/form-section';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import type { AgreementCustomer, AvailableProperty } from '@/types/agreement';

type Props = {
    properties: AvailableProperty[];
    customers: AgreementCustomer[];
};

export default function AgreementCreate({ properties, customers }: Props) {
    const { data, setData, post, processing, errors } = useForm({
        property_id: '',
        customer_id: '',
        type: '',
        amount: '',
        agreement_date: '',
        start_date: '',
        end_date: '',
        notes: '',
    });

    // Select property and automatically fill its information

    function selectProperty(propertyId: string) {
        const property = properties.find(
            (property) => String(property.id) === propertyId,
        );

        setData({
            ...data,
            property_id: propertyId,
            type: property?.purpose ?? '',
            amount: property ? String(property.price) : '',
            start_date: '',
            end_date: '',
        });
    }

    return (
        <>
            <Head title="Create Agreement" />

            <div className="flex flex-col gap-6 p-6">
                <h1 className="text-2xl font-semibold">Create Agreement</h1>

                <form
                    className="space-y-6"
                    onSubmit={(e) => {
                        e.preventDefault();
                        post('/agreements');
                    }}
                >
                    {/* Agreement Information */}

                    <FormSection
                        title="Agreement Information"
                        description="Select the property and customer for this agreement."
                    >
                        {/* Property */}

                        <div className="grid content-start gap-2">
                            <Label htmlFor="property_id">
                                Property
                                <span className="text-destructive">*</span>
                            </Label>

                            <select
                                id="property_id"
                                name="property_id"
                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                value={data.property_id}
                                onChange={(e) => selectProperty(e.target.value)}
                                required
                            >
                                <option value="">Select Property</option>

                                {properties.map((property) => (
                                    <option
                                        key={property.id}
                                        value={property.id}
                                    >
                                        {property.title} — {property.purpose}
                                    </option>
                                ))}
                            </select>

                            <InputError message={errors.property_id} />

                            {properties.length === 0 && (
                                <p className="text-sm text-muted-foreground">
                                    No available properties found.
                                </p>
                            )}
                        </div>

                        {/* Customer */}

                        <div className="grid content-start gap-2">
                            <Label htmlFor="customer_id">
                                Customer
                                <span className="text-destructive">*</span>
                            </Label>

                            <select
                                id="customer_id"
                                name="customer_id"
                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                value={data.customer_id}
                                onChange={(e) =>
                                    setData('customer_id', e.target.value)
                                }
                                required
                            >
                                <option value="">Select Customer</option>

                                {customers.map((customer) => (
                                    <option
                                        key={customer.id}
                                        value={customer.id}
                                    >
                                        {customer.name} — {customer.phone}
                                    </option>
                                ))}
                            </select>

                            <InputError message={errors.customer_id} />

                            {customers.length === 0 && (
                                <p className="text-sm text-muted-foreground">
                                    No customers found.
                                </p>
                            )}
                        </div>

                        {/* Agreement Type */}

                        <FormField
                            name="type"
                            label="Agreement Type"
                            type="text"
                            placeholder="Select a property first"
                            value={
                                data.type === 'sale'
                                    ? 'Sale'
                                    : data.type === 'rent'
                                      ? 'Rent'
                                      : ''
                            }
                            error={errors.type}
                            readOnly
                        />

                        {/* Agreement Amount */}

                        <FormField
                            name="amount"
                            label="Agreement Amount (IQD)"
                            type="number"
                            min="0.01"
                            step="0.01"
                            placeholder="Enter agreement amount"
                            value={data.amount}
                            onChange={(e) => setData('amount', e.target.value)}
                            error={errors.amount}
                            required
                        />
                    </FormSection>

                    {/* Agreement Dates */}

                    <FormSection
                        title="Agreement Dates"
                        description="Enter the agreement date and rental period when applicable."
                    >
                        {/* Agreement Date */}

                        <FormField
                            name="agreement_date"
                            label="Agreement Date"
                            type="date"
                            value={data.agreement_date}
                            onChange={(e) =>
                                setData('agreement_date', e.target.value)
                            }
                            error={errors.agreement_date}
                            required
                        />

                        {/* Rental Dates */}

                        {data.type === 'rent' && (
                            <>
                                <FormField
                                    name="start_date"
                                    label="Rental Start Date"
                                    type="date"
                                    value={data.start_date}
                                    onChange={(e) =>
                                        setData('start_date', e.target.value)
                                    }
                                    error={errors.start_date}
                                    required
                                />

                                <FormField
                                    name="end_date"
                                    label="Rental End Date"
                                    type="date"
                                    value={data.end_date}
                                    onChange={(e) =>
                                        setData('end_date', e.target.value)
                                    }
                                    error={errors.end_date}
                                    required
                                />
                            </>
                        )}
                    </FormSection>

                    {/* Additional Information */}

                    <FormSection
                        title="Additional Information"
                        description="Add any additional information about the agreement."
                    >
                        <div className="grid content-start gap-2 md:col-span-2">
                            <Label htmlFor="notes">Notes (Optional)</Label>

                            <textarea
                                id="notes"
                                name="notes"
                                rows={4}
                                maxLength={5000}
                                placeholder="Enter agreement notes"
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                value={data.notes}
                                onChange={(e) =>
                                    setData('notes', e.target.value)
                                }
                            />

                            <InputError message={errors.notes} />
                        </div>
                    </FormSection>

                    {/* Form Buttons */}

                    <FormActions
                        submitLabel="Create Agreement"
                        processing={processing}
                        onCancel={() => router.visit('/agreements')}
                    />
                </form>
            </div>
        </>
    );
}

AgreementCreate.layout = {
    breadcrumbs: [
        {
            title: 'Agreements',
            href: '/agreements',
        },
        {
            title: 'Create Agreement',
            href: '/agreements/create',
        },
    ],
};
