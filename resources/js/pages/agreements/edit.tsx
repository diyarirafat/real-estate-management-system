import { Head, router, useForm } from '@inertiajs/react';
import { FormActions } from '@/components/forms/form-actions';
import { FormField } from '@/components/forms/form-field';
import { FormSection } from '@/components/forms/form-section';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import type { Agreement, AgreementCustomer } from '@/types/agreement';

type Props = {
    agreement: Agreement;
    customers: AgreementCustomer[];
};

export default function AgreementEdit({ agreement, customers }: Props) {
    const { data, setData, put, processing, errors } = useForm({
        customer_id: String(agreement.customer_id),
        amount: String(agreement.amount),
        agreement_date: agreement.agreement_date,
        start_date: agreement.start_date ?? '',
        end_date: agreement.end_date ?? '',
        notes: agreement.notes ?? '',
    });

    return (
        <>
            <Head title="Edit Agreement" />

            <div className="flex flex-col gap-6 p-6">
                <h1 className="text-2xl font-semibold">Edit Agreement</h1>

                <form
                    className="space-y-6"
                    onSubmit={(e) => {
                        e.preventDefault();

                        put(`/agreements/${agreement.id}`);
                    }}
                >
                    {/* Agreement Information */}

                    <FormSection
                        title="Agreement Information"
                        description="Update the customer and agreement information."
                    >
                        {/* Property */}

                        <FormField
                            name="property"
                            label="Property"
                            type="text"
                            value={agreement.property.title}
                            readOnly
                        />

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
                        </div>

                        {/* Agreement Type */}

                        <FormField
                            name="type"
                            label="Agreement Type"
                            type="text"
                            value={agreement.type === 'sale' ? 'Sale' : 'Rent'}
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
                        description="Update the agreement date and rental period."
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

                        {agreement.type === 'rent' && (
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
                        description="Update any additional information about the agreement."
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
                        submitLabel="Update Agreement"
                        processing={processing}
                        onCancel={() => router.visit('/agreements')}
                    />
                </form>
            </div>
        </>
    );
}

AgreementEdit.layout = {
    breadcrumbs: [
        {
            title: 'Agreements',
            href: '/agreements',
        },
        {
            title: 'Edit Agreement',
        },
    ],
};
