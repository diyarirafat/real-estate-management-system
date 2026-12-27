import { Head, router, useForm } from '@inertiajs/react';
import { FormActions } from '@/components/forms/form-actions';
import { FormField } from '@/components/forms/form-field';
import { FormSection } from '@/components/forms/form-section';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import { create, index, store } from '@/routes/properties';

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
            <Head title="Create Property" />

            <div className="flex flex-col gap-6 p-6">
                <h1 className="text-2xl font-semibold">Create Property</h1>

                <form
                    className="space-y-6"
                    onSubmit={(e) => {
                        e.preventDefault();
                        post(store.url());
                    }}
                >
                    <FormSection
                        title="Property Information"
                        description="Choose the office branch and describe the listing."
                    >
                        <div className="grid content-start gap-2">
                            <Label htmlFor="branch_id">
                                Branch
                                <span className="text-destructive">*</span>
                            </Label>
                            <select
                                id="branch_id"
                                name="branch_id"
                                value={data.branch_id}
                                onChange={(e) =>
                                    setData('branch_id', e.target.value)
                                }
                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                aria-invalid={Boolean(errors.branch_id)}
                                aria-describedby={
                                    errors.branch_id
                                        ? 'branch_id-error'
                                        : undefined
                                }
                                required
                            >
                                <option value="">Select branch</option>
                                {branches.map((branch) => (
                                    <option key={branch.id} value={branch.id}>
                                        {branch.name}
                                    </option>
                                ))}
                            </select>
                            <InputError
                                id="branch_id-error"
                                message={errors.branch_id}
                            />
                        </div>
                        <FormField
                            name="title"
                            label="Property Title"
                            placeholder="Enter property title"
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                            error={errors.title}
                            required
                        />
                        <div className="grid content-start gap-2">
                            <Label htmlFor="type">
                                Property Type
                                <span className="text-destructive">*</span>
                            </Label>
                            <select
                                id="type"
                                name="type"
                                value={data.type}
                                onChange={(e) =>
                                    setData('type', e.target.value)
                                }
                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                aria-invalid={Boolean(errors.type)}
                                aria-describedby={
                                    errors.type ? 'type-error' : undefined
                                }
                                required
                            >
                                <option value="">Select property type</option>
                                <option value="apartment">Apartment</option>
                                <option value="house">House</option>
                                <option value="land">Land</option>
                            </select>
                            <InputError id="type-error" message={errors.type} />
                        </div>
                        <div className="grid content-start gap-2">
                            <Label htmlFor="purpose">
                                Purpose
                                <span className="text-destructive">*</span>
                            </Label>
                            <select
                                id="purpose"
                                name="purpose"
                                value={data.purpose}
                                onChange={(e) =>
                                    setData('purpose', e.target.value)
                                }
                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                aria-invalid={Boolean(errors.purpose)}
                                aria-describedby={
                                    errors.purpose ? 'purpose-error' : undefined
                                }
                                required
                            >
                                <option value="">Select purpose</option>
                                <option value="rent">Rent</option>
                                <option value="sale">Sale</option>
                            </select>
                            <InputError
                                id="purpose-error"
                                message={errors.purpose}
                            />
                        </div>
                    </FormSection>

                    <FormSection
                        title="Location and Pricing"
                        description="Enter the address, area in square metres and price in IQD."
                    >
                        <div className="md:col-span-2">
                            <FormField
                                name="address"
                                label="Address"
                                placeholder="Enter property address"
                                value={data.address}
                                onChange={(e) =>
                                    setData('address', e.target.value)
                                }
                                error={errors.address}
                                required
                            />
                        </div>
                        <FormField
                            name="area"
                            label="Area (m²)"
                            type="number"
                            step="0.01"
                            min="0.01"
                            placeholder="Enter area"
                            value={data.area}
                            onChange={(e) => setData('area', e.target.value)}
                            error={errors.area}
                            required
                        />
                        <FormField
                            name="price"
                            label="Price (IQD)"
                            type="number"
                            step="0.01"
                            min="0.01"
                            placeholder="Enter price"
                            value={data.price}
                            onChange={(e) => setData('price', e.target.value)}
                            error={errors.price}
                            required
                        />
                        <div className="grid content-start gap-2 md:col-span-2">
                            <Label htmlFor="description">
                                Description (optional)
                            </Label>
                            <textarea
                                id="description"
                                name="description"
                                rows={4}
                                value={data.description}
                                onChange={(e) =>
                                    setData('description', e.target.value)
                                }
                                placeholder="Enter property description"
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive"
                                aria-invalid={Boolean(errors.description)}
                                aria-describedby={
                                    errors.description
                                        ? 'description-error'
                                        : undefined
                                }
                            />
                            <InputError
                                id="description-error"
                                message={errors.description}
                            />
                        </div>
                    </FormSection>

                    <FormActions
                        submitLabel="Create Property"
                        processing={processing}
                        onCancel={() => router.visit(index().url)}
                    />
                </form>
            </div>
        </>
    );
}

PropertyCreate.layout = {
    breadcrumbs: [
        { title: 'Properties', href: index().url },
        { title: 'Create Property', href: create().url },
    ],
};
