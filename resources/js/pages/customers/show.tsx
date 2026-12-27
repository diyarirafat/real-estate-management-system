import { Head, Link } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import { FormSection } from '@/components/forms/form-section';
import { Button } from '@/components/ui/button';
import type { Customer } from '@/types/customer';

type Props = {
    customer: Customer;
    agreementCount: number;
};

export default function CustomerShow({ customer, agreementCount }: Props) {
    return (
        <>
            <Head title="Customer Details" />

            <div className="flex flex-col gap-6 p-6">
                <div className="flex items-center justify-between gap-4">
                    <h1 className="text-2xl font-semibold">Customer Details</h1>

                    <Button asChild variant="outline">
                        <Link href={`/customers/${customer.id}/edit`}>
                            <Pencil />
                            Edit Customer
                        </Link>
                    </Button>
                </div>

                <FormSection
                    title="Customer Information"
                    description="Personal and contact information."
                >
                    <div>
                        <p className="text-sm text-muted-foreground">
                            Customer ID
                        </p>

                        <p className="font-medium">{customer.id}</p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">
                            Full Name
                        </p>

                        <p className="font-medium">{customer.name}</p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">
                            Phone Number
                        </p>

                        <p className="font-medium">{customer.phone}</p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">Address</p>

                        <p className="font-medium">
                            {customer.address || 'Not provided'}
                        </p>
                    </div>
                </FormSection>

                <FormSection
                    title="Agreements"
                    description="Agreements associated with this customer."
                >
                    <div>
                        <p className="text-sm text-muted-foreground">
                            Total Agreements
                        </p>

                        <p className="text-2xl font-semibold">
                            {agreementCount}
                        </p>
                    </div>

                    {agreementCount > 0 && (
                        <div>
                            <p className="text-sm text-muted-foreground">
                                Deletion Status
                            </p>

                            <p className="font-medium text-destructive">
                                Cannot delete a customer with linked agreements.
                            </p>
                        </div>
                    )}
                </FormSection>
            </div>
        </>
    );
}

CustomerShow.layout = {
    breadcrumbs: [
        {
            title: 'Customers',
            href: '/customers',
        },
        {
            title: 'Customer Details',
        },
    ],
};
