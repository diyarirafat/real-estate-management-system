import { Head, router, useForm } from '@inertiajs/react';
import { FormActions } from '@/components/forms/form-actions';
import { FormField } from '@/components/forms/form-field';
import { FormSection } from '@/components/forms/form-section';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';

type Branch = {
    id: number;
    name: string;
};

type Props = {
    branches: Branch[];
};

export default function TransactionCreate({ branches }: Props) {
    const { data, setData, post, processing, errors } = useForm({
        branch_id: branches.length === 1 ? String(branches[0].id) : '',
        type: '',
        amount: '',
        description: '',
        transaction_date: '',
    });

    return (
        <>
            <Head title="Record Transaction" />

            <div className="flex flex-col gap-6 p-6">
                <h1 className="text-2xl font-semibold">Record Transaction</h1>

                <form
                    className="space-y-6"
                    onSubmit={(e) => {
                        e.preventDefault();

                        post('/transactions');
                    }}
                >
                    <FormSection
                        title="Transaction Information"
                        description="Enter the income or expense details."
                    >
                        {/* Branch */}

                        <div className="grid content-start gap-2">
                            <Label htmlFor="branch_id">
                                Branch
                                <span className="text-destructive">*</span>
                            </Label>

                            <select
                                id="branch_id"
                                name="branch_id"
                                required
                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                value={data.branch_id}
                                onChange={(e) =>
                                    setData('branch_id', e.target.value)
                                }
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

                        {/* Transaction Type */}

                        <div className="grid content-start gap-2">
                            <Label htmlFor="type">
                                Transaction Type
                                <span className="text-destructive">*</span>
                            </Label>

                            <select
                                id="type"
                                name="type"
                                required
                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                value={data.type}
                                onChange={(e) =>
                                    setData('type', e.target.value)
                                }
                            >
                                <option value="">
                                    Select Transaction Type
                                </option>

                                <option value="income">Income</option>

                                <option value="expense">Expense</option>
                            </select>

                            <InputError message={errors.type} />
                        </div>

                        {/* Amount */}

                        <FormField
                            name="amount"
                            label="Amount (IQD)"
                            type="number"
                            min="0.01"
                            step="0.01"
                            max="9999999999999.99"
                            required
                            placeholder="Enter transaction amount"
                            value={data.amount}
                            onChange={(e) => setData('amount', e.target.value)}
                            error={errors.amount}
                        />

                        {/* Transaction Date */}

                        <FormField
                            name="transaction_date"
                            label="Transaction Date"
                            type="date"
                            required
                            value={data.transaction_date}
                            onChange={(e) =>
                                setData('transaction_date', e.target.value)
                            }
                            error={errors.transaction_date}
                        />

                        {/* Description */}

                        <div className="md:col-span-2">
                            <FormField
                                name="description"
                                label="Description"
                                type="text"
                                required
                                maxLength={255}
                                placeholder="Enter transaction description"
                                value={data.description}
                                onChange={(e) =>
                                    setData('description', e.target.value)
                                }
                                error={errors.description}
                            />
                        </div>
                    </FormSection>

                    <FormActions
                        submitLabel="Save Transaction"
                        processing={processing}
                        onCancel={() => router.visit('/transactions')}
                    />
                </form>
            </div>
        </>
    );
}

TransactionCreate.layout = {
    breadcrumbs: [
        {
            title: 'Financial Management',
            href: '/transactions',
        },
        {
            title: 'Record Transaction',
            href: '/transactions/create',
        },
    ],
};
