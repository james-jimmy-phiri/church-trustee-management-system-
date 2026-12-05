import { Head, useForm, usePage } from '@inertiajs/react';
import { Camera, Trash2, User as UserIcon } from 'lucide-react';
import { useRef, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import { Badge } from '../../Components/ui/Badge';
import { Button } from '../../Components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '../../Components/ui/Card';
import { Field, TextInput } from '../../Components/ui/Input';
import { UserAvatar } from '../../Components/ui/UserAvatar';

function roleLabel(role) {
    return role.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
}

export default function ProfileEdit({ user }) {
    const { auth } = usePage().props;
    const fileInputRef = useRef(null);
    const [avatarPreview, setAvatarPreview] = useState(null);

    const profileForm = useForm({
        name: user.name || '',
        email: user.email || '',
        phone: user.phone || '',
    });

    const passwordForm = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const avatarForm = useForm({ avatar: null });

    function handleAvatarChange(e) {
        const file = e.target.files?.[0];
        if (!file) return;
        setAvatarPreview(URL.createObjectURL(file));
        avatarForm.setData('avatar', file);
        avatarForm.post('/profile/avatar', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setAvatarPreview(null);
                e.target.value = '';
            },
        });
    }

    function removeAvatar() {
        if (!confirm('Remove your profile photo?')) return;
        avatarForm.delete('/profile/avatar', { preserveScroll: true });
    }

    const displayUser = { ...auth?.user, ...user };
    const previewSrc = avatarPreview || displayUser.avatar_url;

    return (
        <AppLayout
            title="My Profile"
            subtitle="Manage your account details, photo and password"
        >
            <Head title="My Profile" />

            <div className="grid gap-6 lg:grid-cols-3">
                {/* Avatar / identity card */}
                <Card className="lg:col-span-1">
                    <CardContent className="flex flex-col items-center py-8 text-center">
                        <div className="relative">
                            {previewSrc ? (
                                <img
                                    src={previewSrc}
                                    alt={user.name}
                                    className="h-28 w-28 rounded-full object-cover ring-4 ring-blue-100"
                                />
                            ) : (
                                <UserAvatar user={displayUser} size="xl" className="ring-4 ring-blue-100" />
                            )}
                            <button
                                type="button"
                                onClick={() => fileInputRef.current?.click()}
                                disabled={avatarForm.processing}
                                className="absolute -bottom-1 -right-1 flex h-9 w-9 items-center justify-center rounded-full bg-blue-600 text-white shadow-lg transition hover:bg-blue-700 disabled:opacity-50 cursor-pointer"
                                title="Change photo"
                            >
                                <Camera className="h-4 w-4" />
                            </button>
                            <input
                                ref={fileInputRef}
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                className="hidden"
                                onChange={handleAvatarChange}
                            />
                        </div>

                        {avatarForm.errors.avatar && (
                            <p className="mt-3 text-xs font-medium text-rose-600">{avatarForm.errors.avatar}</p>
                        )}
                        {avatarForm.processing && (
                            <p className="mt-3 text-xs text-slate-500">Uploading photo…</p>
                        )}

                        <h2 className="mt-4 text-lg font-bold text-slate-900">{user.name}</h2>
                        <p className="text-sm text-slate-500">{user.email}</p>

                        <div className="mt-3 flex flex-wrap justify-center gap-1.5">
                            {(user.roles || []).map((r) => (
                                <Badge key={r} variant="blue">{roleLabel(r)}</Badge>
                            ))}
                        </div>

                        {user.joined_on && (
                            <p className="mt-4 text-xs text-slate-400">Member since {user.joined_on}</p>
                        )}

                        {displayUser.avatar_url && (
                            <button
                                type="button"
                                onClick={removeAvatar}
                                disabled={avatarForm.processing}
                                className="mt-4 inline-flex items-center gap-1.5 text-xs font-medium text-rose-600 hover:text-rose-700 disabled:opacity-50 cursor-pointer"
                            >
                                <Trash2 className="h-3.5 w-3.5" />
                                Remove photo
                            </button>
                        )}
                    </CardContent>
                </Card>

                {/* Details + password */}
                <div className="space-y-6 lg:col-span-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <UserIcon className="h-4 w-4 text-blue-600" />
                                Account Details
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    profileForm.put('/profile', { preserveScroll: true });
                                }}
                                className="space-y-4"
                            >
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field label="Full Name" required error={profileForm.errors.name}>
                                        <TextInput
                                            value={profileForm.data.name}
                                            onChange={(e) => profileForm.setData('name', e.target.value)}
                                            placeholder="e.g. James Banda"
                                        />
                                    </Field>
                                    <Field label="Email Address" required error={profileForm.errors.email}>
                                        <TextInput
                                            type="email"
                                            value={profileForm.data.email}
                                            onChange={(e) => profileForm.setData('email', e.target.value)}
                                            placeholder="you@example.com"
                                        />
                                    </Field>
                                </div>
                                <Field label="Phone Number" error={profileForm.errors.phone} hint="Optional — used for account recovery">
                                    <TextInput
                                        value={profileForm.data.phone}
                                        onChange={(e) => profileForm.setData('phone', e.target.value)}
                                        placeholder="e.g. +265 999 000 000"
                                    />
                                </Field>
                                <div className="flex justify-end">
                                    <Button type="submit" disabled={profileForm.processing}>
                                        {profileForm.processing ? 'Saving…' : 'Save Changes'}
                                    </Button>
                                </div>
                            </form>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Change Password</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    passwordForm.put('/profile/password', {
                                        preserveScroll: true,
                                        onSuccess: () => passwordForm.reset(),
                                    });
                                }}
                                className="space-y-4"
                            >
                                <Field label="Current Password" required error={passwordForm.errors.current_password}>
                                    <TextInput
                                        type="password"
                                        value={passwordForm.data.current_password}
                                        onChange={(e) => passwordForm.setData('current_password', e.target.value)}
                                        placeholder="Enter your current password"
                                    />
                                </Field>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field label="New Password" required error={passwordForm.errors.password} hint="Min. 8 characters with letters & numbers">
                                        <TextInput
                                            type="password"
                                            value={passwordForm.data.password}
                                            onChange={(e) => passwordForm.setData('password', e.target.value)}
                                            placeholder="New password"
                                        />
                                    </Field>
                                    <Field label="Confirm New Password" required error={passwordForm.errors.password_confirmation}>
                                        <TextInput
                                            type="password"
                                            value={passwordForm.data.password_confirmation}
                                            onChange={(e) => passwordForm.setData('password_confirmation', e.target.value)}
                                            placeholder="Repeat new password"
                                        />
                                    </Field>
                                </div>
                                <div className="flex justify-end">
                                    <Button type="submit" variant="outline" disabled={passwordForm.processing}>
                                        {passwordForm.processing ? 'Updating…' : 'Update Password'}
                                    </Button>
                                </div>
                            </form>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}
