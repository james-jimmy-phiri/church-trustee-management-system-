export function formatMwk(value) {
    const num = Number(value ?? 0);
    return `MWK ${num.toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })}`;
}

export function formatDate(value) {
    if (!value) return '—';
    const d = new Date(value);
    if (Number.isNaN(d.getTime())) return String(value);
    return d.toLocaleDateString('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}

export function can(user, permission) {
    if (!user || !Array.isArray(user.permissions)) return false;
    return user.permissions.includes(permission);
}

export function canAny(user, permissions) {
    return permissions.some((p) => can(user, p));
}

export function hasRole(user, role) {
    if (!user || !Array.isArray(user.roles)) return false;
    return user.roles.includes(role);
}
