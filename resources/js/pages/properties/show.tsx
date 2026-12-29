import { Head, Link } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import { FormSection } from '@/components/forms/form-section';
import { Button } from '@/components/ui/button';
import { usePermission } from '@/hooks/use-permission';
import { edit, index } from '@/routes/properties';
import type { PropertyDetails } from '@/types/property';

type Props = {
    property: PropertyDetails;
    branchName: string;
};

export default function PropertyShow({ property, branchName }: Props) {
    const { can } = usePermission();

    const canEdit = can('properties.edit');

    return (
        <>
            <Head title={property.title} />

            <div className="flex flex-col gap-6 p-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <h1 className="text-2xl font-semibold">Property Details</h1>

                    {canEdit && (
                        <Button asChild variant="outline">
                            <Link href={edit(property.id)}>
                                <Pencil />
                                Edit Property
                            </Link>
                        </Button>
                    )}
                </div>

                <FormSection
                    title="Property Information"
                    description="General information about this property."
                >
                    <div>
                        <p className="text-sm text-muted-foreground">
                            Property ID
                        </p>

                        <p className="font-medium">{property.id}</p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">
                            Property Title
                        </p>

                        <p className="font-medium">{property.title}</p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">Branch</p>

                        <p className="font-medium">{branchName}</p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">
                            Property Type
                        </p>

                        <p className="font-medium capitalize">
                            {property.type}
                        </p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">Purpose</p>

                        <p className="font-medium capitalize">
                            {property.purpose}
                        </p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">Status</p>

                        <p className="font-medium capitalize">
                            {property.status}
                        </p>
                    </div>
                </FormSection>

                <FormSection
                    title="Location and Pricing"
                    description="Property address, area and price."
                >
                    <div>
                        <p className="text-sm text-muted-foreground">Address</p>

                        <p className="font-medium break-words">
                            {property.address}
                        </p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">Area</p>

                        <p className="font-medium">
                            {Number(property.area).toLocaleString('en-US')} m²
                        </p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">Price</p>

                        <p className="font-medium">
                            {Number(property.price).toLocaleString('en-US')} IQD
                        </p>
                    </div>

                    <div className="md:col-span-2">
                        <p className="text-sm text-muted-foreground">
                            Description
                        </p>

                        <p className="font-medium break-words whitespace-pre-wrap">
                            {property.description || 'No description provided.'}
                        </p>
                    </div>
                </FormSection>
            </div>
        </>
    );
}

PropertyShow.layout = {
    breadcrumbs: [
        {
            title: 'Properties',
            href: index().url,
        },
        {
            title: 'Property Details',
        },
    ],
};
