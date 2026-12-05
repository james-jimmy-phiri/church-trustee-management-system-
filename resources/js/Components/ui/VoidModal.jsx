import { useForm } from '@inertiajs/react';
import { Modal } from './Modal';
import { Button } from './Button';
import { Field, TextareaInput } from './Input';

export function VoidModal({ open, onClose, postUrl, title = 'Void Financial Record', subtitle }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        reason: '',
    });

    function submit(e) {
        e.preventDefault();
        post(postUrl, {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                onClose();
            },
        });
    }

    return (
        <Modal
            open={open}
            onClose={onClose}
            title={title}
            description={subtitle || 'Records are never deleted. Voiding creates a reversing ledger entry with your reason.'}
        >
            <form onSubmit={submit} className="space-y-4">
                <Field label="Reason for voiding" required error={errors.reason}>
                    <TextareaInput
                        value={data.reason}
                        onChange={(e) => setData('reason', e.target.value)}
                        placeholder="e.g. Typed incorrect offering amount..."
                        required
                    />
                </Field>
                <div className="flex justify-end gap-2 pt-2">
                    <Button variant="outline" onClick={onClose}>
                        Cancel
                    </Button>
                    <Button type="submit" variant="danger" disabled={processing}>
                        {processing ? 'Voiding...' : 'Confirm Void & Reverse'}
                    </Button>
                </div>
            </form>
        </Modal>
    );
}
