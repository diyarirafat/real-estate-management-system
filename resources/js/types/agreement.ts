export type AgreementProperty = {
    id: number;
    title: string;
    branch_id: number;
    purpose?: string;
    price?: string;
    address?: string;
    status?: string;
};

export type AgreementCustomer = {
    id: number;
    name: string;
    phone: string;
    address?: string | null;
};

export type AgreementUser = {
    id: number;
    name: string;
};

export type Agreement = {
    id: number;

    property_id: number;
    customer_id: number;
    user_id: number;

    type: 'sale' | 'rent';

    amount: string;

    agreement_date: string;
    start_date: string | null;
    end_date: string | null;

    status: 'active' | 'completed' | 'cancelled';

    notes: string | null;

    property: AgreementProperty;
    customer: AgreementCustomer;
    user?: AgreementUser;
};

export type AvailableProperty = {
    id: number;
    title: string;
    branch_id: number;
    purpose: 'sale' | 'rent';
    price: string;
};
