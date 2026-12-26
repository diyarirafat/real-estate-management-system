import { Head, Link, useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { index, store } from '@/routes/properties';

type Branch = {
    id: number;
    name: string;
};

type Props = {
    branches: Branch[];
};

export default function PropertyCreate({ branches }: Props) {
    const { data, setData, post, processing, errors } = useForm({
        branch_id: branches.length === 1 ? String(branches[0].id) : '',
        title: '',
        type: '',
        purpose: '',
        address: '',
        area: '',
        price: '',
        description: '',
    });

    return (
        <>
            <Head title="Add Property" />

            <form
                className="flex flex-col gap-4 p-4"
                onSubmit={(e) => {
                    e.preventDefault();
                    post(store.url());
                }}
            >
                <h1 className="text-2xl font-semibold">Add Property</h1>

                <Link href={index()} className="text-sm underline">
                    Back to Properties
                </Link>

                <div className="flex flex-col gap-2">
                    <label htmlFor="branch_id">Branch</label>

                    <select
                        id="branch_id"
                        className="rounded-md border bg-background p-2"
                        value={data.branch_id}
                        onChange={(e) => setData('branch_id', e.target.value)}
                    >
                        <option value="">Select Branch</option>

                        {branches.map((branch) => (
                            <option key={branch.id} value={branch.id}>
                                {branch.name}
                            </option>
                        ))}
                    </select>
                    <InputError message={errors.branch_id} />
                </div>
                <div className="flex flex-col gap-2">
                    <label htmlFor="title">Property Title</label>

                    <input
                        id="title"
                        type="text"
                        placeholder="Enter property title"
                        className="rounded-md border bg-background p-2"
                        value={data.title}
                        onChange={(e) => setData('title', e.target.value)}
                    />
                    <InputError message={errors.title} />
                </div>

                <div className="flex flex-col gap-2">
                    <label htmlFor="type">Property Type</label>

                    <select
                        id="type"
                        className="rounded-md border bg-background p-2"
                        value={data.type}
                        onChange={(e) => setData('type', e.target.value)}
                    >
                        <option value="">Select Property Type</option>
                        <option value="apartment">Apartment</option>
                        <option value="house">House</option>
                        <option value="land">Land</option>
                    </select>
                    <InputError message={errors.type} />
                </div>

                <div className="flex flex-col gap-2">
                    <label htmlFor="purpose">Purpose</label>

                    <select
                        id="purpose"
                        className="rounded-md border bg-background p-2"
                        value={data.purpose}
                        onChange={(e) => setData('purpose', e.target.value)}
                    >
                        <option value="">Select Purpose</option>
                        <option value="rent">Rent</option>
                        <option value="sale">Sale</option>
                    </select>
                    <InputError message={errors.purpose} />
                </div>
                <div className="flex flex-col gap-2">
                    <label htmlFor="address">Address</label>

                    <input
                        id="address"
                        type="text"
                        placeholder="Enter property address"
                        className="rounded-md border bg-background p-2"
                        value={data.address}
                        onChange={(e) => setData('address', e.target.value)}
                    />
                    <InputError message={errors.address} />
                </div>

                <div className="flex flex-col gap-2">
                    <label htmlFor="area">Area (m²)</label>

                    <input
                        id="area"
                        type="number"
                        step="any"
                        placeholder="Enter property area"
                        className="rounded-md border bg-background p-2"
                        value={data.area}
                        onChange={(e) => setData('area', e.target.value)}
                    />
                    <InputError message={errors.area} />
                </div>

                <div className="flex flex-col gap-2">
                    <label htmlFor="price">Price</label>

                    <input
                        id="price"
                        type="number"
                        step="any"
                        placeholder="Enter property price"
                        className="rounded-md border bg-background p-2"
                        value={data.price}
                        onChange={(e) => setData('price', e.target.value)}
                    />
                    <InputError message={errors.price} />
                </div>

                <div className="flex flex-col gap-2">
                    <label htmlFor="description">Description (Optional)</label>

                    <textarea
                        id="description"
                        rows={4}
                        placeholder="Enter property description"
                        className="rounded-md border bg-background p-2"
                        value={data.description}
                        onChange={(e) => setData('description', e.target.value)}
                    />

                    <InputError message={errors.description} />
                </div>

                <div className="flex items-center gap-4">
                    <Button type="submit" disabled={processing}>
                        {processing ? 'Saving...' : 'Save Property'}
                    </Button>

                    <Link href={index()} className="text-sm underline">
                        Cancel
                    </Link>
                </div>
            </form>
        </>
    );
}
