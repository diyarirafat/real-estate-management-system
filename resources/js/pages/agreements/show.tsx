import { Head, Link } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import { FormSection } from '@/components/forms/form-section';
import { Button } from '@/components/ui/button';
import type { Agreement } from '@/types/agreement';

type Props = {
    agreement: Agreement;
    canManage: boolean;
};

function getStatusColor(status: string) {
    if (status === 'active') {
        return 'text-emerald-600 dark:text-emerald-400';
    }

    if (status === 'completed') {
        return 'text-blue-600 dark:text-blue-400';
    }

    if (status === 'cancelled') {
        return 'text-red-600 dark:text-red-400';
    }

    return 'text-muted-foreground';
}

export default function AgreementShow({ agreement, canManage }: Props) {
    return (
        <>
            <Head title="Agreement Details" />

            <div className="flex flex-col gap-6 p-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <h1 className="text-2xl font-semibold">
                        Agreement Details
                    </h1>

                    {canManage &&
                        agreement.status === 'active' &&
                        agreement.type === 'rent' && (
                            <Button asChild variant="outline">
                                <Link href={`/agreements/${agreement.id}/edit`}>
                                    <Pencil />
                                    Edit Agreement
                                </Link>
                            </Button>
                        )}
                </div>

                {/* Agreement Information */}

                <FormSection
                    title="Agreement Information"
                    description="General information about this agreement."
                >
                    <div>
                        <p className="text-sm text-muted-foreground">
                            Agreement ID
                        </p>

                        <p className="font-medium">{agreement.id}</p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">
                            Agreement Type
                        </p>

                        <p className="font-medium capitalize">
                            {agreement.type}
                        </p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">
                            Agreement Amount
                        </p>

                        <p className="font-medium">
                            {Number(agreement.amount).toLocaleString('en-US')}{' '}
                            IQD
                        </p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">
                            Agreement Date
                        </p>

                        <p className="font-medium">
                            {agreement.agreement_date}
                        </p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">
                            Agreement Status
                        </p>

                        <p
                            className={
                                'font-medium capitalize ' +
                                getStatusColor(agreement.status)
                            }
                        >
                            {agreement.status}
                        </p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">
                            Created By
                        </p>

                        <p className="font-medium">
                            {agreement.user?.name || '—'}
                        </p>
                    </div>

                    {/* Rental Dates */}

                    {agreement.type === 'rent' && (
                        <>
                            <div>
                                <p className="text-sm text-muted-foreground">
                                    Rental Start Date
                                </p>

                                <p className="font-medium">
                                    {agreement.start_date || '—'}
                                </p>
                            </div>

                            <div>
                                <p className="text-sm text-muted-foreground">
                                    Rental End Date
                                </p>

                                <p className="font-medium">
                                    {agreement.end_date || '—'}
                                </p>
                            </div>
                        </>
                    )}
                </FormSection>

                {/* Property Information */}

                <FormSection
                    title="Property Information"
                    description="Property associated with this agreement."
                >
                    <div>
                        <p className="text-sm text-muted-foreground">
                            Property ID
                        </p>

                        <p className="font-medium">{agreement.property.id}</p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">
                            Property Title
                        </p>

                        <p className="font-medium">
                            {agreement.property.title}
                        </p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">
                            Branch ID
                        </p>

                        <p className="font-medium">
                            {agreement.property.branch_id}
                        </p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">
                            Property Status
                        </p>

                        <p className="font-medium capitalize">
                            {agreement.property.status || '—'}
                        </p>
                    </div>

                    <div className="md:col-span-2">
                        <p className="text-sm text-muted-foreground">
                            Property Address
                        </p>

                        <p className="font-medium break-words">
                            {agreement.property.address || 'Not provided'}
                        </p>
                    </div>
                </FormSection>

                {/* Customer Information */}

                <FormSection
                    title="Customer Information"
                    description="Customer associated with this agreement."
                >
                    <div>
                        <p className="text-sm text-muted-foreground">
                            Customer ID
                        </p>

                        <p className="font-medium">{agreement.customer.id}</p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">
                            Customer Name
                        </p>

                        <p className="font-medium">{agreement.customer.name}</p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">
                            Phone Number
                        </p>

                        <p className="font-medium">
                            {agreement.customer.phone}
                        </p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">
                            Customer Address
                        </p>

                        <p className="font-medium break-words">
                            {agreement.customer.address || 'Not provided'}
                        </p>
                    </div>
                </FormSection>

                {/* Additional Information */}

                <FormSection
                    title="Additional Information"
                    description="Additional notes associated with this agreement."
                >
                    <div className="md:col-span-2">
                        <p className="text-sm text-muted-foreground">Notes</p>

                        <p className="font-medium break-words whitespace-pre-wrap">
                            {agreement.notes || 'No additional notes provided.'}
                        </p>
                    </div>
                </FormSection>
            </div>
        </>
    );
}

AgreementShow.layout = {
    breadcrumbs: [
        {
            title: 'Agreements',
            href: '/agreements',
        },
        {
            title: 'Agreement Details',
        },
    ],
};
