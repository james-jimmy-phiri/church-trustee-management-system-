<div id="en-offline-banner" style="display:none; position:fixed; bottom:16px; right:16px; z-index:9999; background:#b45309; color:#fff; padding:10px 14px; border-radius:10px; font-size:13px; font-weight:600; box-shadow:0 4px 12px rgba(0,0,0,.2);">
    Offline mode — entries are saved locally as drafts until connection returns.
    <a href="/offline.html" style="color:#fef3c7; text-decoration:underline; margin-left:8px;">Open Offline Pad</a>
</div>
<script>
(function () {
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js').catch(function () {});
    }

    function updateOnlineBanner() {
        const banner = document.getElementById('en-offline-banner');
        if (!banner) return;
        banner.style.display = navigator.onLine ? 'none' : 'block';
    }

    function setFieldValue(form, suffix, val) {
        const el = form.querySelector(`[id$=".${suffix}"], [id="${suffix}"]`);
        if (!el || val === undefined || val === null) return;
        el.value = String(val);
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function renderOfflineOfferingImporter(form) {
        if (!window.location.pathname.includes('/offerings/create')) return;
        const existing = document.getElementById('en-offline-draft-importer');
        if (existing) existing.remove();

        const drafts = JSON.parse(localStorage.getItem('en_offline_offering_drafts') || '[]');
        if (!drafts.length) return;

        const box = document.createElement('div');
        box.id = 'en-offline-draft-importer';
        box.style.cssText = 'margin-bottom:16px; padding:12px 14px; border-radius:10px; border:1px solid #a7f3d0; background:#ecfdf5; color:#065f46; font-size:13px;';

        const d = drafts[0];
        const total = Number(d.cash || 0) + Number(d.mobile || 0);
        box.innerHTML = `
            <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px;">
                <div>
                    <strong>Offline Offering Draft Ready (${drafts.length}):</strong>
                    ${d.service_date} &bull; ${d.category} &bull; Total MWK ${total.toLocaleString()}
                </div>
                <div style="display:flex; gap:8px;">
                    <button type="button" id="en-apply-offline-draft" style="background:#059669; color:#fff; border:0; padding:6px 10px; border-radius:6px; font-weight:600; cursor:pointer;">Fill Form</button>
                    <button type="button" id="en-discard-offline-draft" style="background:#e5e7eb; color:#111827; border:0; padding:6px 10px; border-radius:6px; font-weight:600; cursor:pointer;">Discard</button>
                </div>
            </div>
        `;
        form.prepend(box);

        document.getElementById('en-apply-offline-draft').addEventListener('click', () => {
            setFieldValue(form, 'service_date', d.service_date);
            setFieldValue(form, 'cash_amount', d.cash || 0);
            setFieldValue(form, 'mobile_money_amount', d.mobile || 0);
            setFieldValue(form, 'amount', total.toFixed(2));
            setFieldValue(form, 'description', `[${d.category}] ${d.notes || ''}`.trim());
        });

        document.getElementById('en-discard-offline-draft').addEventListener('click', () => {
            drafts.shift();
            localStorage.setItem('en_offline_offering_drafts', JSON.stringify(drafts));
            renderOfflineOfferingImporter(form);
        });
    }

    const DRAFT_PREFIX = 'en_form_draft:';
    function attachDraftSaver() {
        const path = window.location.pathname;
        if (!path.includes('/create')) return;
        const form = document.querySelector('form.fi-form');
        if (!form) return;

        renderOfflineOfferingImporter(form);

        if (form.dataset.enDraftBound) return;
        form.dataset.enDraftBound = '1';

        const key = DRAFT_PREFIX + path;
        const saved = localStorage.getItem(key);
        if (saved) {
            try {
                const values = JSON.parse(saved);
                Object.entries(values).forEach(([id, val]) => {
                    const el = form.querySelector(`[id="${CSS.escape(id)}"]`);
                    if (el && !el.value && typeof val === 'string') {
                        el.value = val;
                        el.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                });
            } catch (_) {}
        }

        form.addEventListener('input', () => {
            const data = {};
            form.querySelectorAll('input[id], textarea[id], select[id]').forEach((el) => {
                if (el.type !== 'file' && el.type !== 'hidden' && el.id) {
                    data[el.id] = el.value;
                }
            });
            localStorage.setItem(key, JSON.stringify(data));
        });

        form.addEventListener('submit', () => {
            localStorage.removeItem(key);
        });
    }

    window.addEventListener('online', updateOnlineBanner);
    window.addEventListener('offline', updateOnlineBanner);
    document.addEventListener('DOMContentLoaded', () => { updateOnlineBanner(); attachDraftSaver(); });
    document.addEventListener('livewire:navigated', () => { updateOnlineBanner(); attachDraftSaver(); });
})();
</script>
