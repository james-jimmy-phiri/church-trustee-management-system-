import { Head, useForm, usePage } from '@inertiajs/react';
import { Eye, EyeOff, Lock, Mail } from 'lucide-react';
import { useState } from 'react';
import { Button } from '../../Components/ui/Button';
import { Field, TextInput } from '../../Components/ui/Input';
import { InertiaLoader } from '../../Components/ui/InertiaLoader';

export default function Login() {
    const { church } = usePage().props;
    const [showPassword, setShowPassword] = useState(false);
    const { data, setData, post, processing, errors } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    function submit(e) {
        e.preventDefault();
        post('/login');
    }

    return (
        <>
            <Head title="Sign In" />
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
                            className="h-14 w-14 rounded-xl bg-white object-contain p-1.5 shadow-lg"
                        />
                        <div>
                            <p className="text-xl font-bold tracking-tight">Eagles Nest Tarbenacle</p>
                            <p className="text-sm text-blue-200/80">Trustees Accounting System</p>
                        </div>
                    </div>

                    <p className="relative text-xs text-blue-200/60">
                        &copy; {new Date().getFullYear()} {church?.name || 'Eagles Nest Tabernacle'} Trustees. Protected by role-based access & audit logging.
                    </p>
                </div>

                {/* Right Login Form */}
                <div className="flex flex-1 items-center justify-center bg-slate-50 px-6 py-12">
                    <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
                        <div className="mb-8 text-center">
                            <img
                                src="/assets/images/logo.png"
                                alt="Logo"
                                className="mx-auto mb-4 h-24 w-24 rounded-2xl bg-white object-contain p-2 shadow-md"
                            />
                            <h2 className="text-3xl font-bold text-slate-900">Sign in to your account</h2>
                            <p className="mt-1 text-sm text-slate-500">
                                Enter your church trustee or leadership credentials
                            </p>
                        </div>

                        <form onSubmit={submit} className="space-y-5">
                            <Field label="Email address" required error={errors.email}>
                                <div className="relative">
                                    <Mail className="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                                    <TextInput
                                        type="email"
                                        value={data.email}
                                        onChange={(e) => setData('email', e.target.value)}
                                        className="pl-9"
                                        placeholder="trustee@eaglesnest.test"
                                        autoFocus
                                        required
                                    />
                                </div>
                            </Field>

                            <Field label="Password" required error={errors.password}>
                                <div className="relative">
                                    <Lock className="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                                    <TextInput
                                        type={showPassword ? 'text' : 'password'}
                                        value={data.password}
                                        onChange={(e) => setData('password', e.target.value)}
                                        className="pl-9 pr-10"
                                        placeholder="••••••••"
                                        required
                                    />
                                    <button
                                        type="button"
                                        onClick={() => setShowPassword((v) => !v)}
                                        className="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600"
                                    >
                                        {showPassword ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                                    </button>
                                </div>
                            </Field>

                            <label className="flex items-center gap-2 text-sm text-slate-600">
                                <input
                                    type="checkbox"
                                    checked={data.remember}
                                    onChange={(e) => setData('remember', e.target.checked)}
                                    className="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                />
                                Remember this device
                            </label>

                            <Button type="submit" size="lg" className="w-full" disabled={processing}>
                                {processing ? 'Signing in...' : 'Sign in'}
                            </Button>
                        </form>
                    </div>
                </div>
            </div>
        </>
    );
}
