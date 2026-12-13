"""Home hero: the product window, changing between kinds of business. Example screens with example data (the page says so)."""
T = lambda p: f'[[{p[0]}||{p[1]}]]'
I = lambda n: f'{{{{i:{n}}}}}'
EGP = ('EGP', 'ج.م')
HOURS = ['8:00', '10:00', '12:00', '14:00', '16:00', '18:00']
DAYS = [('Sat', 'السبت'), ('Sun', 'الأحد'), ('Mon', 'الاثنين'), ('Tue', 'الثلاثاء'), ('Wed', 'الأربعاء'), ('Thu', 'الخميس')]
MONTHS = [('Jul', 'يوليو'), ('Aug', 'أغسطس'), ('Sep', 'سبتمبر'), ('Oct', 'أكتوبر'), ('Nov', 'نوفمبر'), ('Dec', 'ديسمبر')]
INV = ('file-invoice', ('Invoices', 'الفواتير')); CRM = ('users', ('Customers', 'العملاء')); STOCK = ('packages', ('Stock', 'المخزون')); POS = ('cash-register', ('Point of sale', 'نقاط البيع')); CON = ('signature', ('Contracts', 'العقود')); BOOK = ('calendar-event', ('Bookings', 'الحجوزات'))
PAY = (('Take payment', 'استلم الدفع'), ('Paid', 'تم الدفع'))

# icon and name; menu; who is looking; money so far and its label; three more numbers; chart (title, heights, labels, line or columns); list (title, rows: name, value, percent); card (title, lines, button before and after)
SYSTEMS = [
 dict(icon='device-mobile', name=('Phone and PC repair', 'صيانة موبايل وكمبيوتر'), menu=[('tool', ('Repairs', 'الصيانة')), ('packages', ('Spare parts', 'قطع الغيار')), POS, INV, CRM, ('bell', ('Reminders', 'التنبيهات'))],
  who=(('Karim S.', 'كريم س.'), ('Workshop manager', 'مدير الورشة')), money=(('Income today', 'دخل اليوم'), 7250), nums=[(('Repairs open', 'أجهزة قيد الإصلاح'), 18), (('Ready', 'جاهزة'), 5), (('Parts to order', 'قطع مطلوبة'), 3)],
  chart=(('Repairs finished this week', 'أجهزة تم إصلاحها هذا الأسبوع'), [62, 88, 70, 112, 96, 134], DAYS, 'cols'), list=(('On the bench', 'على طاولة العمل'), [(('iPhone, new screen', 'آيفون، شاشة جديدة'), '80%', 80), (('HP laptop, battery', 'لابتوب HP، بطارية'), '45%', 45), (('Gaming PC, power', 'كمبيوتر ألعاب، طاقة'), '20%', 20)]),
  card=(('Repair 214', 'صيانة 214'), [(('New screen', 'شاشة جديدة'), 1200), (('Labour', 'أجرة العمل'), 250)], PAY)),
 dict(icon='building', name=('Property and rentals', 'العقارات والإيجارات'), menu=[('building', ('Units', 'الوحدات')), ('users', ('Tenants', 'المستأجرون')), CON, ('cash', ('Rent', 'الإيجارات')), ('tool', ('Maintenance', 'الصيانة')), INV],
  who=(('Salma H.', 'سلمى هـ.'), ('Property manager', 'مديرة العقارات')), money=(('Rent this month', 'إيجارات الشهر'), 172000), nums=[(('Units rented', 'وحدات مؤجّرة'), 22), (('Free', 'شاغرة'), 2), (('Rent due', 'إيجار مستحق'), 3)],
  chart=(('Rent by month', 'الإيجارات بالشهر'), [58, 66, 64, 82, 98, 112], MONTHS, 'line'), list=(('Buildings', 'العمارات'), [(('Garden Building', 'عمارة الحديقة'), '9/10', 90), (('Sea View', 'عمارة البحر'), '7/8', 88), (('Palm Court', 'عمارة النخيل'), '6/6', 100)]),
  card=(('Flat 204', 'شقة 204'), [(('December rent', 'إيجار ديسمبر'), 8500), (('Service charge', 'رسوم الخدمات'), 500)], (('Record the rent', 'سجّل الإيجار'), ('Rent received', 'تم استلام الإيجار')))),
 dict(icon='ball-football', name=('Sports academy', 'أكاديمية رياضية'), menu=[('calendar-week', ('Training', 'التدريبات')), ('users', ('Players', 'اللاعبون')), ('id-badge-2', ('Memberships', 'الاشتراكات')), ('user-check', ('Attendance', 'الحضور')), ('trophy', ('Matches', 'المباريات')), INV],
  who=(('Omar F.', 'عمر ف.'), ('Academy manager', 'مدير الأكاديمية')), money=(('Fees this month', 'اشتراكات الشهر'), 48300), nums=[(('Players', 'لاعبون'), 126), (('Trainings today', 'تدريبات اليوم'), 8), (('To renew', 'للتجديد'), 5)],
  chart=(('Attendance this week', 'الحضور هذا الأسبوع'), [98, 74, 116, 86, 124, 138], DAYS, 'cols'), list=(('Groups', 'المجموعات'), [(('Football, under 10', 'كرة قدم، تحت 10'), '18/20', 90), (('Swimming, level 1', 'سباحة، مستوى 1'), '12/15', 80), (('Karate, beginners', 'كاراتيه، مبتدئون'), '6/12', 50)]),
  card=(('New player', 'لاعب جديد'), [(('Monthly plan', 'اشتراك شهري'), 600), (('Team kit', 'طقم الفريق'), 350)], (('Start membership', 'ابدأ الاشتراك'), ('Membership active', 'تم تفعيل الاشتراك')))),
 dict(icon='tools-kitchen-2', name=('Restaurant and café', 'مطعم وكافيه'), menu=[POS, ('tools-kitchen-2', ('Menu', 'قائمة الطعام')), STOCK, INV, CRM, BOOK],
  who=(('Mona A.', 'منى أ.'), ('Manager', 'مديرة')), money=(('Sales today', 'مبيعات اليوم'), 12385), nums=[(('Bills paid', 'فواتير مدفوعة'), 47), (('Tables open', 'طاولات مفتوحة'), 6), (('Bookings tonight', 'حجوزات الليلة'), 5)],
  chart=(('Sales by hour', 'المبيعات بالساعة'), [22, 40, 34, 58, 72, 64, 49, 68, 90, 104, 118], HOURS, 'line'), list=(('Stock', 'المخزون'), [(('Milk', 'حليب'), ('6.4 L', '6.4 لتر'), 32), (('Coffee beans', 'حبوب القهوة'), ('8.2 kg', '8.2 كجم'), 68), (('Croissants', 'كرواسون'), '14', 35)]),
  card=(('Table 5', 'طاولة 5'), [(('2 × Flat white', '2 × فلات وايت'), 180), (('1 × Cheese croissant', '1 × كرواسون بالجبن'), 95)], PAY)),
 dict(icon='stethoscope', name=('Clinic', 'عيادة'), menu=[('calendar-event', ('Appointments', 'المواعيد')), ('users', ('Patients', 'المرضى')), ('clipboard-list', ('Records', 'السجلات')), ('stethoscope', ('Doctors', 'الأطباء')), INV, ('bell', ('Reminders', 'التنبيهات'))],
  who=(('Laila M.', 'ليلى م.'), ('Front desk', 'الاستقبال')), money=(('Income today', 'دخل اليوم'), 6300), nums=[(('Patients seen', 'تم الكشف'), 14), (('Waiting', 'في الانتظار'), 3), (('Booked today', 'حجوزات اليوم'), 26)],
  chart=(('Visits by hour', 'الزيارات بالساعة'), [30, 64, 92, 78, 54, 70, 104, 96], HOURS, 'line'), list=(('Clinics today', 'العيادات اليوم'), [(('Children', 'الأطفال'), '6/10', 60), (('Dental', 'الأسنان'), '5/8', 63), (('Skin', 'الجلدية'), '3/8', 38)]),
  card=(('Mona A.', 'منى أ.'), [(('Visit', 'كشف'), 400), (('Blood test', 'تحليل دم'), 250)], PAY)),
 dict(icon='shopping-bag', name=('Shop', 'محل تجاري'), menu=[POS, ('tag', ('Products', 'المنتجات')), STOCK, INV, CRM, ('bell', ('Reminders', 'التنبيهات'))],
  who=(('Youssef R.', 'يوسف ر.'), ('Owner', 'صاحب المحل')), money=(('Sales today', 'مبيعات اليوم'), 9640), nums=[(('Bills paid', 'فواتير مدفوعة'), 38), (('Products', 'المنتجات'), 412), (('Running low', 'قارب النفاد'), 4)],
  chart=(('Sales this week', 'مبيعات الأسبوع'), [74, 92, 66, 108, 100, 140], DAYS, 'cols'), list=(('Stock', 'المخزون'), [(('White T-shirt', 'تيشيرت أبيض'), '42', 84), (('Blue jeans', 'جينز أزرق'), '18', 52), (('Sneakers', 'حذاء رياضي'), '3', 12)]),
  card=(('New sale', 'عملية بيع'), [(('1 × White T-shirt', '1 × تيشيرت أبيض'), 250), (('1 × Leather belt', '1 × حزام جلد'), 180)], PAY)),
 dict(icon='car', name=('Car rental', 'تأجير سيارات'), menu=[BOOK, ('car', ('Cars', 'السيارات')), CON, CRM, ('tool', ('Service', 'الصيانة')), INV],
  who=(('Karim S.', 'كريم س.'), ('Branch manager', 'مدير الفرع')), money=(('Income today', 'دخل اليوم'), 15200), nums=[(('Cars out', 'سيارات مؤجّرة'), 11), (('Free', 'متاحة'), 4), (('Back today', 'تعود اليوم'), 3)],
  chart=(('Income by month', 'الدخل بالشهر'), [84, 110, 78, 66, 88, 124], MONTHS, 'line'), list=(('Cars out', 'سيارات مؤجّرة'), [(('Small', 'صغيرة'), '4/5', 80), (('Family', 'عائلية'), '4/6', 67), (('Large', 'كبيرة'), '3/4', 75)]),
  card=(('New booking', 'حجز جديد'), [(('3 days, family car', '3 أيام، سيارة عائلية'), 4500), (('Insurance', 'تأمين'), 300)], (('Confirm booking', 'أكّد الحجز'), ('Booked', 'تم الحجز')))),
]

def chart(title, v, labels, kind):
    if kind == 'cols':
        pic = '<div class="cl">' + ''.join(f'<i style="--h:{x / 1.5:.0f}%"></i>' for x in v) + '</div>'
    else:
        p = [(i * 560 / (len(v) - 1), 168 - x) for i, x in enumerate(v)]
        d = f'M{p[0][0]:g} {p[0][1]}' + ''.join(f'C{(a[0] + b[0]) / 2:g} {a[1]} {(a[0] + b[0]) / 2:g} {b[1]} {b[0]:g} {b[1]}' for a, b in zip(p, p[1:]))
        pic = f'<svg viewBox="0 0 560 170" preserveAspectRatio="none"><g class="gl"><path d="M0 34.5H560M0 79.5H560M0 124.5H560M0 169.5H560"/></g><path class="ar" d="{d}V170H0Z"/><path class="ln" d="{d}"/></svg><i class="pt" style="left:100%;top:{p[-1][1] / 1.7:.1f}%"></i>'
    return f'<div class="d-c chart"><h4>{T(title)}</h4><div class="cv">{pic}</div><div class="d-x {kind}">' + ''.join(f'<bdi>{l if isinstance(l, str) else T(l)}</bdi>' for l in labels) + '</div></div>'

def one(n, s):
    val = lambda v: v if isinstance(v, str) else T(v)
    total = sum(x[1] for x in s['card'][1]); before, after = s['card'][2]
    menu = ''.join(f'<span>{I(i)}{T(t)}</span>' for i, t in s['menu'])
    nums = f'<div><dt>{T(s["money"][0])}</dt><dd><bdi data-from="{s["money"][1]}" data-add="{total}">{s["money"][1]:,}</bdi> <small>{T(EGP)}</small></dd></div>' + ''.join(f'<div><dt>{T(a)}</dt><dd><bdi>{v}</bdi></dd></div>' for a, v in s['nums'])
    rows = ''.join(f'<li><span>{T(a)}</span><bdi>{val(v)}</bdi><i style="--w:{w}%"></i></li>' for a, v, w in s['list'][1])
    lines = ''.join(f'<li><span>{T(a)}</span><bdi>{v:,}</bdi></li>' for a, v in s['card'][1])
    return (f'<div class="hsl{" at" if n == 0 else ""}" data-name="{T(s["name"])}"><div class="dash"><div class="d-s"><div class="d-b"><i>{I(s["icon"])}</i><b>{T(s["name"])}</b></div><span class="on">{I("layout-dashboard")}[[Dashboard||لوحة التحكم]]</span>{menu}<hr><span>{I("apps")}[[Plugins||الإضافات]]</span><span>{I("settings")}[[Settings||الإعدادات]]</span></div>'
            f'<div class="d-m"><div class="d-t"><span class="d-q">{I("search")}[[Search anything||ابحث عن أي شيء]]</span><span class="d-u"><b>{T(s["who"][0])}</b><small>{T(s["who"][1])}</small></span></div><dl class="d-k">{nums}</dl><div class="d-g">{chart(*s["chart"])}<div class="d-c"><h4>{T(s["list"][0])}</h4><ul class="d-l">{rows}</ul></div></div></div></div>'
            f'<div class="till"><h3>{T(s["card"][0])}</h3><ul>{lines}</ul><p class="tot"><span>[[Total||الإجمالي]]</span><b><bdi>{total:,}</bdi> <small>{T(EGP)}</small></b></p><div class="pay"><span>{T(before)}</span><span>{I("check")}{T(after)}</span></div></div></div>')
def systems(): return '<div class="stage" id="systems" aria-hidden="true">' + ''.join(one(n, s) for n, s in enumerate(SYSTEMS)) + '</div>'
def systems_nav():  # the name of the business on show, a dot for each one, and pause
    dots = ''.join(f'<button type="button" aria-pressed="{"true" if n == 0 else "false"}" aria-label="{T(s["name"])}"></button>' for n, s in enumerate(SYSTEMS))
    return f'<div class="hs" role="group" aria-label="[[Example systems||أمثلة للأنظمة]]"><b>{T(SYSTEMS[0]["name"])}</b><div>{dots}<button type="button" class="hs-p" aria-label="[[Pause||إيقاف مؤقت]]" data-play="[[Play||تشغيل]]" data-pause="[[Pause||إيقاف مؤقت]]">{I("player-pause")}{I("player-play")}</button></div></div>'

# Home, "Set up for the work you do": one small screen for each industry, with the thing that just happened on a card in front
def m_tiles(rows): return '<div class="mi-t">' + ''.join(f'<div class="{c}"><b><bdi>{n}</bdi></b><span>{T(t)}</span></div>' for n, t, c in rows) + '</div>'
def m_bars(rows): return '<ul class="mi-b">' + ''.join(f'<li><span>{T(a)}</span><small>{T(b)}</small><i style="--w:{w}%"></i></li>' for a, b, w in rows) + '</ul>'
def m_list(rows): return '<ul class="mi-l">' + ''.join(f'<li><bdi>{t}</bdi><p><b>{T(a)}</b><small>{T(b)}</small></p><em class="{c}">{T(s)}</em></li>' for t, a, b, s, c in rows) + '</ul>'
def m_week(days, rows): return '<div class="mi-k"><i></i>' + ''.join(f'<small>{T(d)}</small>' for d in days) + ''.join(f'<bdi>{t}</bdi>' + ''.join(f'<div class="{c[1]}">{T(c[0])}</div>' if c else '<div></div>' for c in cs) for t, cs in rows) + '</div>'
def m_board(cols): return '<div class="mi-d">' + ''.join(f'<div><small>{T(h)}</small>' + ''.join(f'<p><b>{T(a)}</b><span>{T(b)}</span></p>' for a, b in c) + '</div>' for h, c in cols) + '</div>'
O, F, BK = ('Open', 'مفتوحة'), ('Free', 'متاحة'), ('Booked', 'محجوزة')
MINI = {
 'restaurant': ('armchair', ('Tables', 'الطاولات'), m_tiles([(1, O, 'mo'), (2, F, ''), (3, O, 'mo'), (4, F, ''), (5, ('Paid', 'مدفوعة'), 'mg mx'), (6, BK, 'mb'), (7, F, ''), (8, O, 'mo')]), 'cash-register', ('Table 5 paid', 'تم دفع طاولة 5'), ('275 EGP, by card', '275 ج.م، بالبطاقة')),
 'shop': ('packages', ('Stock', 'المخزون'), m_bars([(('White T-shirt', 'تيشيرت أبيض'), ('42 left', 'متبقي 42'), 84), (('Blue jeans', 'جينز أزرق'), ('18 left', 'متبقي 18'), 52), (('Sneakers', 'حذاء رياضي'), ('3 left', 'متبقي 3'), 12)]), 'bell', ('Sneakers are running low', 'الأحذية قاربت على النفاد'), ('Time to order more', 'حان وقت الطلب')),
 'clinic': ('calendar-event', ('Appointments', 'المواعيد'), m_list([('10:00', ('Mona A.', 'منى أ.'), ('First visit', 'زيارة أولى'), ('Done', 'تمت'), 'mg'), ('10:30', ('Omar F.', 'عمر ف.'), ('Follow-up', 'متابعة'), ('With the doctor', 'عند الطبيب'), 'mb'), ('11:00', ('Salma H.', 'سلمى هـ.'), ('Test results', 'نتائج التحاليل'), ('Waiting', 'في الانتظار'), '')]), 'calendar-event', ('New booking', 'حجز جديد'), ('Karim S., 11:30', 'كريم س.، 11:30')),
 'academy': ('calendar-week', ('This week', 'هذا الأسبوع'), m_week(DAYS[:4], [('16:00', [(('English', 'إنجليزي'), 'mo'), None, (('English', 'إنجليزي'), 'mo'), (('Design', 'تصميم'), 'mb')]), ('17:30', [(('Maths', 'رياضيات'), 'mg'), (('Design', 'تصميم'), 'mb'), None, (('Maths', 'رياضيات'), 'mg')]), ('19:00', [None, (('English', 'إنجليزي'), 'mo'), (('Maths', 'رياضيات'), 'mg'), None])]), 'school', ('New student', 'طالب جديد'), ('Laila M., English', 'ليلى م.، إنجليزي')),
 'agency': ('briefcase', ('Projects', 'المشاريع'), m_bars([(('Shop website', 'موقع متجر'), ('Thursday', 'الخميس'), 70), (('New logo', 'شعار جديد'), ('Client review', 'مراجعة العميل'), 90), (('Summer campaign', 'حملة الصيف'), ('Next week', 'الأسبوع القادم'), 35)]), 'check', ('New logo approved', 'تم اعتماد الشعار الجديد'), ('Ready to invoice', 'جاهز للفوترة')),
 'estate': ('building-estate', ('Viewings', 'المعاينات'), m_board([(('To view', 'للمعاينة'), [(('Flat 12', 'شقة 12'), ('Mona A.', 'منى أ.')), (('Villa 3', 'فيلا 3'), ('Omar F.', 'عمر ف.'))]), (('Offer', 'عرض'), [(('Flat 204', 'شقة 204'), ('Karim S.', 'كريم س.'))]), (('Signed', 'تم التوقيع'), [(('Office 7', 'مكتب 7'), ('Laila M.', 'ليلى م.')), (('Shop 2', 'محل 2'), ('Salma H.', 'سلمى هـ.'))])]), 'signature', ('Contract signed', 'تم توقيع العقد'), ('Office 7, Laila M.', 'مكتب 7، ليلى م.')),
}
def mini(k):
    icon, title, view, i2, a, b = MINI[k]
    return f'<figure class="mi" aria-hidden="true"><div class="mi-w"><h4>{I(icon)}{T(title)}</h4>{view}</div><div class="mi-c"><i>{I(i2)}</i><p><b>{T(a)}</b><span>{T(b)}</span></p></div></figure>'

# Home, "Take a payment": the bill on one side, what it changes on the other. The button really does it
BILLS = [(('Table 5', 'طاولة 5'), [(('2 × Flat white', '2 × فلات وايت'), 180), (('1 × Cheese croissant', '1 × كرواسون بالجبن'), 95)], .4, 2, 1), (('Table 8', 'طاولة 8'), [(('3 × Cappuccino', '3 × كابتشينو'), 240), (('2 × Almond croissant', '2 × كرواسون باللوز'), 170)], .6, 3, 2), (('Table 2', 'طاولة 2'), [(('1 × Iced latte', '1 × لاتيه مثلج'), 95), (('1 × Cheese croissant', '1 × كرواسون بالجبن'), 95)], .2, 1, 1)]
def pay_demo():
    tot = lambda b: sum(x[1] for x in b[1])
    bills = ''.join(f'<div class="py-o" data-total="{tot(b)}" data-milk="{b[2]}" data-bread="{b[4]}"{"" if n == 0 else " hidden"}><h3>{T(b[0])}</h3><ul>' + ''.join(f'<li><span>{T(a)}</span><bdi>{v}</bdi></li>' for a, v in b[1]) + f'</ul><p class="tot"><span>[[Total||الإجمالي]]</span><b><bdi>{tot(b)}</bdi> <small>{T(EGP)}</small></b></p></div>' for n, b in enumerate(BILLS))
    return (f'<figure class="py" id="pay"><div class="py-b">{bills}<button type="button" class="pay"><span>[[Take payment||استلم الدفع]]</span><span aria-hidden="true">{I("check")}[[Paid||تم الدفع]]</span></button></div><div class="py-r" aria-hidden="true">'
            f'<div><h4>[[Sales today||مبيعات اليوم]]</h4><p class="py-n"><bdi data-k="sales">12,385</bdi> <small>{T(EGP)}</small><em>+<bdi>275</bdi></em></p></div>'
            f'<div><h4>[[Stock||المخزون]]</h4><ul><li><span>[[Milk||حليب]]</span><span><bdi data-k="milk">6.4</bdi> [[L||لتر]]</span><i style="--w:64%"></i></li><li><span>[[Croissants||كرواسون]]</span><bdi data-k="bread">14</bdi><i style="--w:70%"></i></li></ul></div>'
            f'<div><h4>[[Invoices||الفواتير]]</h4><ol><li><bdi>INV-1041</bdi><span>[[Table 3||طاولة 3]]</span><bdi>320</bdi></li><li><bdi>INV-1040</bdi><span>[[Counter||الكاونتر]]</span><bdi>85</bdi></li></ol></div></div>'
            f'<p class="sr" role="status" data-said="[[Payment taken. Sales, stock and invoices are updated.||تم الدفع. وتم تحديث المبيعات والمخزون والفواتير.]]"></p></figure>')
