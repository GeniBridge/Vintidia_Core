(() => {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const still = matchMedia('(prefers-reduced-motion: reduce)').matches, root = document.documentElement;
  const press = (list, b) => list.forEach(x => x.setAttribute('aria-pressed', x === b));

  // Header: current page, line under it once the page moves
  const top = $('.top'), burger = $('.burger'), drawer = $('#drawer'), scrim = $('.scrim');
  const down = () => top.classList.toggle('down', scrollY > 4 || !!$('.lx')); addEventListener('scroll', down, { passive: true }); down();
  $$('[data-n]').forEach(a => a.dataset.n === document.body.dataset.page && (a.classList.add('cur'), a.setAttribute('aria-current', 'page')));

  // Menu: opens under the header with the mouse, with Enter, or with a tap. A mouse click still goes to the page.
  const tabs = $$('[data-sheet]'); let open = null, timer;
  const show = t => { clearTimeout(timer); if (open === t) return; if (open) hide(); open = t; t.setAttribute('aria-expanded', true); $('#sheet-' + t.dataset.sheet).hidden = scrim.hidden = false; top.classList.add('open'); };
  const hide = focus => { clearTimeout(timer); if (!open) return; const t = open; open = null; t.setAttribute('aria-expanded', false); $('#sheet-' + t.dataset.sheet).hidden = scrim.hidden = true; top.classList.remove('open'); if (focus) t.focus(); };
  const soon = (f, ms) => { clearTimeout(timer); timer = setTimeout(f, ms); };
  tabs.forEach(t => {
    let kind = '';
    t.addEventListener('pointerdown', e => kind = e.pointerType);
    t.addEventListener('pointerenter', e => e.pointerType === 'mouse' && soon(() => show(t), open ? 60 : 110));
    t.addEventListener('click', e => { if (e.metaKey || e.ctrlKey || e.shiftKey || (e.detail && kind === 'mouse')) return; e.preventDefault(); open === t ? hide() : show(t); kind = ''; });
    t.addEventListener('keydown', e => { if (e.key === 'ArrowDown' || e.key === ' ') { e.preventDefault(); show(t); $('a', $('#sheet-' + t.dataset.sheet)).focus(); } });
  });
  $$('.nav a:not([data-sheet]), .acc, .logo').forEach(a => a.addEventListener('pointerenter', () => open && soon(hide, 120)));
  top.addEventListener('pointerleave', e => e.pointerType === 'mouse' && soon(hide, 260));
  $$('.sheet').forEach(s => { s.addEventListener('pointerenter', () => clearTimeout(timer)); s.addEventListener('click', e => e.target.closest('a') && hide());
    s.addEventListener('focusout', e => e.relatedTarget && !s.contains(e.relatedTarget) && !tabs.includes(e.relatedTarget) && hide()); });
  scrim.onclick = () => hide();
  const phone = o => { burger.setAttribute('aria-expanded', o); drawer.hidden = !o; root.classList.toggle('lock', o); };
  burger.onclick = () => phone(drawer.hidden); drawer.onclick = e => e.target.closest('a') && phone(false);
  matchMedia('(min-width:1061px)').addEventListener('change', e => e.matches ? phone(false) : hide());
  addEventListener('keydown', e => { if (e.key !== 'Escape') return; if (open) hide(true); else if (!drawer.hidden) { phone(false); burger.focus(); } });

  // Home: the window changes between kinds of business, and in each one a payment moves the first number
  const sys = $('#systems');
  if (sys) {
    const hs = $('.hs'), dots = $$('button:not(.hs-p)', hs), play = $('.hs-p', hs), wins = $$('.hsl', sys), fmt = n => n.toLocaleString('en-US'); let at = 0, on = !still, over = false, seen = true, x0 = 0, age = 0;
    const money = w => $('[data-from]', w), fresh = w => { const m = money(w); w.classList.remove('ok'); m.textContent = fmt(+m.dataset.from); m.closest('dd').classList.remove('flash'); age = 0; };
    const go = n => { at = (n + wins.length) % wins.length; fresh(wins[at]); press(dots, dots[at]); wins.forEach((w, i) => w.classList.toggle('at', i === at)); $('b', hs).textContent = wins[at].dataset.name; };
    const paid = w => { const m = money(w), a = +m.dataset.from, d = +m.dataset.add, t0 = performance.now(); w.classList.add('ok'); m.closest('dd').classList.add('flash'); (function f(t) { if (!w.classList.contains('ok')) return; const q = still ? 1 : Math.min(1, Math.max(0, (t - t0) / 600)); m.textContent = fmt(Math.round(a + d * (1 - (1 - q) ** 3))); if (q < 1) requestAnimationFrame(f); })(t0); };
    const set = v => { on = v; hs.classList.toggle('off', !on); play.setAttribute('aria-label', on ? play.dataset.pause : play.dataset.play); };
    dots.forEach((t, i) => t.onclick = () => { set(false); go(i); }); play.onclick = () => { set(!on); if (on) go(at + 1); };
    sys.addEventListener('pointerenter', e => over = e.pointerType === 'mouse'); sys.addEventListener('pointerleave', () => over = false);
    sys.addEventListener('touchstart', e => x0 = e.touches[0].clientX, { passive: true });
    sys.addEventListener('touchend', e => { const d = e.changedTouches[0].clientX - x0; if (Math.abs(d) > 45) { set(false); go(at + ((d < 0) === (root.dir !== 'rtl') ? 1 : -1)); } });
    new IntersectionObserver(([e]) => seen = e.isIntersecting, { threshold: .25 }).observe(sys);
    set(on); setInterval(() => { if (!seen || document.hidden || root.classList.contains('ld-on')) return; age += 100; if (age === 1500 && !still) paid(wins[at]); if (age >= 4200 && on && !over) go(at + 1); }, 100);
  }

  // Home: the small screens settle when they come into view
  const minis = $$('.mi'); if (minis.length) { root.classList.add('js'); const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { threshold: .45 }); minis.forEach(x => io.observe(x)); }

  // Home: take a payment. It plays once on its own, then the button does it again with the next bill
  const py = $('#pay');
  if (py) {
    const sec = $('#paid'), btn = $('.pay', py), bills = $$('.py-o', py), tiles = $$('.py-r>div', py), says = $$(':scope>div>ul>li', sec), ol = $('ol', py), say = $('[role=status]', py), V = { sales: 12385, milk: 6.4, bread: 14 }, rest = ms => new Promise(r => setTimeout(r, still ? 0 : ms)); let at = 0, no = 1041, busy = false;
    const put = (k, v, dec = 0) => { V[k] = v; const e = $(`[data-k=${k}]`, py); e.textContent = dec ? v.toFixed(dec) : Math.round(v).toLocaleString('en-US'); return e; };
    const climb = (from, to) => { const t0 = performance.now(); if (still) return put('sales', to); (function f(t) { const q = Math.min(1, Math.max(0, (t - t0) / 600)); put('sales', from + (to - from) * (1 - (1 - q) ** 3)); if (q < 1) requestAnimationFrame(f); })(t0); };
    const step = i => { sec.classList.toggle('run', i >= 0); [tiles, says].forEach(l => l.forEach((x, n) => x.classList.toggle('on', n === i))); };
    const take = async () => {
      if (busy) return; busy = true; const b = bills[at], d = b.dataset; btn.classList.add('ok'); await rest(400);
      $('.py-n em bdi', py).textContent = d.total; step(0); climb(V.sales, V.sales + +d.total); await rest(1300);
      step(1); if (V.milk - d.milk < 1) { V.milk = 10; V.bread = 20; }  // a new delivery
      put('milk', V.milk - d.milk, 1).closest('li').lastElementChild.style.setProperty('--w', V.milk * 10 + '%'); put('bread', V.bread - d.bread).closest('li').lastElementChild.style.setProperty('--w', V.bread * 5 + '%'); await rest(1300);
      step(2); const li = ol.firstElementChild.cloneNode(true); li.children[0].textContent = 'INV-' + ++no; li.children[1].textContent = $('h3', b).textContent; li.children[2].textContent = d.total; li.className = 'new'; ol.prepend(li); ol.lastElementChild.remove(); await rest(1500);
      say.textContent = say.dataset.said; step(-1); b.hidden = true; at = (at + 1) % bills.length; bills[at].hidden = false; btn.classList.remove('ok'); busy = false;
    };
    btn.onclick = () => { say.textContent = ''; take(); };
    if (!still) { const io = new IntersectionObserver(([e]) => { if (e.isIntersecting) { io.disconnect(); setTimeout(take, 700); } }, { threshold: .6 }); io.observe(py); }
  }

  // Marketplace: filters on the side. The choice is kept in the address, so a filtered page can be shared.
  const filt = $('#filter');
  if (filt) {
    const items = $$('#plugins li'), head = $('.res-h h2'), clr = $('.clr'), box = $('details', filt), on = n => $$(`[name=${n}]:checked`, filt).map(x => x.value).filter(Boolean);
    const run = () => {
      const q = filt.q.value.trim().toLowerCase(), f = { for: on('for'), job: on('job'), state: on('state') }; let n = 0;
      items.forEach(l => { const ok = l.textContent.toLowerCase().includes(q) && Object.keys(f).every(k => !f[k].length || f[k].some(v => l.dataset[k].split(' ').includes(v))); l.hidden = !ok; n += ok; });
      head.textContent = head.dataset.t.replace('#', n); $('.none').hidden = n > 0;
      const u = new URLSearchParams(); if (q) u.set('q', q); Object.keys(f).forEach(k => f[k].length && u.set(k, f[k].join(' '))); clr.hidden = !u.size;
      history.replaceState(null, '', location.pathname + (u.size ? '?' + u : '') + location.hash);
    };
    const clear = () => { filt.reset(); run(); };
    const u = new URLSearchParams(location.search); filt.q.value = u.get('q') || ''; ['for', 'job', 'state'].forEach(k => (u.get(k) || '').split(' ').filter(Boolean).forEach(v => { const x = $$(`[name=${k}]`, filt).find(x => x.value === v); if (x) x.checked = true; }));
    filt.oninput = run; filt.onsubmit = e => { e.preventDefault(); run(); }; clr.onclick = () => { clear(); filt.q.focus(); }; run();
    const jump = () => { const l = items.find(x => '#' + x.id === location.hash); if (l && l.hidden) { clear(); l.scrollIntoView(); } }; addEventListener('hashchange', jump); jump();
    const small = matchMedia('(max-width:900px)'), fold = () => box.open = !small.matches; small.addEventListener('change', fold); fold();
  }

  // Industries: mark the one being read in the bar under the header
  const inav = $$('.inav a');
  if (inav.length) {
    const bar = $('.inav .wrap'), rows = $$('.irow'); let cur;
    const spot = () => { const row = rows.filter(x => x.getBoundingClientRect().top < innerHeight * .45).at(-1) || rows[0], a = inav.find(x => x.hash === '#' + row.id); if (a === cur) return; cur = a; inav.forEach(x => x === a ? x.setAttribute('aria-current', 'true') : x.removeAttribute('aria-current')); bar.scrollBy({ left: a.getBoundingClientRect().left - bar.getBoundingClientRect().left - (bar.clientWidth - a.offsetWidth) / 2, behavior: still ? 'auto' : 'smooth' }); };
    addEventListener('scroll', spot, { passive: true }); spot();
  }

  // Membership: what it includes for each industry
  const pb = $$('.pick button'); pb.forEach(b => b.onclick = () => { press(pb, b); $$('.plan-b>div').forEach(d => d.hidden = d.dataset.i !== b.dataset.i); });

  // Developers: what each call adds, and the section being read
  const calls = $$('.code button'); calls.forEach(b => b.onclick = () => { press(calls, b); $('.see').dataset.x = b.dataset.x; });
  const toc = $$('.toc a');
  if (toc.length) { const io = new IntersectionObserver(es => es.forEach(e => e.isIntersecting && toc.forEach(a => a.classList.toggle('at', a.hash === '#' + e.target.id))), { rootMargin: '-20% 0px -70% 0px' }); $$('.doc section').forEach(x => io.observe(x)); }

  // Sign up in six steps. Answers stay in this browser tab (never the password), so a refresh or a change of language keeps them.
  const join = $('#join');
  if (join) {
    const F = n => join.elements[n], D = join.dataset, steps = $$('.st', join), rail = $$('.jn-s button'), r = $$('[name=industry]', join), c = $$('[name=plugin]', join), sep = D.sep + ' ', done = $('.wz-ok'), next = $('[data-next]', join), back = $('[data-back]', join), KEY = 'vintidia-signup';
    const TEXT = ['other', 'business', 'slug', 'first', 'last', 'email', 'email2', 'country', 'city', 'mobile'];
    const name = x => $('span', x.closest('label')).textContent.trim(), kind = () => r.find(x => x.checked), v = n => F(n).value.trim(), picked = () => c.filter(x => x.checked);
    const dial = () => F('country').selectedOptions[0]?.dataset.dial || '', digits = () => v('mobile').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/\D/g, '');
    const act = () => { const i = kind(); return i ? (i.value === 'other' && v('other')) || name(i) : ''; };
    let at = 0, far = 0, own = false;

    // Errors sit under their field
    const err = (n, m) => { const e = $('#e-' + n); e.textContent = m || ''; e.hidden = !m; const i = $('#f-' + n); if (i) { m ? i.setAttribute('aria-invalid', 'true') : i.removeAttribute('aria-invalid'); i.setAttribute('aria-describedby', e.id); } return !m; };
    const need = n => err(n, v(n) ? '' : D.req), mailOk = s => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(s), strong = s => [s.length >= 10, /\p{L}/u.test(s) && /\d/.test(s)];
    const slugOk = s => /^[a-z0-9][a-z0-9-]{1,28}[a-z0-9]$/.test(s), live = { slug: {}, name: {} };
    const rule = {
      industry: () => err('industry', kind() ? '' : $('#e-industry').dataset.m), business: () => err('business', !v('business') ? D.req : live.name.q === v('business') && live.name.state === 'reserved' ? D.reserved : ''),
      slug: () => err('slug', !slugOk(v('slug')) ? D.slug : live.slug.q !== v('slug') ? '' : { taken: D.taken, reserved: D.reserved }[live.slug.state] || ''),
      first: () => need('first'), last: () => need('last'), email: () => err('email', !v('email') ? D.req : mailOk(v('email')) ? '' : D.email), email2: () => err('email2', !v('email2') ? D.req : v('email2').toLowerCase() === v('email').toLowerCase() ? '' : D.same),
      country: () => err('country', v('country') ? '' : D.country), city: () => need('city'), mobile: () => { const n = digits().length; return err('mobile', n >= 6 && n <= 14 ? '' : D.mobile); },
      password: () => err('password', strong(F('password').value).every(Boolean) ? '' : D.pass),
    };
    const RULES = [['industry'], ['business', 'slug'], ['first', 'last', 'country', 'city', 'mobile'], [], ['email', 'email2', 'password'], []];
    const check = s => { const bad = RULES[s].filter(n => !rule[n]()); if (bad.length) (bad[0] === 'industry' ? r[0] : $('#f-' + bad[0])).focus(); return !bad.length; };

    // One-time codes: sent when the last step opens, checked when the sixth digit is typed. A resend is possible after a minute.
    const otp = { email: {}, mobile: {} }, box = k => $(`[data-ch=${k}]`, join), dest = k => k === 'email' ? v('email').toLowerCase() : dial() + digits().replace(/^0+/, '');
    const post = async (path, d) => { try { const a = await fetch('/api/signup/' + path, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(d) }); if (a.ok) return await a.json(); } catch {} return { state: 'failed' }; };
    const tick = k => { const o = otp[k], b = $('.ag', box(k)); if (!b) return; const s = Math.ceil((o.until - Date.now()) / 1000); b.disabled = s > 0; b.textContent = s > 0 ? D.cIn.replace('#', s) : D.cAgain; };
    const draw = k => { const o = otp[k], p = $('.lv', box(k)), i = $('.cd', box(k)), s = o.state, t = { send: D.cSend, sent: D.cSent, ok: D.cOk, off: D.cOff, failed: D.cFailed, limit: D.cLimit }[s] || ''; $('bdi', box(k)).textContent = o.to || '';
      p.className = 'lv ' + (s === 'ok' ? 'ok' : s === 'send' ? 'wait' : ''); p.textContent = t; i.disabled = ['ok', 'off', 'send'].includes(s) || !o.id; $('[data-ed]', box(k)).hidden = s === 'ok';
      if (['sent', 'failed'].includes(s)) { const b = document.createElement('button'); b.type = 'button'; b.className = 'ag'; b.onclick = () => send(k); p.append(b); tick(k); } };
    const send = async k => { const o = otp[k] = { to: dest(k), state: 'send' }; err('c' + k); $('.cd', box(k)).value = ''; draw(k); const a = await post('code', { channel: k, to: o.to, lang: document.documentElement.lang }); if (otp[k] !== o) return;
      o.state = a.state === 'wait' || a.state === 'invalid' ? 'failed' : a.state; o.id = a.id; o.until = Date.now() + (a.wait || 0) * 1000; draw(k); save(); if (at === 5 && o.id && k === 'email') $('.cd', box(k)).focus({ preventScroll: true }); };
    const codes = () => ['email', 'mobile'].forEach(k => { const o = otp[k]; o.to === dest(k) && ['sent', 'ok', 'send'].includes(o.state) ? draw(k) : send(k); });
    const verified = () => { const open = ['email', 'mobile'].filter(k => !['ok', 'off'].includes(otp[k].state)); open.forEach(k => { if (otp[k].id && !$('#e-c' + k).textContent) err('c' + k, D.req); }); if (open.length) { const i = $('.cd', box(open[0])); (i.disabled ? $('.ag', box(open[0])) : i)?.focus(); } return !open.length; };
    ['email', 'mobile'].forEach(k => { const i = $('.cd', box(k)); $('[data-ed]', box(k)).onclick = () => { move(k === 'email' ? 4 : 2); F(k).focus(); };
      i.oninput = async () => { const c = i.value.replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/\D/g, '').slice(0, 6), o = otp[k]; i.value = c; err('c' + k); if (c.length < 6 || o.busy) return;
        o.busy = true; i.readOnly = true; const a = await post('verify', { id: o.id, code: c }); delete o.busy; i.readOnly = false; if (otp[k] !== o) return;
        if (a.state === 'ok') { o.state = 'ok'; draw(k); save(); const n = k === 'email' ? 'mobile' : 'email'; (otp[n].state === 'sent' ? $('.cd', box(n)) : next).focus(); }
        else { err('c' + k, { wrong: D.cWrong, expired: D.cExpired, locked: D.cLocked }[a.state] || D.cRetry); if (a.state !== 'failed') i.value = ''; i.focus(); } }; });
    setInterval(() => at === 5 && ['email', 'mobile'].forEach(tick), 1000);

    const save = () => { try { sessionStorage.setItem(KEY, JSON.stringify({ t: Object.fromEntries(TEXT.map(n => [n, F(n).value])), i: kind()?.value, p: picked().map(x => x.value), far, own, otp })); } catch {} };
    const plugs = reset => { const i = kind(); if (!i) return; const all = i.value === 'other'; c.forEach(x => { const l = x.closest('label'), f = l.dataset.for.split(' ').filter(Boolean), fit = f.includes(i.value); if (reset) x.checked = fit; l.hidden = !(all || !f.length || fit); if (l.hidden) x.checked = false; }); const s = $('.sb', steps[3]); s.textContent = all ? s.dataset.b : s.dataset.a.replace('#', name(i)); $('.su-x', join).hidden = !all; $('.pl', join).classList.toggle('all', all); };
    const paint = () => {
      rail.forEach((b, i) => { b.parentNode.className = i === at ? 'on' : i < far ? 'ok' : ''; b.disabled = i > far; i === at ? b.setAttribute('aria-current', 'step') : b.removeAttribute('aria-current'); });
      const t = $('.jn-s p'); t.textContent = t.dataset.t.replace('#', at + 1);
      const n = $('.ct', join); n.textContent = n.dataset.t.replace('#', picked().length); $('span[data-dial]', join).textContent = dial() || '+';
      strong(F('password').value).forEach((y, i) => $$('.rl li', join)[i].classList.toggle('ok', y));
    };
    const go = (n, focus = true) => { if (n === 5 && !strong(F('password').value).every(Boolean)) n = 4; at = n; far = Math.max(far, n); steps.forEach((s, i) => s.hidden = i !== n); join.hidden = false; done.hidden = true; $('.jn-s').hidden = false; back.hidden = n === 0; $('.jn-f p', join).hidden = n > 0; next.textContent = n === 5 ? next.dataset.last : next.dataset.next; paint(); save(); if (n === 5) codes();
      join.classList.toggle('mv', focus);
      if (focus) { $('h2', steps[n]).focus({ preventScroll: true }); scrollTo(0, 0); } };
    const move = n => { if (n === at) return; history.pushState({ s: n }, ''); go(n); };
    addEventListener('popstate', e => go(Math.min(e.state?.s ?? 0, far)));

    const summary = () => { const i = F('country').selectedOptions[0]; return [act(), v('business'), v('slug') + '.vintidia.me', v('first') + ' ' + v('last'), v('email'), dial() + ' ' + digits().replace(/^0+/, ''), v('city') + sep + i.textContent, picked().map(name).join(sep) || '-']; };
    const finish = () => {
      F('password').value = ''; $$('.cd', join).forEach(x => x.value = ''); paint(); const dl = $('dl', done), keys = dl.dataset.l.split('|'), vals = summary(); dl.replaceChildren(...keys.map((k, i) => { const d = document.createElement('div'), a = document.createElement('dt'), b = document.createElement('dd'), w = document.createElement('bdi'); a.textContent = k; w.textContent = vals[i]; b.append(w); d.append(a, b); return d; }));
      const body = keys.map((k, i) => `${k}: ${vals[i]}`).join('\n'); $('[data-mail]', done).href = `mailto:${D.to}?subject=${encodeURIComponent(D.sub)}&body=${encodeURIComponent(body)}`;
      const b = $('[data-copy]', done), label = b.dataset.l || (b.dataset.l = b.textContent); b.textContent = label; b.onclick = async () => { try { await navigator.clipboard.writeText(body); b.textContent = b.dataset.copy; } catch { getSelection().selectAllChildren(dl); } };
      join.hidden = true; done.hidden = false; $('.jn-s').hidden = true; $('h2', done).focus({ preventScroll: true }); scrollTo(0, 0);
    };

    // Real-time check: is the project address or the business name already used? Asked while typing; Continue waits for the answer.
    let timer, call, asking = null;
    const line = (n, cls, text, free) => { const p = $('#l-' + n); p.className = 'lv ' + cls; p.textContent = text; (free || []).forEach(x => { const b = document.createElement('button'); b.type = 'button'; b.textContent = x; b.dir = 'ltr'; b.onclick = () => { F('slug').value = x; own = true; ask(0); save(); F('slug').focus(); }; p.append(b); }); };
    const show = () => {
      const s = live.slug, n = live.name, up = x => x.state === 'down';
      line('slug', { wait: 'wait', free: 'ok' }[s.state] || '', { wait: D.wait, free: D.free.replace('#', '\u2068' + s.q + '.vintidia.me\u2069'), down: D.down }[s.state] || (s.free?.length ? D.try : ''), s.free);
      line('business', { wait: 'wait', free: 'ok' }[n.state] || '', { wait: D.wait, free: D.nfree, taken: D.nused }[n.state] || (up(n) && !up(s) ? D.down : ''));
      if (['taken', 'reserved'].includes(s.state)) rule.slug(); if (n.state === 'reserved') rule.business();
    };
    const ask = (delay = 350) => {
      const q = { slug: slugOk(v('slug')) ? v('slug') : '', name: v('business') }; clearTimeout(timer); call?.abort();
      for (const k of ['slug', 'name']) if (!q[k]) live[k] = {}; else if (live[k].q !== q[k] || ['wait', 'down'].includes(live[k].state)) live[k] = { q: q[k], state: 'wait' }; else q[k] = '';
      if (q.slug) err('slug'); if (q.name) err('business'); show(); if (!q.slug && !q.name) return asking = null;
      const mine = asking = new Promise(ok => timer = setTimeout(async () => {
        const c = call = new AbortController(), stop = setTimeout(() => c.abort(), 5000); let d = {};
        try { const a = await fetch(D.api, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(q), signal: c.signal }); if (a.ok) d = await a.json(); } catch {}
        clearTimeout(stop); if (asking === mine) { for (const k of ['slug', 'name']) if (q[k]) live[k] = { q: q[k], state: 'down', ...d[k] }; asking = null; show(); } ok();
      }, delay)); };
    const settle = async () => { if (!asking) return; next.setAttribute('aria-busy', 'true'); const end = Date.now() + 6000; while (asking && Date.now() < end) await Promise.race([asking, new Promise(r => setTimeout(r, 200))]); next.removeAttribute('aria-busy'); };

    join.onsubmit = async e => { e.preventDefault(); if (next.getAttribute('aria-busy')) return; if (at === 1) { await settle(); if (at !== 1) return; } if (!check(at)) return; if (at === 5 && !verified()) return; if (at < 5) return move(at + 1); const wrong = RULES.findIndex(l => l.some(n => !rule[n]())); wrong < 0 ? finish() : (move(wrong), check(wrong)); };
    back.onclick = () => move(at - 1); rail.forEach((b, i) => b.onclick = () => { if (i <= at || check(at)) move(i); }); $('[data-again]', done).onclick = () => go(0);
    r.forEach(x => x.onchange = () => { err('industry'); plugs(true); paint(); save(); }); c.forEach(x => x.onchange = () => { paint(); save(); });
    const slug = s => s.normalize('NFKD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+/, '');
    F('business').addEventListener('input', () => { if (!own) { F('slug').value = slug(F('business').value).slice(0, 30).replace(/-+$/, ''); if (F('slug').value) err('slug'); } ask(); });
    F('slug').addEventListener('input', () => { const i = F('slug'), s = slug(i.value); if (s !== i.value) i.value = s; own = !!s; ask(); });
    join.addEventListener('input', e => { const n = e.target.name; if (rule[n] && n !== 'industry' && !$('#e-' + n).hidden) rule[n](); if (n === 'email' && !$('#e-email2').hidden) rule.email2(); paint(); save(); });
    join.addEventListener('change', e => { const n = e.target.name; if (['email', 'email2', 'slug', 'mobile'].includes(n) && v(n)) rule[n](); });
    const eye = $('[data-eye]', join); eye.onclick = () => { const p = F('password'), on = p.type === 'password'; p.type = on ? 'text' : 'password'; eye.textContent = on ? eye.dataset.on : eye.dataset.off; eye.setAttribute('aria-pressed', on); p.focus(); };
    $('.gg', join).onclick = () => { const m = $('.or', join); $('span', m).textContent = m.dataset.m; F('email').focus(); };

    let old = {}; try { old = JSON.parse(sessionStorage.getItem(KEY)) || {}; } catch {}
    TEXT.forEach(n => F(n).value = old.t?.[n] || ''); own = !!old.own; const want = new URLSearchParams(location.search).get('for'), pre = r.some(x => x.value === want) ? want : old.i; r.forEach(x => x.checked = x.value === pre); plugs(true);
    if (pre && pre === old.i) c.forEach(x => x.checked = !x.closest('label').hidden && (old.p || []).includes(x.value));
    for (const k in otp) if (old.otp?.[k]?.state && old.otp[k].state !== 'send') otp[k] = old.otp[k]; const start = Math.min(history.state?.s || 0, old.far || 0); far = old.far || 0; history.replaceState({ s: start }, ''); go(start, false); if (v('slug') || v('business')) ask(0);
  }

  // Academy: finished lessons are remembered in this browser, in both languages
  const ll = $$('.ll');
  if (ll.length) {
    const KEY = 'vintidia-academy', read = () => { try { const d = JSON.parse(localStorage.getItem(KEY)); return Array.isArray(d) ? d : []; } catch { return []; } };
    const draw = () => { const d = read(); ll.forEach(l => { const a = $$('a', l), t = l.dataset.t, left = a.filter(x => !d.includes(x.dataset.l)); a.forEach(x => x.classList.toggle('ok', d.includes(x.dataset.l)));
      const p = $(`.pg[data-t=${t}]`), n = a.length - left.length; if (p && n) p.textContent = p.dataset.x.replace('#', n).replace('%', a.length); if (p) $('.br i').style.width = n / a.length * 100 + '%';
}); };
    draw(); addEventListener('pageshow', draw); const les = $('[data-done]'), side = $('.les details'); if (side && innerWidth <= 900) side.open = false;
    if (les) $('[data-next]', les).addEventListener('click', () => { try { localStorage.setItem(KEY, JSON.stringify([...new Set([...read(), les.dataset.done])])); } catch {} });
    $$('.cp').forEach(b => { const first = b.textContent; b.onclick = async () => { const c = $('code', b.closest('figure')); try { await navigator.clipboard.writeText(c.textContent); b.textContent = b.dataset.ok; setTimeout(() => b.textContent = first, 1800); } catch { getSelection().selectAllChildren(c); } }; });
  }

  // Academy accounts: register, log in, log out. The server decides who opens a lesson; this only shows the right buttons.
  const send = async (path, d = {}) => { try { const a = await fetch('/api/account/' + path, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(d) }); return a.ok ? await a.json() : { state: a.status === 429 ? 'limit' : 'down' }; } catch { return { state: 'down' }; } };
  const acc = $('[data-acc]');
  if (acc) {
    const D = acc.dataset, q = new URLSearchParams(location.search), reg = D.acc === 'register', course = reg || D.course ? 'build' : ['use', 'build'].includes(q.get('for')) ? q.get('for') : '', alertBox = $('.al[role]', acc), btn = $('[type=submit]', acc), all = [...acc.elements].filter(x => x.name);
    const err = (n, m) => { const e = $('#e-' + n, acc), i = $('#f-' + n, acc); e.textContent = m || ''; e.hidden = !m; m ? i.setAttribute('aria-invalid', 'true') : i.removeAttribute('aria-invalid'); i.setAttribute('aria-describedby', e.id); return !m; };
    const good = i => { const v = i.name === 'password' ? i.value : i.value.trim(); return err(i.name, !v ? D.req : i.name === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) ? D.email : reg && i.name === 'password' && !(v.length >= 10 && /\p{L}/u.test(v) && /\d/.test(v)) ? D.pass : ''); };
    if (q.get('next')) $$('a[href*="/register/"],a[href*="/login/"]', acc).forEach(x => { const u = new URL(x.href); u.searchParams.set('next', q.get('next')); x.href = u; });  // keep where they were going
    const closed = () => $$('[data-closed]', acc).forEach(p => p.hidden = p.dataset.closed !== course);
    if (course && !reg) { $$(`[data-${course}]`, acc).forEach(x => x.textContent = x.dataset[course]); $$('[data-for]', acc.closest('section')).forEach(x => x.hidden = x.dataset.for !== course); if (q.has('closed')) closed(); }
    all.forEach(i => i.addEventListener(i.tagName === 'SELECT' ? 'change' : 'input', () => { if (!$('#e-' + i.name).hidden) good(i); alertBox.hidden = true; }));
    const eye = $('[data-eye]', acc); eye.onclick = () => { const p = acc.elements.password, on = p.type === 'password'; p.type = on ? 'text' : 'password'; eye.textContent = on ? eye.dataset.on : eye.dataset.off; eye.setAttribute('aria-pressed', on); p.focus(); };
    acc.onsubmit = async e => { e.preventDefault(); if (btn.disabled) return; const bad = all.filter(i => !good(i)); if (bad.length) return bad[0].focus(); btn.disabled = true; alertBox.hidden = true;
      const a = await send(D.acc, { ...Object.fromEntries(all.map(i => [i.name, i.value])), for: course, lang: root.lang }); btn.disabled = false;
      if (a.state === 'ok') { const to = q.get('next') || '', safe = ['academy/', 'developers/'].map(x => D.home + x).some(x => to.startsWith(x)) && /^[\w\/.-]+$/.test(to) || /^\/(preview\/)?assets\/academy\/\w+\.zip$/.test(to); ldShow(safe && to.endsWith(".zip") ? 1200 : 8000); return location.assign(safe ? to : D.home + (D.to || 'academy/' + (course ? course + '/' : ''))); }
      if (a.state === 'closed') return closed(); if (a.state === 'invalid') return a.fields.forEach(n => err(n, n === 'password' ? D.pass : n === 'email' ? D.email : D.req));
      alertBox.textContent = D[a.state] || D.down; alertBox.hidden = false; };
  }
  const cards = $$('[data-card]'), line = $('.me');
  if (cards.length || line) fetch('/api/account/me').then(a => a.ok ? a.json() : {}).then(m => { if (!m.name) return; cards.forEach(x => { if (m[x.dataset.card]) { $('[data-out]', x).hidden = true; $('[data-in]', x).hidden = false; } });
    if (line) { $('b', line).textContent = m.name; line.hidden = false; $('[data-out]', line).onclick = async () => { if ((await send('logout')).state === 'ok') ldShow(8000), location.assign($('.lh a').href); }; } }).catch(() => {});

  // Loader: leaves when the fonts are ready and stays about half a second, so it does not blink
  const wait = ms => new Promise(r => setTimeout(r, ms)); let off;
  const ldHide = () => { root.classList.add('ld-off'); clearTimeout(off); off = setTimeout(() => root.classList.remove('ld-on', 'ld-off', 'ld-go'), 300); };
  const ldShow = ms => { clearTimeout(off); root.classList.remove('ld-off'); root.classList.add('ld-on', 'ld-go'); off = setTimeout(ldHide, ms); };
  if (root.classList.contains('ld-on')) Promise.all([Promise.race([document.fonts.ready, wait(1500)]), wait(Math.max(0, 500 - performance.now()))]).then(ldHide);
  // Following a link: to another page it stays until that page opens, to a section it covers the jump
  document.addEventListener('click', e => {
    const a = e.target.closest?.('a[href]'); if (!a || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || a.target === '_blank' || a.hasAttribute('download') || a.classList.contains('skip')) return;
    const u = new URL(a.href); if (u.origin !== location.origin || /\.\w+$/.test(u.pathname)) return;
    if (u.hash && u.pathname + u.search === location.pathname + location.search) return document.getElementById(u.hash.slice(1)) && ldShow(450);
    ldShow(8000);
  });
  addEventListener('pageshow', e => e.persisted && ldHide());
})();
