/* ---------- Library MS front-end JS ----------
   - Sidebar toggle (mobile)
   - Generic AJAX POST helper returning JSON
   - Toast notifications
   - confirm-and-act handlers via data-action attributes
------------------------------------------------ */

document.addEventListener('DOMContentLoaded', () => {

    // Sidebar toggle on mobile
    const sidebar = document.getElementById('sidebar');
    document.getElementById('menuToggle')?.addEventListener('click', () => {
        sidebar?.classList.toggle('show');
    });

    // Generic "data-action" buttons -> POST to ajax/<action>.php
    document.body.addEventListener('click', async (ev) => {
        const btn = ev.target.closest('[data-action]');
        if (!btn) return;
        ev.preventDefault();

        const action = btn.dataset.action;                 // e.g. "return_loan"
        const confirmMsg = btn.dataset.confirm;
        if (confirmMsg && !confirm(confirmMsg)) return;

        // collect all data-* attributes except helper ones
        const payload = {};
        Object.keys(btn.dataset).forEach(k => {
            if (!['action','confirm'].includes(k)) payload[k] = btn.dataset[k];
        });

        btn.disabled = true;
        const orig = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

        try {
            const res = await api(`ajax/${action}.php`, payload);
            toast(res.message || 'Done', res.success ? 'success' : 'danger');
            if (res.success && res.reload !== false) {
                setTimeout(() => location.reload(), 600);
            }
        } catch (e) {
            toast('Request failed: ' + e.message, 'danger');
        } finally {
            btn.disabled = false;
            btn.innerHTML = orig;
        }
    });

    // AJAX forms: any <form data-ajax> serialises and posts as JSON
    document.body.addEventListener('submit', async (ev) => {
        const form = ev.target.closest('form[data-ajax]');
        if (!form) return;
        ev.preventDefault();
        const fd = new FormData(form);
        const payload = {};
        fd.forEach((v, k) => payload[k] = v);

        const btn = form.querySelector('[type=submit]');
        if (btn) { btn.disabled = true; }

        try {
            const res = await api(form.getAttribute('data-ajax'), payload);
            toast(res.message || 'Saved', res.success ? 'success' : 'danger');
            if (res.success) {
                if (res.redirect) location.href = res.redirect;
                else if (res.reload !== false) setTimeout(() => location.reload(), 600);
            }
        } catch (e) {
            toast('Request failed: ' + e.message, 'danger');
        } finally {
            if (btn) btn.disabled = false;
        }
    });
});

/** POST JSON to a URL, return parsed JSON. */
async function api(url, payload) {
    const resp = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload || {})
    });
    let data;
    try { data = await resp.json(); }
    catch (_) { throw new Error('Invalid server response'); }
    if (!resp.ok || !data.success) {
        throw new Error(data.message || ('HTTP ' + resp.status));
    }
    return data;
}

/** Show a Bootstrap toast in the corner. */
function toast(msg, type = 'success') {
    let host = document.getElementById('toast');
    if (!host) {
        host = document.createElement('div');
        host.id = 'toast';
        host.className = 'toast-container';
        document.body.appendChild(host);
    }
    const el = document.createElement('div');
    el.className = `toast align-items-center text-white bg-${type} border-0 show mb-2`;
    el.role = 'alert';
    el.innerHTML = `<div class="d-flex"><div class="toast-body">${msg}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>`;
    host.appendChild(el);
    setTimeout(() => el.remove(), 4000);
}
