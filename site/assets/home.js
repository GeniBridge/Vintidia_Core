// Home page only: the window in the hero, the tiles and the row of industries
(() => {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)], root = document.documentElement;
  const still = matchMedia('(prefers-reduced-motion: reduce)').matches, rtl = root.dir === 'rtl', fmt = n => Math.round(n).toLocaleString('en-US');
  const press = (list, b) => list.forEach(x => x.setAttribute('aria-pressed', x === b)), rest = ms => new Promise(r => setTimeout(r, still ? 0 : ms));
  const seen = (list, at, f) => { const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { io.unobserve(e.target); f(e.target); } }), { threshold: at }); list.forEach(x => io.observe(x)); };
  const climb = (el, from, to, go = () => true) => { if (still) return el.textContent = fmt(to); const t0 = performance.now(); (function f(t) { if (!go()) return; const q = Math.min(1, Math.max(0, (t - t0) / 700)); el.textContent = fmt(from + (to - from) * (1 - (1 - q) ** 3)); if (q < 1) requestAnimationFrame(f); })(t0); };
  root.classList.add('js');

  // Header line once the page moves
  const top = $('.top'), moved = () => top.classList.toggle('moved', scrollY > 8); addEventListener('scroll', moved, { passive: true }); moved();

  // Things settle as they come into view
  $$('.x-h,.x-tile,.x-end,.x-row li').forEach(x => x.classList.add('x-r'));
  const all = $$('.x-r,.mi'), io = new IntersectionObserver(es => es.forEach(e => { if (!e.isIntersecting) return; all.slice(0, all.indexOf(e.target) + 1).forEach(x => { x.classList.add('in'); io.unobserve(x); }); }), { rootMargin: '0px 0px -5% 0px' });
  all.forEach(x => io.observe(x));  // what a fast scroll jumped over is shown too

  // Hero: the window changes by itself until the visitor chooses a business or pauses it
  const sys = $('#systems'), tabs = $$('.x-pills button', sys), pills = $('.x-pills', sys), play = $('.x-pause', sys), wins = $$('.x-win', sys), box = $('.x-wins', sys);
  let at = 0, on = !still, over = false, vis = true, age = 0, x0 = 0;
  const money = w => $('[data-from]', w);
  const go = n => {
    at = (n + wins.length) % wins.length; const w = wins[at], t = tabs[at]; age = 0; w.classList.remove('ok'); money(w).textContent = fmt(+money(w).dataset.from);
    press(tabs, t); wins.forEach((x, i) => x.classList.toggle('at', i === at));
    pills.scrollTo({ left: t.offsetLeft - (pills.clientWidth - t.offsetWidth) / 2, behavior: still ? 'auto' : 'smooth' });
  };
  const paid = w => { const m = money(w), a = +m.dataset.from; w.classList.add('ok'); climb(m, a, a + +m.dataset.add, () => w.classList.contains('ok')); };
  const set = v => { on = v; sys.classList.toggle('off', !on); play.setAttribute('aria-label', on ? play.dataset.pause : play.dataset.play); };
  tabs.forEach((t, i) => t.onclick = () => { set(false); go(i); }); play.onclick = () => { set(!on); if (on) go(at + 1); };
  box.addEventListener('pointerenter', e => over = e.pointerType === 'mouse'); box.addEventListener('pointerleave', () => over = false);
  box.addEventListener('touchstart', e => x0 = e.touches[0].clientX, { passive: true });
  box.addEventListener('touchend', e => { const d = e.changedTouches[0].clientX - x0; if (Math.abs(d) > 45) { set(false); go(at + ((d < 0) === !rtl ? 1 : -1)); } });
  new IntersectionObserver(([e]) => vis = e.isIntersecting, { threshold: .2 }).observe(box);
  set(on); setInterval(() => { if (!vis || document.hidden || root.classList.contains('ld-on')) return; age += 100; if (age === 1600 && !still) paid(wins[at]); if (age >= 4600 && on && !over) go(at + 1); }, 100);

  // The sentence lights up word by word with the page
  const say = $('.x-say p');
  if (!still) {
    say.innerHTML = say.textContent.trim().split(/\s+/).map(w => `<i>${w}</i>`).join(' '); const words = $$('i', say);
    const light = () => { const r = say.getBoundingClientRect(), q = (innerHeight * .86 - r.top) / (innerHeight * .5 + r.height * .4); words.forEach((w, i) => w.classList.toggle('on', i / words.length < q)); };
    addEventListener('scroll', light, { passive: true }); addEventListener('resize', light); light();
  }

  // Take a payment: plays once on its own, then the button does it with the next bill
  const py = $('#pay'), btn = $('.x-pay', py), bills = $$('[data-total]', py), tiles = $$('.x-res>div', py), ol = $('ol', py), told = $('[role=status]', py), V = { sales: 12385, milk: 6.4, bread: 14 }; let b = 0, no = 1041, busy = false;
  const lit = i => tiles.forEach((x, n) => x.classList.toggle('on', n === i));
  const stock = (k, v, dec, w) => { V[k] = v; const e = $(`[data-k=${k}]`, py); e.textContent = v.toFixed(dec); $('i', e.closest('li')).style.setProperty('--w', w + '%'); };
  const take = async () => {
    if (busy) return; busy = true; const bill = bills[b], d = bill.dataset; btn.classList.add('ok'); await rest(400);
    $('.x-now em bdi', py).textContent = d.total; lit(0); climb($('[data-k=sales]', py), V.sales, V.sales += +d.total); await rest(1300);
    lit(1); if (V.milk - d.milk < 1) { V.milk = 10; V.bread = 20; }  // a new delivery
    stock('milk', V.milk - d.milk, 1, (V.milk - d.milk) * 10); stock('bread', V.bread - d.bread, 0, (V.bread - d.bread) * 5); await rest(1300);
    lit(2); const li = ol.firstElementChild.cloneNode(true); li.children[0].textContent = 'INV-' + ++no; li.children[1].textContent = $('h3', bill).textContent; li.children[2].textContent = d.total; li.className = 'new'; ol.prepend(li); ol.lastElementChild.remove(); await rest(1500);
    told.textContent = told.dataset.said; lit(-1); bill.hidden = true; b = (b + 1) % bills.length; bills[b].hidden = false; btn.classList.remove('ok'); busy = false;
  };
  btn.onclick = () => { told.textContent = ''; take(); }; if (!still) seen([py], .6, () => setTimeout(take, 700));

  // Languages and roles
  const lang = $('[data-pick]'), lb = $$('.x-seg button', lang), lc = $$('.x-card', lang); lb.forEach((x, i) => x.onclick = () => { press(lb, x); lc.forEach((c, n) => c.hidden = n !== i); });
  const role = $('[data-roles]'), rb = $$('.x-seg button', role), rows = $$('.x-sw p', role); rb.forEach(x => x.onclick = () => { press(rb, x); rows.forEach((r, n) => r.classList.toggle('on', x.dataset.can[n] === '1')); });

  // Industries: the arrows move one card
  const row = $('.x-row'), arrows = $$('.x-ar button'); const ends = () => { const p = Math.abs(row.scrollLeft); arrows[0].disabled = p < 8; arrows[1].disabled = p > row.scrollWidth - row.clientWidth - 8; };
  arrows.forEach(a => a.onclick = () => row.scrollBy({ left: a.dataset.by * (rtl ? -1 : 1) * (row.firstElementChild.offsetWidth + 20), behavior: still ? 'auto' : 'smooth' })); row.addEventListener('scroll', ends, { passive: true }); addEventListener('resize', ends); ends();
})();
