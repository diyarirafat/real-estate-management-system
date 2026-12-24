import { Head, Link } from '@inertiajs/react';
import { create, index } from '@/routes/properties';
import type { PropertyListItem } from '@/types/property';

type Props = {
    properties: PropertyListItem[];
    canCreate: boolean;
};
function getStatusColor(status: string) {
    if (status === 'available') {
        return 'bg-green-100 text-green-800';
    }

    if (status === 'rented') {
        return 'bg-blue-100 text-blue-800';
    }

    if (status === 'sold') {
        return 'bg-red-100 text-red-800';
    }

    return 'bg-gray-100 text-gray-800';
}

export default function PropertyIndex({ properties, canCreate }: Props) {
    return (
        <>
            <Head title="Properties" />

            <div className="flex flex-col gap-4 p-4">
                <div className="flex items-center justify-between">
                    <h1 className="text-2xl font-semibold">Properties</h1>

                    {canCreate && (
                        <Link
                            href={create()}
                            className="rounded-md bg-primary px-4 py-2 text-primary-foreground hover:bg-primary/90"
                        >
                            + Add Property
                        </Link>
                    )}
                </div>

                <p>Total properties: {properties.length}</p>
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-left text-sm">
                        <thead className="bg-muted">
                            <tr>
                                <th className="p-4">ID</th>
                                <th className="p-4">Property Title</th>
                                <th className="p-4">Branch ID</th>
                                <th className="p-4">Type</th>
                                <th className="p-4">Purpose</th>
                                <th className="p-4">Area</th>
                                <th className="p-4">Price</th>
                                <th className="p-4">Status</th>
                            </tr>
                        </thead>

                        <tbody>
                            {properties.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={8}
                                        className="p-6 text-center text-muted-foreground"
                                    >
                                        No properties found.
                                    </td>
                                </tr>
                            )}

                            {properties.map((property) => (
                                <tr
                                    key={property.id}
                                    className="border-t hover:bg-muted/50"
                                >
                                    <td className="p-4">{property.id}</td>

                                    <td className="p-4">{property.title}</td>

                                    <td className="p-4">
                                        {property.branch_id}
                                    </td>

                                    <td className="p-4 capitalize">
                                        {property.type}
                                    </td>

                                    <td className="p-4 capitalize">
                                        {property.purpose}
                                    </td>

                                    <td className="p-4 whitespace-nowrap">
                                        {Number(property.area)} m²
                                    </td>

                                    <td className="p-4 whitespace-nowrap">
                                        {Number(property.price).toLocaleString(
                                            'en-US',
                                        )}{' '}
                                        IQD
                                    </td>

                                    <td className="p-4">
                                        <span
                                            className={`rounded-full px-3 py-1 text-xs font-medium capitalize ${getStatusColor(property.status)}`}
                                        >
                                            {property.status}
                                        </span>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}

PropertyIndex.layout = {
    breadcrumbs: [
        {
            title: 'Properties',
            href: index(),
        },
    ],
};
