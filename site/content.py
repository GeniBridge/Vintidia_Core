"""Everything that repeats across pages: plugins, industries and the pieces built from them. Text is (English, Arabic)."""
T = lambda p: f'[[{p[0]}||{p[1]}]]'
# key: name, what it does, job
PLUGINS = {
 'pos': (('Point of sale', 'نقاط البيع'), ('A fast till for the counter', 'كاشير سريع للكاونتر'), 'sell'),
 'products': (('Products', 'المنتجات'), ('Prices, photos and variants', 'الأسعار والصور والأنواع'), 'sell'),
 'menu': (('Menu', 'قائمة الطعام'), ('Dishes, extras and daily specials', 'الأطباق والإضافات وعروض اليوم'), 'sell'),
 'booking': (('Bookings', 'الحجوزات'), ('Appointments without phone calls', 'مواعيد بدون مكالمات'), 'sell'),
 'crm': (('Customers', 'العملاء'), ('Every call, message and offer', 'كل مكالمة ورسالة وعرض سعر'), 'care'),
 'members': (('Memberships', 'العضويات'), ('Plans, renewals and access', 'الباقات والتجديد والدخول'), 'care'),
 'tickets': (('Tickets', 'تذاكر الدعم'), ('Support requests with an owner', 'طلبات الدعم ولكل طلب مسؤول'), 'care'),
 'ai': (('AI assistant', 'المساعد الذكي'), ('Prepares work for you to approve', 'يجهّز العمل وأنت تعتمده'), 'care'),
 'invoices': (('Invoices', 'الفواتير'), ('Numbered, sent and followed up', 'ترقيم وإرسال ومتابعة'), 'money'),
 'einvoice': (('E-invoicing', 'الفاتورة الإلكترونية'), ('The format your country asks for', 'الصيغة المطلوبة في بلدك'), 'money'),
 'contracts': (('Contracts', 'العقود'), ('Drafted, signed and renewed', 'كتابة وتوقيع وتجديد'), 'money'),
 'stock': (('Stock', 'المخزون'), ('What you have, what to order', 'ما لديك وما يجب طلبه'), 'ops'),
 'projects': (('Projects', 'المشاريع'), ('Every job and where it stands', 'كل مشروع وحالته'), 'ops'),
 'courses': (('Courses', 'الدورات'), ('Lessons, students and progress', 'الدروس والطلاب والتقدم'), 'ops'),
 'estate': (('Properties', 'العقارات'), ('Units, owners and viewings', 'الوحدات والملاك والمعاينات'), 'ops'),
}
READY = {'projects'}
JOBS = {'sell': ('Selling', 'البيع'), 'care': ('Customers', 'العملاء'), 'money': ('Money', 'المال'), 'ops': ('Operations', 'التشغيل')}
INDUSTRIES = {
 'restaurant': (('Restaurants and cafés', 'مطاعم ومقاهي'), ('The bill, the kitchen and the stock room agree with each other, all evening long.', 'الفاتورة والمطبخ والمخزن متفقون معًا طوال المساء.'), 'pos menu stock invoices', ('Cashier, waiter, manager', 'كاشير، ويتر، مدير')),
 'shop': (('Shops', 'محلات'), ('Sell at the counter and know what is left on the shelf without counting it.', 'بِع على الكاونتر واعرف المتبقي على الرف بدون جرد.'), 'pos products stock invoices crm', ('Cashier, stock keeper, owner', 'كاشير، أمين مخزن، صاحب المحل')),
 'clinic': (('Clinics', 'عيادات'), ('Appointments, patients and invoices in one calm screen at the front desk.', 'المواعيد والمرضى والفواتير في شاشة واحدة هادئة عند الاستقبال.'), 'booking crm invoices', ('Doctor, reception, accountant', 'طبيب، استقبال، محاسب')),
 'academy': (('Academies', 'أكاديميات'), ('From the first question to the last lesson, every student has one record.', 'من أول سؤال إلى آخر درس، لكل طالب سجل واحد.'), 'courses members crm invoices', ('Trainer, student office, accountant', 'مدرّب، شؤون الطلاب، محاسب')),
 'agency': (('Agencies', 'وكالات'), ('See which job is late, which client is waiting and what is still unpaid.', 'اعرف أي مشروع متأخر، وأي عميل ينتظر، وما لم يُدفع بعد.'), 'crm projects invoices tickets', ('Account manager, designer, accountant', 'مدير حسابات، مصمم، محاسب')),
 'estate': (('Real estate', 'عقارات'), ('Units, viewings and contracts stay attached to the right person.', 'الوحدات والمعاينات والعقود مرتبطة دائمًا بالشخص الصحيح.'), 'estate crm contracts invoices', ('Agent, owner, accountant', 'وسيط، مالك، محاسب')),
}
img = lambda n, w, h, alt='', more='loading="lazy"': f'<img src="{{{{base}}}}assets/3d/{n}.webp" width="{w}" height="{h}" alt="{alt}" {more}>'
thumb = lambda k, s=44: img(f'p-{k}-s', s, s)
fits = lambda k: ' '.join(i for i, v in INDUSTRIES.items() if k in v[2].split())
chips = lambda i: ''.join(f'<li>{thumb(k, 36)}{T(PLUGINS[k][0])}</li>' for k in INDUSTRIES[i][2].split())
pressed = lambda n: 'true' if n == 0 else 'false'

def mega_market():
    cols = ''.join(f'<div><h2>{T(n)}</h2><ul>' + ''.join(f'<li><a href="{{{{home}}}}marketplace/#p-{k}">{thumb(k)}<span><b>{T(p[0])}</b><small>{T(p[1])}</small></span></a></li>' for k, p in PLUGINS.items() if p[2] == j) + '</ul></div>' for j, n in JOBS.items())
    return f'<div class="sheet-cols">{cols}</div>'
def mega_ind():
    return '<ul class="sheet-ind">' + ''.join(f'<li><a href="{{{{home}}}}industries/#{k}"><span>{img(k, 300, 225)}</span><b>{T(v[0])}</b><small>' + '[[' + ', '.join(PLUGINS[p][0][0] for p in v[2].split()[:3]) + '||' + '، '.join(PLUGINS[p][0][1] for p in v[2].split()[:3]) + ']]</small></a></li>' for k, v in INDUSTRIES.items()) + '</ul>'
def ind_links(): return ''.join(f'<a href="{{{{home}}}}industries/#{k}">{T(v[0])}</a>' for k, v in INDUSTRIES.items())
def job_links(): return ''.join(f'<a href="{{{{home}}}}marketplace/#p-{k}">{T(p[0])}</a>' for k, p in PLUGINS.items())
def card(k):
    p = PLUGINS[k]
    st = '<em class="st ok">[[Available now||متاحة الآن]]</em>' if k in READY else '<em class="st">[[Planned||قادمة]]</em>'
    a = f'id="p-{k}" data-for="{fits(k)}" data-job="{p[2]}" style="view-transition-name:pl-{k}"'
    return f'<li {a}><article><span class="pic">{img("p-" + k, 480, 480)}</span><h3>{T(p[0])}</h3><p>{T(p[1])}</p>{st}</article></li>'
def plugins_home(): return '<ul class="apps">' + ''.join(f'<li><a href="{{{{home}}}}marketplace/#p-{k}">{img("p-" + k, 480, 480)}<b>{T(p[0])}</b><small>{T(p[1])}</small></a></li>' for k, p in PLUGINS.items()) + '</ul>'
def plugins_all(): return '<ul class="pgrid full" id="plugins">' + ''.join(card(k) for k in PLUGINS) + f'<li class="own"><a href="#custom"><span class="pic">{img("dev", 1200, 1200)}</span><h3>[[Your own plugin||إضافتك الخاصة]]</h3><p>[[We build it around your rules||نبنيها حسب قواعد عملك]]</p></a></li></ul>'
def ind_filter(): return ''.join(f'<button type="button" data-i="{k}" aria-pressed="false">{T(v[0])}</button>' for k, v in INDUSTRIES.items())
def ind_home(): return '<ul class="strip">' + ''.join(f'<li><a href="{{{{home}}}}industries/#{k}">{img(k, 1200, 900, more="")}<b>{T(v[0])}</b></a></li>' for k, v in INDUSTRIES.items()) + '</ul>'
def ind_all():
    return ''.join(f'''<section class="ind" id="{k}"><div class="ind-p">{img(k, 1200, 900)}</div><div class="ind-t"><h2>{T(v[0])}</h2><p class="lead">{T(v[1])}</p>
<h3>[[Starts with||يبدأ بـ]]</h3><ul class="chips">{chips(k)}</ul><h3>[[Roles already set up||أدوار جاهزة]]</h3><p>{T(v[3])}</p><a class="btn" href="{{{{home}}}}signup/?for={k}">[[Start with this setup||ابدأ بهذا الإعداد]]</a></div></section>''' for k, v in INDUSTRIES.items())
def plan_pick(): return ''.join(f'<button type="button" data-i="{k}" aria-pressed="{pressed(n)}">{T(v[0])}</button>' for n, (k, v) in enumerate(INDUSTRIES.items()))
def plan_body(): return ''.join(f'<div data-i="{k}"{"" if n == 0 else " hidden"}>{img(k, 1200, 900)}<ul class="chips">{chips(k)}</ul></div>' for n, k in enumerate(INDUSTRIES))
def join_ind(): return ''.join(f'<label><input type="radio" name="industry" value="{k}" data-p="{v[2]}"{" checked" if n == 0 else ""}><span>{T(v[0])}</span></label>' for n, (k, v) in enumerate(INDUSTRIES.items()))
def join_plug(): return ''.join(f'<label><input type="checkbox" name="plugin" value="{k}">{thumb(k)}<span>{T(p[0])}</span></label>' for k, p in PLUGINS.items())
def join_pics(): return ''.join(f'<img data-i="{k}" src="{{{{base}}}}assets/3d/{k}.webp" width="1200" height="900" alt=""{"" if n == 0 else " hidden"}>' for n, k in enumerate(INDUSTRIES))
# New design: line icons and the owner's own photos, no 3D pictures
ICON = dict(pos='cash-register', products='tag', menu='tools-kitchen-2', booking='calendar-event', crm='users', members='id-badge-2', tickets='lifebuoy', ai='sparkles', invoices='file-invoice', einvoice='file-certificate', contracts='signature', stock='packages', projects='briefcase', courses='school', estate='building-estate')
IND_ICON = dict(restaurant='tools-kitchen-2', shop='shopping-bag', clinic='stethoscope', academy='school', agency='briefcase', estate='building-estate')
ic = lambda n: f'{{{{i:{n}}}}}'
def job_cols(cls): return f'<div class="{cls}">' + ''.join(f'<div><h3>{T(n)}</h3><ul>' + ''.join(f'<li><a href="{{{{home}}}}marketplace/#p-{k}">{ic(ICON[k])}<span><b>{T(p[0])}</b><small>{T(p[1])}</small></span></a></li>' for k, p in PLUGINS.items() if p[2] == j) + '</ul></div>' for j, n in JOBS.items()) + '</div>'
def mega_market_n(): return job_cols('pop-c')
def plugins_n(): return job_cols('cat')
def mega_ind_n(): return '<ul class="pop-i">' + ''.join(f'<li><a href="{{{{home}}}}industries/#{k}">{ic(IND_ICON[k])}<span><b>{T(v[0])}</b><small>' + '[[' + ', '.join(PLUGINS[p][0][0] for p in v[2].split()[:3]) + '||' + '، '.join(PLUGINS[p][0][1] for p in v[2].split()[:3]) + ']]</small></span></a></li>' for k, v in INDUSTRIES.items()) + '</ul>'
def ind_row(): return '<ul class="row">' + ''.join(f'<li><a href="{{{{home}}}}industries/#{k}">{ic(IND_ICON[k])}{T(v[0])}</a></li>' for k, v in INDUSTRIES.items()) + '</ul>'
def ind_photos(): return '<ul class="ph6">' + ''.join(f'<li><a href="{{{{home}}}}industries/#{k}">{mini(k)}<h3>{T(v[0])}{ic("arrow-right")}</h3><p>{T(v[1])}</p></a></li>' for k, v in INDUSTRIES.items()) + '</ul>'
def check(kind, name, v, label, n, on=False): return f'<label><input type="{kind}" name="{name}" value="{v}"{" checked" if on else ""}><span>{label}</span><small>{n}</small></label>'
def filter_ind(): return check('radio', 'for', '', '[[All industries||كل المجالات]]', len(PLUGINS), True) + ''.join(check('radio', 'for', k, T(v[0]), len(v[2].split())) for k, v in INDUSTRIES.items())
def filter_job(): return ''.join(check('checkbox', 'job', j, T(n), sum(p[2] == j for p in PLUGINS.values())) for j, n in JOBS.items())
def filter_state(): return check('checkbox', 'state', 'ready', '[[Available now||متاحة الآن]]', len(READY)) + check('checkbox', 'state', 'planned', '[[Planned||قادمة]]', len(PLUGINS) - len(READY))
def plugins_list():
    def one(k, p):
        on = k in READY; f = [i for i in INDUSTRIES if k in INDUSTRIES[i][2].split()]
        use = '[[' + ', '.join(INDUSTRIES[i][0][0] for i in f) + '||' + '، '.join(INDUSTRIES[i][0][1] for i in f) + ']]' if f else '[[Optional add-on||إضافة اختيارية]]'
        st = '<em class="on">[[Available now||متاحة الآن]]</em>' if on else '<em>[[Planned||قادمة]]</em>'
        return f'<li id="p-{k}" data-for="{" ".join(f)}" data-job="{p[2]}" data-state="{"ready" if on else "planned"}"><span class="pi">{ic(ICON[k])}</span>{st}<h3>{T(p[0])}</h3><p>{T(p[1])}</p><small>{use}</small></li>'
    return '<ul class="plist" id="plugins">' + ''.join(one(k, p) for k, p in PLUGINS.items()) + '</ul>'
def su_ind(): return ''.join(f'<label><input type="radio" name="industry" value="{k}" required>{ic(IND_ICON[k])}<span>{T(v[0])}</span></label>' for k, v in INDUSTRIES.items()) + '<label><input type="radio" name="industry" value="other" required>{{i:apps}}<span>[[Something else||نشاط آخر]]</span></label>'
def su_plug(): return ''.join(f'<label data-for="{fits(k)}"><input type="checkbox" name="plugin" value="{k}">{ic(ICON[k])}<span>{T(p[0])}</span><i>{{{{i:check}}}}</i></label>' for k, p in PLUGINS.items())
def ind_nav(): return '<nav class="inav" aria-label="[[Industries||المجالات]]"><div class="wrap">' + ''.join(f'<a href="#{k}">{ic(IND_ICON[k])}{T(v[0])}</a>' for k, v in INDUSTRIES.items()) + '</div></nav>'
def plug_links(k): return '<ul class="ipl">' + ''.join(f'<li><a href="{{{{home}}}}marketplace/#p-{p}">{ic(ICON[p])}<span><b>{T(PLUGINS[p][0])}</b><small>{T(PLUGINS[p][1])}</small></span></a></li>' for p in INDUSTRIES[k][2].split()) + '</ul>'
def role_list(k): return '<ul class="irl">' + '[[' + ''.join(f'<li>{x.strip()}</li>' for x in INDUSTRIES[k][3][0].split(',')) + '||' + ''.join(f'<li>{x.strip()}</li>' for x in INDUSTRIES[k][3][1].split('،')) + ']]</ul>'
def ind_rows(): return ''.join(f'<section class="irow" id="{k}"><div class="wrap"><figure>{{{{photo:{k}}}}}</figure><div><h2>{T(v[0])}</h2><p>{T(v[1])}</p><h3>[[Plugins included||الإضافات المشمولة]]</h3>{plug_links(k)}<h3>[[Staff roles ready to use||أدوار موظفين جاهزة]]</h3>{role_list(k)}<a class="btn" href="{{{{home}}}}signup/?for={k}">[[Start with this setup||ابدأ بهذا الإعداد]]</a></div></div></section>' for k, v in INDUSTRIES.items())
def plan_pick_n(): return ''.join(f'<button type="button" data-i="{k}" aria-pressed="{pressed(n)}">{ic(IND_ICON[k])}{T(v[0])}</button>' for n, (k, v) in enumerate(INDUSTRIES.items()))
def plan_body_n(): return ''.join(f'<div data-i="{k}"{"" if n == 0 else " hidden"}><figure>{{{{photo:{k}}}}}</figure><div><h3>[[Plugins included||الإضافات المشمولة]]</h3>{plug_links(k)}<h3>[[Staff roles ready to use||أدوار موظفين جاهزة]]</h3>{role_list(k)}<a class="btn" href="{{{{home}}}}signup/?for={k}">[[Start with this setup||ابدأ بهذا الإعداد]]</a></div></div>' for n, k in enumerate(INDUSTRIES))
def country_options():
    import json, pathlib
    d = json.loads((pathlib.Path(__file__).parent / 'countries.json').read_text())  # from Vintidia Core (libphonenumber + ICU)
    o = lambda l: ''.join(f'<option value="{c}" data-dial="{dial}">{n}</option>' for c, dial, n in d[l])
    return '[[' + o('en') + '||' + o('ar') + ']]'
GEN = {f.__name__.replace('_', '-'): f for f in (mega_market, mega_ind, ind_links, job_links, plugins_home, plugins_all, ind_filter, ind_home, ind_all, plan_pick, plan_body, join_ind, join_plug, join_pics, mega_market_n, mega_ind_n, plugins_n, ind_row, ind_photos, filter_ind, filter_job, filter_state, plugins_list, su_ind, su_plug, ind_nav, ind_rows, plan_pick_n, plan_body_n, country_options)}
from systems import systems, systems_nav, mini, pay_demo; GEN['pay-demo'] = pay_demo; GEN['systems'] = systems; GEN['systems-nav'] = systems_nav
def plugin_icons(): return '<ul class="x-ic">' + ''.join(f'<li{" class=now" if k in READY else ""}><span class="sr">{T(p[0])}</span>{ic(ICON[k])}</li>' for k, p in PLUGINS.items()) + '</ul>'
def ind_cards(): return '<ul class="x-row">' + ''.join(f'<li><a href="{{{{home}}}}industries/#{k}"><h3>{T(v[0])}</h3><p>{T(v[1])}</p>{mini(k)}</a></li>' for k, v in INDUSTRIES.items()) + '</ul>'
GEN |= {'plugin-icons': plugin_icons, 'ind-cards': ind_cards}
