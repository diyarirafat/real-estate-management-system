import { Head } from '@inertiajs/react';
import { index } from '@/routes/properties';
import type { PropertyListItem } from '@/types/property';

type Props = {
    properties: PropertyListItem[];
};

export default function PropertyIndex({ properties }: Props) {
    return (
        <>
            <Head title="Properties" />

            <div className="flex flex-col gap-4 p-4">
                <h1 className="text-2xl font-semibold">
                    Properties
                </h1>

                <p>Total properties: {properties.length}</p>
                <div className="overflow-x-auto rounded-lg border">
    <table className="w-full text-left text-sm">
        <thead className="bg-muted">
            <tr>
                <th className="p-4">ID</th>
                <th className="p-4">Property Title</th>
                <th className="p-4">Branch ID</th>
            </tr>
        </thead>

        <tbody>
            {properties.length === 0 && (
    <tr>
        <td
            colSpan={3}
            className="p-6 text-center text-muted-foreground"
        >
            No properties found.
        </td>
    </tr>
)}
            {properties.map((property) => (
                <tr key={property.id} className="border-t hover:bg-muted/50">
                    <td className="p-4">{property.id}</td>
                    <td className="p-4">{property.title}</td>
                    <td className="p-4">{property.branch_id}</td>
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