export function Field({ label, error, hint, warning, required, children, className = '' }) {
    return (
        <div className={className}>
            {label && (
                <label className="mb-1.5 block text-sm font-medium text-slate-700">
                    {label}
                    {required && <span className="ml-0.5 text-rose-600">*</span>}
                </label>
            )}
            {children}
            {hint && !error && !warning && <p className="mt-1 text-xs text-slate-500">{hint}</p>}
            {warning && !error && <p className="mt-1 text-xs font-medium text-amber-600">{warning}</p>}
            {error && <p className="mt-1 text-xs font-medium text-rose-600">{error}</p>}
        </div>
    );
}

export function TextInput({ className = '', ...props }) {
    return (
        <input
            className={`block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs placeholder:text-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 ${className}`}
            {...props}
        />
    );
}

export function SelectInput({ className = '', children, ...props }) {
    return (
        <select
            className={`block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 ${className}`}
            {...props}
        >
            {children}
        </select>
    );
}

export function TextareaInput({ className = '', rows = 3, ...props }) {
    return (
        <textarea
            rows={rows}
            className={`block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs placeholder:text-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 ${className}`}
            {...props}
        />
    );
}
