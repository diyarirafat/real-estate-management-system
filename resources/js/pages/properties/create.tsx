import { Head, Link } from '@inertiajs/react';
import { index } from '@/routes/properties';

export default function PropertyCreate() {
    return (
        <>
            <Head title="Add Property" />

            <div className="flex flex-col gap-4 p-4">
                <h1 className="text-2xl font-semibold">
                    Add Property
                </h1>

                <Link
                    href={index()}
                    className="text-sm underline"
                >
                    Back to Properties
                </Link>
            </div>
        </>
    );
}