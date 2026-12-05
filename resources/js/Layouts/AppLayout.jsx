import { useEffect, useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import {
    ArrowLeftRight,
    Banknote,
    BarChart3,
    Bell,
    CheckCircle2,
    ChevronDown,
    ClipboardCheck,
    ClipboardList,
    DatabaseBackup,
    Flag,
    LayoutDashboard,
    Lock,
    LogOut,
    Menu,
    Package,
    Receipt,
    ShieldCheck,
    Users,
    UserCog,
    Wallet,
    WifiOff,
    X,
    AlertTriangle,
} from 'lucide-react';
import { can, canAny } from '../lib/format';
import { Badge } from '../Components/ui/Badge';
import { InertiaLoader } from '../Components/ui/InertiaLoader';
import { UserAvatar } from '../Components/ui/UserAvatar';

export default function AppLayout({ title, subtitle, actions, children }) {
    const { auth, church, flash, notifications, url } = usePage().props;
    const currentPath = usePage().url;
    const user = auth?.user;
    const [sidebarOpen, setSidebarOpen] = useState(false);
    const [notifOpen, setNotifOpen] = useState(false);
    const [actionsOpen, setActionsOpen] = useState(false);
    const [online, setOnline] = useState(typeof navigator !== 'undefined' ? navigator.onLine : true);
    const [dismissedFlash, setDismissedFlash] = useState(false);

    useEffect(() => {
        setDismissedFlash(false);
    }, [flash?.success, flash?.error, flash?.warning]);

    useEffect(() => {
        const onOnline = () => setOnline(true);
        const onOffline = () => setOnline(false);
        window.addEventListener('online', onOnline);
        window.addEventListener('offline', onOffline);
        return () => {
            window.removeEventListener('online', onOnline);
            window.removeEventListener('offline', onOffline);
        };
    }, []);

    const navGroups = [
        {
            label: 'Overview',
            items: [
                { name: 'Dashboard', href: '/dashboard', icon: LayoutDashboard, show: true },
            ],
        },
        {
            label: 'Money & Ledger',
            items: [
                { name: 'Offerings', href: '/offerings', icon: Banknote, show: can(user, 'offerings.view') },
                { name: 'Expenses', href: '/expenses', icon: Receipt, show: can(user, 'expenses.view') },
                { name: 'Total Funds', href: '/funds', icon: Wallet, show: can(user, 'funds.view') },
                { name: 'Fund Transfers', href: '/transfers', icon: ArrowLeftRight, show: can(user, 'funds.view') },
            ],
        },
        {
            label: 'Pledges & People',
            items: [
                { name: 'Pledge Campaigns', href: '/pledges', icon: Flag, show: can(user, 'pledges.view') },
                { name: 'Members', href: '/members', icon: Users, show: can(user, 'members.view') },
            ],
        },
        {
            label: 'Assets',
            items: [
                { name: 'Inventory', href: '/inventory', icon: Package, show: can(user, 'inventory.view') },
                { name: 'Yearly Stock-Take', href: '/stock-take', icon: ClipboardCheck, show: can(user, 'inventory.manage') },
            ],
        },
        {
            label: 'Pastor Private',
            items: [
                { name: 'Tithing Console', href: '/tithes', icon: Lock, show: can(user, 'tithes.view') },
            ],
        },
        {
            label: 'Administration',
            items: [
                { name: 'Reports', href: '/reports', icon: BarChart3, show: can(user, 'reports.view') },
                {
                    name: 'Accounting Periods',
                    href: '/periods',
                    icon: ShieldCheck,
                    show: canAny(user, ['periods.close', 'periods.unlock', 'funds.view']),
                },
                { name: 'Users & Roles', href: '/users', icon: UserCog, show: can(user, 'users.view') },
            ],
        },
        {
            label: 'System',
            items: [
                { name: 'Audit Log', href: '/audit-log', icon: ClipboardList, show: can(user, 'audit.view') },
                { name: 'Encrypted Backups', href: '/backups', icon: DatabaseBackup, show: can(user, 'system.config') },
            ],
        },
    ]
        .map((g) => ({ ...g, items: g.items.filter((i) => i.show) }))
        .filter((g) => g.items.length > 0);

    function markAllRead() {
        router.post('/notifications/read', {}, { preserveScroll: true });
    }

    const roleLabel = (role) => role.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());

    const sidebarContent = (
        <div className="flex h-full flex-col bg-slate-900 text-slate-200">
            <div className="flex h-16 items-center gap-3 border-b border-slate-800 px-5">
                <img
                    src="/assets/images/logo.png"
                    alt="Logo"
                    className="h-10 w-10 shrink-0 rounded-xl bg-white object-contain p-0.5 shadow-sm"
                />
                <div className="min-w-0">
                    <p className="truncate text-sm font-bold text-white">{church?.name || 'Eagles Nest'}</p>
                    <p className="truncate text-[11px] text-slate-400">Trustees Accounting</p>
                </div>
            </div>

            <nav className="flex-1 space-y-6 overflow-y-auto px-3 py-5 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                {navGroups.map((group) => (
                    <div key={group.label}>
                        <p className="mb-1.5 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            {group.label}
                        </p>
                        <div className="space-y-0.5">
                            {group.items.map((item) => {
                                const Icon = item.icon;
                                const active = currentPath === item.href || currentPath.startsWith(`${item.href}/`);
                                return (
                                    <Link
                                        key={item.href}
                                        href={item.href}
                                        onClick={() => setSidebarOpen(false)}
                                        className={`flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors ${
                                            active
                                                ? 'bg-blue-600 text-white shadow-xs'
                                                : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                                        }`}
                                    >
                                        <Icon className="h-4 w-4 shrink-0" />
                                        <span className="truncate">{item.name}</span>
                                    </Link>
                                );
                            })}
                        </div>
                    </div>
                ))}
            </nav>

            <div className="border-t border-slate-800 p-4">
                <Link
                    href="/profile"
                    onClick={() => setSidebarOpen(false)}
                    className="mb-3 flex items-center gap-3 rounded-lg p-1.5 -m-1.5 transition-colors hover:bg-slate-800"
                >
                    <UserAvatar user={user} size="sm" className="ring-2 ring-slate-700" />
                    <div className="min-w-0 flex-1 text-left">
                        <p className="truncate text-sm font-medium text-white">{user?.name}</p>
                        <div className="mt-0.5 flex flex-wrap gap-1">
                            {user?.roles?.map((r) => (
                                <span
                                    key={r}
                                    className="rounded bg-slate-800 px-1.5 py-0.5 text-[10px] font-medium text-blue-300"
                                >
                                    {roleLabel(r)}
                                </span>
                            ))}
                        </div>
                    </div>
                </Link>
                <Link
                    href="/logout"
                    method="post"
                    as="button"
                    className="flex w-full items-center justify-center gap-2 rounded-lg border border-slate-700 bg-slate-800/70 px-3 py-2 text-xs font-medium text-slate-300 transition hover:bg-slate-800 hover:text-white cursor-pointer"
                >
                    <LogOut className="h-3.5 w-3.5" />
                    Sign out
                </Link>
            </div>
        </div>
    );

    return (
        <div className="flex min-h-screen bg-slate-50">
            <InertiaLoader />
            {/* Desktop Sidebar */}
            <aside className="fixed inset-y-0 left-0 z-40 hidden w-64 lg:block">{sidebarContent}</aside>

            {/* Mobile Drawer */}
            {sidebarOpen && (
                <div className="fixed inset-0 z-50 flex lg:hidden">
                    <div className="fixed inset-0 bg-slate-900/60" onClick={() => setSidebarOpen(false)} />
                    <div className="relative flex w-72 max-w-[85vw] flex-1 flex-col">
                        <button
                            type="button"
                            onClick={() => setSidebarOpen(false)}
                            className="absolute right-3 top-3.5 z-10 rounded-lg p-1.5 text-slate-400 hover:bg-slate-800 hover:text-white"
                        >
                            <X className="h-5 w-5" />
                        </button>
                        {sidebarContent}
                    </div>
                </div>
            )}

            {/* Main Area */}
            <div className="flex min-w-0 flex-1 flex-col lg:pl-64">
                <header className="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 border-b border-slate-200 bg-white/90 px-4 backdrop-blur-md sm:px-6 lg:px-8">
                    <div className="flex min-w-0 items-center gap-3">
                        <button
                            type="button"
                            onClick={() => setSidebarOpen(true)}
                            className="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden"
                        >
                            <Menu className="h-5 w-5" />
                        </button>
                        <div className="min-w-0">
                            <h1 className="truncate text-lg font-bold text-slate-900 sm:text-xl">{title}</h1>
                            {subtitle && <p className="hidden truncate text-xs text-slate-500 sm:block">{subtitle}</p>}
                        </div>
                    </div>

                    <div className="flex items-center gap-2.5">
                        {!online && (
                            <a
                                href="/offline.html"
                                className="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800"
                            >
                                <WifiOff className="h-3.5 w-3.5" />
                                Offline Pad
                            </a>
                        )}

                        {/* Page actions — inline on desktop */}
                        {actions && <div className="hidden items-center gap-2 lg:flex">{actions}</div>}

                        {/* Page actions — dropdown on mobile */}
                        {actions && (
                            <div className="relative lg:hidden">
                                <button
                                    type="button"
                                    onClick={() => setActionsOpen((o) => !o)}
                                    className="rounded-lg border border-slate-200 bg-white p-2 text-slate-600 hover:bg-slate-50 cursor-pointer"
                                    aria-label="Page actions"
                                >
                                    <ChevronDown className={`h-4 w-4 transition-transform ${actionsOpen ? 'rotate-180' : ''}`} />
                                </button>
                                {actionsOpen && (
                                    <>
                                        <div className="fixed inset-0 z-40" onClick={() => setActionsOpen(false)} />
                                        <div className="absolute right-0 z-50 mt-2 w-60 rounded-xl border border-slate-200 bg-white p-2 shadow-xl">
                                            <div className="flex flex-col gap-2 [&_a]:w-full [&_button]:w-full">{actions}</div>
                                        </div>
                                    </>
                                )}
                            </div>
                        )}

                        <div className="relative">
                            <button
                                type="button"
                                onClick={() => setNotifOpen((o) => !o)}
                                className="relative rounded-lg border border-slate-200 bg-white p-2 text-slate-600 hover:bg-slate-50 cursor-pointer"
                            >
                                <Bell className="h-4 w-4" />
                                {(notifications?.unread_count || 0) > 0 && (
                                    <span className="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white">
                                        {notifications.unread_count}
                                    </span>
                                )}
                            </button>

                            {notifOpen && (
                                <div className="absolute right-0 mt-2 w-80 rounded-xl border border-slate-200 bg-white shadow-xl z-40">
                                    <div className="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                                        <span className="text-sm font-semibold text-slate-900">Notifications</span>
                                        {(notifications?.unread_count || 0) > 0 && (
                                            <button
                                                type="button"
                                                onClick={markAllRead}
                                                className="text-xs font-medium text-blue-600 hover:underline cursor-pointer"
                                            >
                                                Mark all read
                                            </button>
                                        )}
                                    </div>
                                    <div className="max-h-80 divide-y divide-slate-100 overflow-y-auto">
                                        {notifications?.items?.length ? (
                                            notifications.items.map((n) => (
                                                <div key={n.id} className={`px-4 py-3 text-xs ${n.read_at ? 'bg-white' : 'bg-blue-50/40'}`}>
                                                    <p className="font-semibold text-slate-900">{n.title}</p>
                                                    <p className="mt-0.5 text-slate-600">{n.body}</p>
                                                    <p className="mt-1 text-[11px] text-slate-400">{n.created_at}</p>
                                                </div>
                                            ))
                                        ) : (
                                            <p className="px-4 py-6 text-center text-xs text-slate-500">All caught up — no notifications.</p>
                                        )}
                                    </div>
                                </div>
                            )}
                        </div>

                        <Link
                            href="/profile"
                            className="rounded-full transition-transform hover:scale-105"
                            title="My Profile"
                        >
                            <UserAvatar user={user} size="sm" />
                        </Link>
                    </div>
                </header>

                <main className="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                    {!dismissedFlash && (flash?.success || flash?.error || flash?.warning) && (
                        <div className="mb-5 space-y-2">
                            {flash?.success && (
                                <div className="flex items-center justify-between rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                                    <span className="flex items-center gap-2 font-medium">
                                        <CheckCircle2 className="h-4 w-4 text-blue-600" />
                                        {flash.success}
                                    </span>
                                    <button type="button" onClick={() => setDismissedFlash(true)} className="text-blue-600 hover:text-blue-800">
                                        <X className="h-4 w-4" />
                                    </button>
                                </div>
                            )}
                            {flash?.error && (
                                <div className="flex items-center justify-between rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                                    <span className="flex items-center gap-2 font-medium">
                                        <AlertTriangle className="h-4 w-4 text-rose-600" />
                                        {flash.error}
                                    </span>
                                    <button type="button" onClick={() => setDismissedFlash(true)} className="text-rose-600 hover:text-rose-800">
                                        <X className="h-4 w-4" />
                                    </button>
                                </div>
                            )}
                            {flash?.warning && (
                                <div className="flex items-center justify-between rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                                    <span className="flex items-center gap-2 font-medium">
                                        <AlertTriangle className="h-4 w-4 text-amber-600" />
                                        {flash.warning}
                                    </span>
                                    <button type="button" onClick={() => setDismissedFlash(true)} className="text-amber-600 hover:text-amber-800">
                                        <X className="h-4 w-4" />
                                    </button>
                                </div>
                            )}
                        </div>
                    )}

                    {user?.must_change_password && (
                        <div className="mb-5 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                            <span>Your account is flagged for a password update. Please update your password for security.</span>
                            <Badge variant="amber">Action Recommended</Badge>
                        </div>
                    )}

                    {children}
                </main>
            </div>
        </div>
    );
}
