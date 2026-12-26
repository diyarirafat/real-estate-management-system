import type { ComponentProps } from 'react';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type FormFieldProps = ComponentProps<'input'> & {
    name: string;
    label: string;
    error?: string;
};

export function FormField({
    name,
    label,
    error,
    id,
    required,
    ...props
}: FormFieldProps) {
    const fieldId = id ?? name;
    const errorId = `${fieldId}-error`;

    return (
        <div className="grid content-start gap-2">
            <Label htmlFor={fieldId}>
                {label}
                {required && <span className="text-destructive">*</span>}
            </Label>

            <Input
                {...props}
                id={fieldId}
                name={name}
                required={required}
                aria-invalid={Boolean(error)}
                aria-describedby={error ? errorId : props['aria-describedby']}
            />

            <InputError id={errorId} message={error} />
        </div>
    );
}
