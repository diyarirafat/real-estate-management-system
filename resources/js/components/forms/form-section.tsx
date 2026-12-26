import type { ReactNode } from 'react';

type FormSectionProps = {
    title: string;
    description?: string;
    children: ReactNode;
};

export function FormSection({
    title,
    description,
    children,
}: FormSectionProps) {
    return (
        <section className="rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm">
            <div className="mb-6 space-y-1">
                <h2 className="text-lg font-semibold">{title}</h2>

                {description && (
                    <p className="text-sm text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>

            <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                {children}
            </div>
        </section>
    );
}
