import { Button } from '@/components/ui/button';

type FormActionsProps = {
    submitLabel?: string;
    processing?: boolean;
    onCancel: () => void;
};

export function FormActions({
    submitLabel = 'Save',
    processing = false,
    onCancel,
}: FormActionsProps) {
    return (
        <div className="flex flex-col-reverse gap-3 border-t border-border pt-5 sm:flex-row sm:justify-end">
            <Button
                type="button"
                variant="outline"
                onClick={onCancel}
                disabled={processing}
            >
                Cancel
            </Button>

            <Button type="submit" disabled={processing}>
                {processing ? 'Saving...' : submitLabel}
            </Button>
        </div>
    );
}
