export type PropertyListItem = {
    id: number;
    title: string;
    branch_id: number;
    type: string;
    purpose: string;
    area: string;
    price: string;
    status: string;
};

export type PropertyDetails = PropertyListItem & {
    address: string;
    description: string | null;
};
