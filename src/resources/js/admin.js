import * as bootstrap from 'bootstrap';
import Sortable from 'sortablejs';

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const token = $('meta[name="csrf-token"]')?.content;
const words = JSON.parse(document.body.dataset.i18n || '{}');
const t = (k, v = {}) => Object.entries(v).reduce((s, [a, b]) => s.replaceAll(`:${a}`, b), words[k] ?? k);
const fmt = (n) => n.toLocaleString('en');
const send = (url, method, body) => fetch(url, { method, headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify(body) }).then((r) => { if (!r.ok) throw new Error(r.status); return r; });
const toast = (text, bad = false) => {
    const el = document.createElement('div');
    el.className = `toast align-items-center border-0 ${bad ? 'text-bg-danger' : 'text-bg-dark'}`; el.role = bad ? 'alert' : 'status';
    const row = document.createElement('div'); row.className = 'd-flex';
    const b = document.createElement('div'); b.className = 'toast-body'; b.textContent = text;
    const x = document.createElement('button'); x.type = 'button'; x.className = 'btn-close btn-close-white me-2 m-auto'; x.dataset.bsDismiss = 'toast'; x.ariaLabel = t('Close');
    row.append(b, x); el.append(row); $('#toasts').append(el);
    const bt = new bootstrap.Toast(el, { delay: bad ? 8000 : 3500 }); el.addEventListener('hidden.bs.toast', () => el.remove()); bt.show();
};
$$('[data-flash]').forEach((e) => toast(e.dataset.flash, e.dataset.kind === 'bad'));

// Ctrl+K: search
addEventListener('keydown', (e) => { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { const i = $('#find'); if (i) { e.preventDefault(); i.focus(); i.select(); } } });

// switches in lists
$$('[data-toggle-url]').forEach((i) => i.addEventListener('change', async () => {
    i.disabled = true;
    try { await send(i.dataset.toggleUrl, 'PATCH', { field: i.dataset.field, on: i.checked }); toast(t('Saved.')); } catch { i.checked = !i.checked; toast(t('Could not save. Reload the page and try again.'), true); }
    i.disabled = false;
}));

// order by dragging, or with the arrow keys on the handle
const saveOrder = async (list) => { try { await send(list.dataset.order, 'POST', { ids: $$('[data-id]', list).map((x) => Number(x.dataset.id)) }); toast(t('Order saved.')); } catch { toast(t('Could not save the order.'), true); } };
$$('[data-order]').forEach((list) => {
    Sortable.create(list, { handle: '.grip', draggable: '[data-id]', animation: 150, onEnd: (e) => e.oldIndex !== e.newIndex && saveOrder(list) });
    list.addEventListener('keydown', (e) => {
        if (!e.target.classList.contains('grip') || !['ArrowUp', 'ArrowDown'].includes(e.key)) return;
        e.preventDefault(); const row = e.target.closest('[data-id]'), sib = e.key === 'ArrowUp' ? row.previousElementSibling : row.nextElementSibling;
        if (!sib) return; e.key === 'ArrowUp' ? sib.before(row) : sib.after(row); e.target.focus(); saveOrder(list);
    });
});

// dashboard: each person moves and hides their own cards
const grid = $('[data-layout]');
if (grid) {
    const panel = $('#vx-customize'), btn = $('[data-customize]'), cols = $$('[data-col]', grid);
    const open = (on) => { panel.hidden = !on; grid.classList.toggle('editing', on); btn.setAttribute('aria-expanded', String(on)); if (on) panel.scrollIntoView({ block: 'nearest' }); };
    btn.addEventListener('click', () => open(panel.hidden));
    $('[data-customize-done]').addEventListener('click', () => { open(false); btn.focus(); });
    const layout = () => ({ ...Object.fromEntries(cols.map((c) => [c.dataset.col, $$(':scope > [data-card]', c).map((x) => x.dataset.card)])), hidden: $$('[data-show-card]', panel).filter((i) => !i.checked).map((i) => i.value) });
    const save = async (reload = false) => { try { await send(grid.dataset.layout, 'PUT', layout()); if (reload) location.reload(); else toast(t('Saved.')); } catch { toast(t('Could not save. Reload the page and try again.'), true); } };
    cols.forEach((c) => Sortable.create(c, { group: 'dash', handle: '.grip', draggable: '[data-card]', animation: 150, onEnd: (e) => (e.from !== e.to || e.oldIndex !== e.newIndex) && save() }));
    grid.addEventListener('keydown', (e) => {
        const g = e.target.closest('.grip'); if (!g || !['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(e.key)) return;
        e.preventDefault(); const slot = g.closest('[data-card]');
        if (e.key === 'ArrowUp' || e.key === 'ArrowDown') { const sib = e.key === 'ArrowUp' ? slot.previousElementSibling : slot.nextElementSibling; if (!sib) return; e.key === 'ArrowUp' ? sib.before(slot) : sib.after(slot); }
        else { const other = cols.find((c) => c !== slot.parentElement); if (!other) return; other.prepend(slot); }
        g.focus(); save();
    });
    // hide from the card's bar, or tick / untick in the panel (a card shown again is read from the server)
    const drop = (slot) => slot?.parentNode?.removeChild(slot);
    grid.addEventListener('click', (e) => { const b = e.target.closest('[data-hide-card]'); if (!b) return; const slot = b.closest('[data-card]'), box = $$('[data-show-card]', panel).find((i) => i.value === slot.dataset.card); if (box) box.checked = false; drop(slot); save(); });
    $$('[data-show-card]', panel).forEach((i) => i.addEventListener('change', () => { const slot = $$('[data-card]', grid).find((x) => x.dataset.card === i.value); if (i.checked) save(!slot); else { drop(slot); save(); } }));
}

// dashboard cards of connected plugins load after the page; the answer is made by this system, not by the plugin
document.querySelectorAll('[data-load]').forEach(async (el) => { try { const r = await fetch(el.dataset.load, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }); if (!r.ok) throw 0; el.innerHTML = await r.text(); } catch { el.firstElementChild.textContent = el.dataset.fail; } });
// a button of a connected plugin may ask first
document.addEventListener('submit', e => { const q = e.target.dataset?.ask; if (q && !confirm(q)) e.preventDefault(); });
// delete confirmation
const del = $('#del');
if (del) del.addEventListener('show.bs.modal', (e) => { const b = e.relatedTarget; $('form', del).action = b.dataset.url; $('[data-name]', del).textContent = b.dataset.name; });

// password: show / hide
/* ---------- person form: WhatsApp "Same as phone", and the address country pre-fills empty phone countries ---------- */
const setField = (id, v) => { const f = document.getElementById(id); if (f && f.value !== v) { f.value = v; f.dispatchEvent(new Event('input', { bubbles: true })); f.dispatchEvent(new Event('change', { bubbles: true })); } };
$$('[data-copy-phone]').forEach((b) => b.addEventListener('click', () => {
    setField('whatsapp_country', document.getElementById('phone_country')?.value ?? '');
    setField('whatsapp', document.getElementById('phone')?.value ?? '');
    document.getElementById('whatsapp')?.focus();
}));
$$('[data-country]').forEach((s) => s.addEventListener('change', () => {
    ['phone_country', 'whatsapp_country'].forEach((id) => { const f = document.getElementById(id); if (f && !f.value && s.value) setField(id, s.value); });
}));

$$('[data-reveal]').forEach((b) => b.addEventListener('click', () => { const i = document.getElementById(b.dataset.reveal); i.type = i.type === 'password' ? 'text' : 'password'; b.setAttribute('aria-pressed', String(i.type === 'text')); }));

/* ---------- forms ---------- */
const form = $('form[data-edit]');
if (form) {
    // language tabs
    $$('.lang', form).forEach((box) => {
        const btns = $$('.lang-tabs button', box);
        const open = (l) => { btns.forEach((b) => { b.classList.toggle('on', b.dataset.l === l); b.setAttribute('aria-selected', String(b.dataset.l === l)); }); $$('[data-lang]', box).forEach((p) => { p.hidden = p.dataset.lang !== l; }); };
        btns.forEach((b) => b.addEventListener('click', () => open(b.dataset.l)));
        const mark = () => btns.forEach((b) => { const pane = $(`[data-lang="${b.dataset.l}"]`, box); b.classList.toggle('miss', !$('input, textarea', pane)?.value.trim()); b.classList.toggle('bad', !!$('.is-invalid', pane)); });
        box.addEventListener('input', mark); mark();
        const bad = $('.is-invalid', box); if (bad) open(bad.closest('[data-lang]').dataset.lang);
    });
    // hidden required fields in another language tab
    form.addEventListener('invalid', (e) => { const p = e.target.closest('[data-lang]'); if (p?.hidden) $(`.lang-tabs [data-l="${p.dataset.lang}"]`, p.closest('.lang')).click(); }, true);
    // repeatable lines
    $$('[data-rows]', form).forEach((box) => {
        const list = $('.rows', box), tpl = $('template', box); let n = list.children.length;
        $('[data-add]', box).addEventListener('click', () => { const f = document.createElement('div'); f.innerHTML = tpl.innerHTML.replaceAll('__N__', `n${n++}`); const row = f.firstElementChild; list.append(row); $('input:not([type=hidden])', row)?.focus(); dirty(); });
        list.addEventListener('click', (e) => { const b = e.target.closest('.del'); if (b) { b.closest('.row-x').remove(); dirty(); } });
        Sortable.create(list, { handle: '.grip', animation: 150, onEnd: () => dirty() });
        list.addEventListener('keydown', (e) => { if (!e.target.classList.contains('grip') || !['ArrowUp', 'ArrowDown'].includes(e.key)) return; e.preventDefault(); const row = e.target.closest('.row-x'), sib = e.key === 'ArrowUp' ? row.previousElementSibling : row.nextElementSibling; if (sib) { e.key === 'ArrowUp' ? sib.before(row) : sib.after(row); e.target.focus(); dirty(); } });
    });
    // own values or inherited
    $$('[data-inherit]', form).forEach((i) => i.addEventListener('change', () => { const c = i.closest('[data-part]'), own = $('[data-own]', c); own.hidden = own.disabled = i.checked; $('[data-inherited]', c).hidden = !i.checked; }));
    // role: select all in a group
    $$('[data-all]', form).forEach((b) => b.addEventListener('click', () => { const x = $$('input[type=checkbox]:not(:disabled)', b.closest('.card')), on = x.some((i) => !i.checked); x.forEach((i) => { i.checked = on; }); dirty(); }));
    // icon picker
    $$('.icons', form).forEach((box) => { const i = document.getElementById(box.dataset.for); $$('button', box).forEach((b) => b.addEventListener('click', () => { i.value = b.dataset.d; $$('button', box).forEach((x) => { x.classList.toggle('on', x === b); x.setAttribute('aria-pressed', String(x === b)); }); dirty(); })); });
    // dependent select (category of a division)
    $$('select[data-parent]', form).forEach((sel) => {
        const parent = form.elements[sel.dataset.parent], all = [...sel.options];
        const run = () => { const v = parent.value, cur = sel.value; sel.replaceChildren(...all.filter((o) => !o.value || o.dataset.parentId === v)); sel.value = [...sel.options].some((o) => o.value === cur) ? cur : ''; };
        parent.addEventListener('change', run); run();
    });
    // web address from the English name (new records only)
    $$('[data-slug-from]', form).forEach((i) => { const src = $(`[name="${i.dataset.slugFrom}"]`, form); let touched = !!i.value; i.addEventListener('input', () => { touched = !!i.value; }); src?.addEventListener('input', () => { if (!touched) i.value = src.value.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 60); }); });
    // image preview
    $$('input[type=file][data-preview]', form).forEach((i) => i.addEventListener('change', () => { const f = i.files[0], img = document.getElementById(i.dataset.preview); if (f) { img.src = URL.createObjectURL(f); img.hidden = false; } }));
    // unsaved changes
    let changed = false;
    function dirty() { changed = true; const d = $('.dirty', form); if (d) d.hidden = false; }
    form.addEventListener('input', dirty); form.addEventListener('change', dirty);
    form.addEventListener('submit', () => { changed = false; $('button[type=submit]', form).disabled = true; });
    addEventListener('beforeunload', (e) => { if (changed) e.preventDefault(); });
    addEventListener('keydown', (e) => { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); form.requestSubmit(); } });
    $('.is-invalid', form)?.focus();
}

/* ---------- dashboard: activity chart (one series; columns, hover + keyboard tooltip) ---------- */
const chart = $('.vx-chart');
if (chart) {
    const all = JSON.parse(chart.dataset.chart), plot = $('.vx-chart-plot', chart), tip = $('.vx-tip', chart), card = chart.closest('.card');
    const el = (tag, cls) => { const e = document.createElement(tag); if (cls) e.className = cls; return e; };
    const nice = (m) => { if (m <= 4) return Math.max(m, 1); const p = 10 ** Math.floor(Math.log10(m)), f = m / p; return (f <= 1 ? 1 : f <= 2 ? 2 : f <= 5 ? 5 : 10) * p; };
    const draw = (days) => {
        const rows = all.slice(-days), top = nice(Math.max(...rows.map((r) => r.n))), total = rows.reduce((s, r) => s + r.n, 0);
        $('[data-total]', card).textContent = fmt(total);
        $('[data-total-label]', card).textContent = t(total === 1 ? 'action in the last :d days' : 'actions in the last :d days', { d: days });
        const y = el('div', 'vx-y'), area = el('div', 'vx-area'), x = el('div', 'vx-x');
        [0, top / 2, top].forEach((v) => {
            if (v !== Math.round(v)) return;
            const s = el('span'); s.style.bottom = `${(v / top) * 100}%`; s.textContent = fmt(v); y.append(s);
            if (v) { const g = el('i', 'g'); g.style.bottom = `${(v / top) * 100}%`; area.append(g); }
        });
        rows.forEach((r, i) => {
            const last = i === rows.length - 1;
            const c = el('div', 'vx-col'); c.tabIndex = 0; c.setAttribute('aria-label', `${r.label}: ${fmt(r.n)}`);
            if (!r.n) c.classList.add('zero');
            if (last) c.classList.add('today');
            const b = el('i'); b.style.height = r.n ? `${Math.max(2, (r.n / top) * 100)}%` : '2px'; c.append(b);
            const show = () => {
                const v = el('b'); v.textContent = t(r.n === 1 ? ':n action' : ':n actions', { n: fmt(r.n) });
                const d = el('span'); d.textContent = last ? `${t('Today')}, ${r.label}` : r.label;
                tip.replaceChildren(v, d);
                const pr = chart.getBoundingClientRect(), br = b.getBoundingClientRect();
                tip.hidden = false; const half = tip.offsetWidth / 2, cx = br.left - pr.left + br.width / 2;
                tip.style.left = `${Math.min(Math.max(cx, half + 4), pr.width - half - 4)}px`; tip.style.top = `${br.top - pr.top - 8}px`;
            };
            const hide = () => { tip.hidden = true; };
            c.addEventListener('pointerenter', show); c.addEventListener('focus', show); c.addEventListener('pointerleave', hide); c.addEventListener('blur', hide);
            area.append(c);
        });
        [rows[0], rows[Math.floor(rows.length / 2)], rows[rows.length - 1]].forEach((r, i) => { const s = el('span'); s.textContent = i === 2 ? t('Today') : r.label; x.append(s); });
        plot.replaceChildren(y, area, x);
    };
    $$('.vx-seg button', card).forEach((b) => b.addEventListener('click', () => {
        $$('.vx-seg button', card).forEach((o) => { o.classList.toggle('on', o === b); o.setAttribute('aria-pressed', String(o === b)); });
        draw(Number(b.dataset.range));
    }));
    draw(Number(chart.dataset.range));
}

/* ---------- sidebar menus: one open at a time; on page load the server opens only the menu holding the page ---------- */
const navBtns = $$('.vx-group-btn');
// the short opening animation plays only when a person opens a menu, never on page load
const setOpen = (b, open) => {
    const list = document.getElementById(b.getAttribute('aria-controls'));
    const opening = open && list.hidden;
    b.setAttribute('aria-expanded', String(open)); list.hidden = !open;
    if (opening) { list.classList.add('vx-opening'); list.addEventListener('animationend', () => list.classList.remove('vx-opening'), { once: true }); }
};
navBtns.forEach((b) => b.addEventListener('click', () => {
    const open = b.getAttribute('aria-expanded') !== 'true';
    navBtns.forEach((x) => setOpen(x, x === b && open));
}));
// the old "remember the last menu" cookie is no longer used: expire it once
if (document.cookie.includes('vx_nav=')) document.cookie = 'vx_nav=; path=/; max-age=0; SameSite=Lax; Secure';

/* ---------- page loader: thin bar at the top while a page loads ---------- */
const loader = $('.vx-loader');
if (loader) {
    const done = () => loader.classList.add('done');
    if (document.readyState === 'complete') done(); else addEventListener('load', done);
    const go = () => { loader.classList.remove('done'); loader.classList.add('go'); };
    document.addEventListener('click', (e) => {
        const a = e.target.closest('a[href]');
        if (!a || e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || a.target || a.hasAttribute('download')) return;
        const u = new URL(a.href, location.href);
        if (u.origin !== location.origin || (u.pathname === location.pathname && u.search === location.search && u.hash)) return;
        go();
    });
    document.addEventListener('submit', (e) => { if (!e.defaultPrevented) go(); });
    addEventListener('pageshow', (e) => { if (e.persisted) { loader.classList.remove('go'); done(); } });
}

/* ---------- header notifications: opening the bell marks them as seen ---------- */
const bell = $('.vx-notify');
if (bell) bell.addEventListener('shown.bs.dropdown', () => {
    if (!bell.hasAttribute('data-unseen')) return;
    bell.removeAttribute('data-unseen');
    fetch('/notifications/seen', { method: 'POST', headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content, 'Accept': 'application/json' } })
        .then((r) => { if (r.ok) bell.querySelector('.vx-dot')?.remove(); });
});
