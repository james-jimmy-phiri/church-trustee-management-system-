import { Head, useForm, usePage } from '@inertiajs/react';
import { Eye, EyeOff, KeyRound, Lock, ShieldAlert } from 'lucide-react';
import { useState } from 'react';
import { Button } from '../../Components/ui/Button';
import { Field, TextInput } from '../../Components/ui/Input';
import { InertiaLoader } from '../../Components/ui/InertiaLoader';

function PasswordInput({ icon: Icon, show, onToggle, ...props }) {
    return (
        <div className="relative">
            <Icon className="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
            <TextInput type={show ? 'text' : 'password'} className="pl-9 pr-10" {...props} />
            <button
                type="button"
                onClick={onToggle}
                className="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600"
            >
                {show ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
            </button>
        </div>
    );
}

export default function ChangePassword() {
    const { user } = usePage().props.auth;
    const [showCurrent, setShowCurrent] = useState(false);
    const [showPassword, setShowPassword] = useState(false);
    const [showConfirm, setShowConfirm] = useState(false);
    const { data, setData, put, processing, errors } = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    function submit(e) {
        e.preventDefault();
        put('/change-password');
    }

    return (
        <>
            <Head title="Change Password" />
            <InertiaLoader />
            <div className="flex min-h-screen bg-slate-950">
                {/* Left Brand Panel */}
                <div
                    className="relative hidden flex-col justify-between overflow-hidden bg-blue-950 bg-cover bg-center p-12 text-white lg:flex lg:w-1/2"
                    style={{ backgroundImage: "url('/assets/images/signinpicture.jpg')" }}
                >
                    <div className="absolute inset-0 bg-black/30" />
                    <div className="relative flex items-center gap-4">
                        <img
                            src="/assets/images/logo.png"
                            alt="Logo"
                            className="h-20 w-20 rounded-2xl bg-white object-contain p-2 shadow-lg"
                        />
                        <div>
                            <p className="text-2xl font-bold tracking-tight">Eagles Nest Tarbenacle</p>
                            <p className="text-base text-blue-200/80">Trustees Accounting System</p>
                        </div>
                    </div>

                    <div className="relative max-w-md space-y-4">
                        <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/10 backdrop-blur">
                            <ShieldAlert className="h-6 w-6 text-blue-200" />
                        </div>
                        <h1 className="text-3xl font-bold leading-tight tracking-tight">
                            Secure your account before continuing.
                        </h1>
                        <p className="text-base leading-relaxed text-blue-100/80">
                            For your protection, you must set a new password before accessing the trustees dashboard.
                        </p>
                    </div>

                    <p className="relative text-xs text-blue-200/60">
                        &copy; {new Date().getFullYear()} Eagles Nest Tarbenacle Trustees. Protected by role-based access &amp; audit logging.
                    </p>
                </div>

                {/* Right Form */}
                <div className="flex flex-1 items-center justify-center bg-slate-50 px-6 py-12">
                    <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
                        <div className="mb-8 text-center">
                            <img
                                src="/assets/images/logo.png"
                                alt="Logo"
                                className="mx-auto mb-4 h-24 w-24 rounded-2xl bg-white object-contain p-2 shadow-md"
                            />
                            <h2 className="text-2xl font-bold text-slate-900">Change your password</h2>
                            <p className="mt-1 text-sm text-slate-500">
                                Signed in as <span className="font-medium text-slate-700">{user?.name}</span>
                            </p>
                        </div>

                        <div className="mb-6 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            <ShieldAlert className="mt-0.5 h-4 w-4 shrink-0 text-amber-600" />
                            <p>
                                Your account requires a password change. Please enter your current password and choose a new one to continue.
                            </p>
                        </div>

                        <form onSubmit={submit} className="space-y-5">
                            <Field label="Current password" required error={errors.current_password}>
                                <PasswordInput
                                    icon={KeyRound}
                                    show={showCurrent}
                                    onToggle={() => setShowCurrent((v) => !v)}
                                    value={data.current_password}
                                    onChange={(e) => setData('current_password', e.target.value)}
                                    placeholder="Enter your current password"
                                    autoFocus
                                    required
                                />
                            </Field>

                            <Field
                                label="New password"
                                required
                                error={errors.password}
                                hint="Minimum 8 characters with letters and numbers."
                            >
                                <PasswordInput
                                    icon={Lock}
                                    show={showPassword}
                                    onToggle={() => setShowPassword((v) => !v)}
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    placeholder="Choose a new password"
                                    required
                                />
                            </Field>

                            <Field label="Confirm new password" required error={errors.password_confirmation}>
                                <PasswordInput
                                    icon={Lock}
                                    show={showConfirm}
                                    onToggle={() => setShowConfirm((v) => !v)}
                                    value={data.password_confirmation}
                                    onChange={(e) => setData('password_confirmation', e.target.value)}
                                    placeholder="Repeat the new password"
                                    required
                                />
                            </Field>

                            <Button type="submit" size="lg" className="w-full" disabled={processing}>
                                {processing ? 'Updating password...' : 'Update password & continue'}
                            </Button>
                        </form>
                    </div>
                </div>
            </div>
        </>
    );
}
