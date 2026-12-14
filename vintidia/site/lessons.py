"""Academy courses and lessons, English and Arabic: "use" (customers, here) and "build" (developers, plugindocs.py).

Screens: assets/academy/NAME-en.webp and NAME-ar.webp, taken from a real Vintidia Core with example names.
"""
import html, pathlib, re

HERE = None  # code is read by plugindocs.py
T = lambda en, ar: f'[[{en}||{ar}]]'
P = lambda en, ar: f'<p>{T(en, ar)}</p>'
H = lambda en, ar: f'<h2>{T(en, ar)}</h2>'
NOTE = lambda en, ar: f'<p class="nt">{{{{i:bulb}}}}<span>{T(en, ar)}</span></p>'
def DO(*steps): return '<ol class="do">' + ''.join(f'<li>{T(*s)}</li>' for s in steps) + '</ol>'
def IS(*rows): return '<dl class="is">' + ''.join(f'<div><dt>{T(*a)}</dt><dd>{T(*b)}</dd></div>' for a, b in rows) + '</dl>'
def SHOT(n, en, ar): return f'<figure class="sc"><a href="{{{{base}}}}assets/academy/{n}-{{{{lang}}}}.webp" target="_blank" rel="noopener"><img src="{{{{base}}}}assets/academy/{n}-{{{{lang}}}}.webp" width="1400" height="800" loading="lazy" alt="{T(en, ar)}"></a></figure>'
safe = lambda s: re.sub(r'[\[\]{}|]', lambda m: f'&#{ord(m.group())};', html.escape(s, quote=False))  # page code never meets the site's own [[ ]] and {{ }}
def CODE(title, text): return f'<figure class="file" dir="ltr"><figcaption><span>{title}</span><button type="button" class="cp" data-ok="{T("Copied", "تم النسخ")}">{T("Copy", "نسخ")}</button></figcaption><pre tabindex="0"><code>{safe(text.strip(chr(10)))}</code></pre></figure>'
def FILE(path, start=None, end=None, at=None):
    at = at or HERE; f = next(at.glob(path)); s = f.read_text()
    if start: a = s.index(start); b = s.index(end, a) if end else len(s); s = s[a:b].rstrip()
    ls = s.split('\n'); pad = min((len(l) - len(l.lstrip()) for l in ls[1:] if l.strip()), default=0) if start else 0
    if start: a0 = f.read_text().index(start); pad = a0 - f.read_text().rfind('\n', 0, a0) - 1; s = '\n'.join([ls[0]] + [l[pad:] if l[:pad].strip() == '' else l for l in ls[1:]])
    return CODE('' + re.sub(r'\d{4}_\d\d_\d\d_\d{6}', '…', str(f.relative_to(at))), s)

USE = [
 ('sign-in', ('Sign in and look around', 'سجّل الدخول وتعرّف على المكان'), ('Open Vintidia for the first time and learn where things are.', 'افتح فينتيديا لأول مرة واعرف مكان كل شيء.'),
  SHOT('login', 'The sign-in page', 'صفحة تسجيل الدخول') +
  DO(('Open the address your company gave you.', 'افتح العنوان الذي أعطته لك شركتك.'), ('Type your email and password, then choose <b>Sign in</b>.', 'اكتب بريدك وكلمة المرور ثم اختر <b>تسجيل الدخول</b>.'), ('The first time, Vintidia asks you to choose your own password.', 'في المرة الأولى تطلب منك فينتيديا اختيار كلمة مرور خاصة بك.')) +
  H('What you see', 'ما الذي تراه') + SHOT('dashboard', 'The dashboard after signing in', 'لوحة التحكم بعد الدخول') +
  IS((('Side menu', 'القائمة الجانبية'), ('Your plugins come first, then Users, Tools and Settings. You only see what your role allows.', 'إضافاتك أولًا، ثم المستخدمون والأدوات والإعدادات. لا يظهر لك إلا ما يسمح به دورك.')), (('Top bar', 'الشريط العلوي'), ('Search, notifications, language and your account.', 'البحث والإشعارات واللغة وحسابك.')), (('Dashboard', 'لوحة التحكم'), ('Today’s numbers and the latest work.', 'أرقام اليوم وآخر الأعمال.'))) +
  NOTE('On a shared computer, leave “Keep me signed in” off.', 'على جهاز مشترك، لا تفعّل خيار «تذكرني».')),
 ('dashboard', ('Arrange your dashboard', 'رتّب لوحة التحكم'), ('Put the cards you need first and hide the rest. Only your own dashboard changes.', 'ضع البطاقات التي تحتاجها أولًا وأخفِ الباقي. يتغير ما تراه أنت فقط.'),
  SHOT('customize', 'The dashboard while it is being customized', 'لوحة التحكم أثناء التخصيص') +
  DO(('On the dashboard, choose <b>Customize</b>.', 'من لوحة التحكم اختر <b>تخصيص</b>.'), ('Untick a card to hide it.', 'أزل العلامة عن البطاقة لإخفائها.'), ('Drag a card by its bar to move it. On the keyboard, use the arrow keys on the bar.', 'اسحب البطاقة من شريطها لنقلها. ومن لوحة المفاتيح استخدم الأسهم على الشريط.'), ('Choose <b>Done</b>.', 'اختر <b>تم</b>.')) +
  NOTE('<b>Reset</b> brings back the first layout at any time.', 'زر <b>إعادة الضبط</b> يعيد الترتيب الأول في أي وقت.')),
 ('search', ('Find anything fast', 'اعثر على أي شيء بسرعة'), ('One search box looks in everything you are allowed to see.', 'مربع بحث واحد يبحث في كل ما يُسمح لك برؤيته.'),
  DO(('Press <kbd>Ctrl</kbd> + <kbd>K</kbd>, or click the search box at the top.', 'اضغط <kbd>Ctrl</kbd> + <kbd>K</kbd> أو انقر على مربع البحث في الأعلى.'), ('Type at least two letters and press Enter.', 'اكتب حرفين على الأقل ثم اضغط Enter.'), ('Open a result. Results are grouped by plugin.', 'افتح النتيجة المناسبة. النتائج مجمّعة حسب الإضافة.')) +
  SHOT('search', 'Search results for the word menu', 'نتائج البحث عن كلمة') +
  NOTE('Can’t find something a colleague can see? Your role may not include it. Ask your manager.', 'لا تجد شيئًا يراه زميلك؟ ربما لا يشمله دورك. اسأل مديرك.')),
 ('account', ('Your account and language', 'حسابك ولغتك'), ('Change your language, your details and your password.', 'غيّر لغتك وبياناتك وكلمة المرور.'),
  SHOT('account', 'The account page', 'صفحة الحساب') + H('Change the language', 'تغيير اللغة') +
  DO(('Open your account from the circle in the top bar.', 'افتح حسابك من الدائرة في الشريط العلوي.'), ('Under <b>Language</b>, choose yours and save. Vintidia opens in it on every device.', 'من <b>اللغة</b> اختر لغتك واحفظ. ستفتح فينتيديا بها على كل أجهزتك.')) +
  H('Change the password', 'تغيير كلمة المرور') +
  DO(('On the same page, type your current password.', 'في الصفحة نفسها اكتب كلمة المرور الحالية.'), ('Type the new one twice. It needs at least 10 characters.', 'اكتب الكلمة الجديدة مرتين. يجب ألا تقل عن 10 أحرف.'), ('Choose <b>Save account</b>.', 'اختر <b>حفظ الحساب</b>.')) +
  NOTE('A new password signs out your other devices. Do this if you lose a phone.', 'كلمة المرور الجديدة تسجّل الخروج من أجهزتك الأخرى. افعل ذلك إذا فقدت هاتفك.')),
 ('projects', ('Work in a plugin: Projects', 'العمل داخل إضافة: المشاريع'), ('Every plugin works the same way: a list, a form and a save button. Learn it once here.', 'كل الإضافات تعمل بالطريقة نفسها: قائمة ونموذج وزر حفظ. تعلّمها هنا مرة واحدة.'),
  SHOT('projects', 'The list of projects', 'قائمة المشاريع') +
  DO(('In the side menu open <b>Projects</b>, then <b>New project</b>.', 'من القائمة الجانبية افتح <b>المشاريع</b> ثم <b>مشروع جديد</b>.'), ('Write the name. The short name fills itself.', 'اكتب الاسم، وسيُملأ الاسم المختصر تلقائيًا.'), ('Choose the status: planned, in development, live or paused.', 'اختر الحالة: مخطط أو قيد التطوير أو منشور أو متوقف مؤقتًا.'), ('Choose <b>Add project</b>.', 'اختر <b>إضافة مشروع</b>.')) +
  SHOT('project', 'The new project form', 'نموذج مشروع جديد') + H('Change it later', 'التعديل لاحقًا') + P('Open the project from the list, change it and save. Its new status shows on the dashboard.', 'افتح المشروع من القائمة وعدّله واحفظ. ستظهر حالته الجديدة في لوحة التحكم.')),
 ('team', ('Add your team', 'أضف فريقك'), ('Give each person their own account. For owners and managers.', 'أعطِ كل شخص حسابه الخاص. هذا الدرس للملاك والمديرين.'),
  SHOT('user', 'The form for a new user', 'نموذج مستخدم جديد') +
  DO(('Open <b>Users</b>, then choose <b>Add user</b>.', 'افتح <b>المستخدمون</b> ثم اختر <b>إضافة مستخدم</b>.'), ('Write the name and email.', 'اكتب الاسم والبريد الإلكتروني.'), ('Choose one role. It decides what this person sees and changes.', 'اختر دورًا واحدًا. الدور يحدد ما يراه الشخص وما يغيّره.'), ('Write a first password and give it to them in a safe way. They must change it at the first sign-in.', 'اكتب كلمة مرور أولى وسلّمها له بطريقة آمنة. عليه تغييرها عند أول دخول.')) +
  SHOT('users', 'The list of users', 'قائمة المستخدمين') + H('When somebody leaves', 'عندما يترك شخص العمل') + P('Open the person and switch off <b>Can sign in</b>. Their work stays, and they can no longer open Vintidia.', 'افتح صفحة الشخص وأوقف <b>يمكنه تسجيل الدخول</b>. يبقى عمله محفوظًا، ولا يستطيع فتح فينتيديا.')),
 ('roles', ('Decide who sees what', 'حدّد من يرى ماذا'), ('A role is a list of permissions. Change the role, and everyone who has it changes.', 'الدور قائمة صلاحيات. إذا غيّرت الدور تغيّر كل من يحمله.'),
  IS((('Super admin', 'المدير العام'), ('Everything, including plugins and roles.', 'كل شيء، ومنه الإضافات والأدوار.')), (('Manager', 'مدير'), ('Works with the plugins; sees users and the activity log.', 'يعمل على الإضافات، ويرى المستخدمين وسجل النشاط.')), (('Viewer', 'مشاهد'), ('Can look, cannot change.', 'يشاهد فقط ولا يغيّر.'))) +
  SHOT('role', 'The permissions of a role', 'صلاحيات أحد الأدوار') + H('Make your own role', 'أنشئ دورًا خاصًا بك') +
  DO(('Open <b>Users</b>, then <b>Roles &amp; permissions</b>.', 'افتح <b>المستخدمون</b> ثم <b>الأدوار والصلاحيات</b>.'), ('Choose <b>Add role</b> and give it a name people understand, such as “Reception”.', 'اختر <b>إضافة دور</b> وأعطه اسمًا مفهومًا مثل «الاستقبال».'), ('Tick View, Edit, Add or Delete for each plugin.', 'حدّد العرض والتعديل والإضافة والحذف لكل إضافة.'), ('Save, then give the role to people from their page.', 'احفظ، ثم أعطِ الدور للأشخاص من صفحاتهم.')) +
  NOTE('Start with few permissions and add more when someone needs them.', 'ابدأ بصلاحيات قليلة، وأضف المزيد عند الحاجة.')),
 ('plugins', ('Add and switch off plugins', 'أضف الإضافات وأوقفها'), ('Plugins are the parts of your system. Only a Super admin can change them.', 'الإضافات هي أجزاء نظامك. لا يغيّرها إلا «المدير العام».'),
  SHOT('plugins', 'The plugins page', 'صفحة الإضافات') +
  IS((('Install', 'تثبيت'), ('Adds the plugin to the menu, the dashboard and the roles.', 'يضيفها إلى القائمة ولوحة التحكم والأدوار.')), (('Switch off', 'إيقاف'), ('Hides the plugin. Its data is kept, and comes back when you switch it on.', 'يخفي الإضافة ويحفظ بياناتها، وتعود عند تشغيلها.')), (('Update', 'تحديث'), ('Installs a newer version. A backup is made first.', 'يثبّت إصدارًا أحدث، بعد أخذ نسخة احتياطية.')), (('Uninstall', 'إزالة التثبيت'), ('Deletes the plugin’s data after a backup. You type its name to confirm.', 'يحذف بياناتها بعد نسخة احتياطية. تكتب اسمها للتأكيد.'))) +
  NOTE('Not sure? Switch it off instead of uninstalling.', 'غير متأكد؟ أوقفها بدل إزالتها.') +
  H('You received a plugin as a .zip file', 'وصلتك إضافة كملف ‎.zip‎') + DO(('Open <b>Tools</b>, then <b>Plugins</b>.', 'افتح <b>الأدوات</b> ثم <b>الإضافات</b>.'), ('Choose the file, then <b>Check the plugin</b>.', 'اختر الملف ثم <b>فحص الإضافة</b>.'), ('If every check passes, choose <b>Install</b>. If one fails, nothing is installed.', 'إذا نجحت كل الفحوصات اختر <b>تثبيت</b>. وإذا فشل أحدها فلن يُثبّت شيء.'))),
 ('languages', ('Languages for your team', 'لغات فريقك'), ('English, Arabic and Italian are ready. You can add others and translate them yourself.', 'الإنجليزية والعربية والإيطالية جاهزة. ويمكنك إضافة لغات أخرى وترجمتها بنفسك.'),
  SHOT('languages', 'The languages page', 'صفحة اللغات') +
  DO(('Open <b>Settings</b>, then <b>Languages</b>.', 'افتح <b>الإعدادات</b> ثم <b>اللغات</b>.'), ('Choose a language and add it. It starts switched off.', 'اختر لغة وأضفها. تبدأ متوقفة.'), ('Choose <b>Translate</b> and write the texts. Empty ones show in English.', 'اختر <b>ترجمة</b> واكتب النصوص. الفارغ منها يظهر بالإنجليزية.'), ('Switch it on when you are ready.', 'شغّلها عندما تنتهي.')) +
  P('The <b>default</b> language is used on the sign-in page and for new users.', 'اللغة <b>الافتراضية</b> تُستخدم في صفحة الدخول وللمستخدمين الجدد.')),
 ('activity', ('See who changed what', 'اعرف من غيّر ماذا'), ('The activity log keeps a line for each important change.', 'سجل النشاط يحفظ سطرًا لكل تغيير مهم.'),
  SHOT('activity', 'The activity log', 'سجل النشاط') +
  DO(('Open <b>Tools</b>, then <b>Activity log</b>.', 'افتح <b>الأدوات</b> ثم <b>سجل النشاط</b>.'), ('Read who did it, what changed and when. Times are in UTC.', 'اقرأ من قام بالتغيير وماذا تغيّر ومتى. الأوقات بتوقيت UTC.'), ('Search by a person, an action or the name of a record.', 'ابحث باسم شخص أو إجراء أو سجل.')) +
  NOTE('This works best when every person has their own account. Never share one.', 'يفيد السجل عندما يكون لكل شخص حسابه. لا تتشاركوا حسابًا واحدًا.')),
]

from plugindocs import BUILD  # noqa: E402 (needs the helpers above)
TRACKS = {'use': (('Use Vintidia', 'استخدم فينتيديا'), 'users', USE), 'build': (('Build a plugin', 'ابنِ إضافة'), 'code', BUILD)}
ROOT = {'use': 'academy/use/', 'build': 'academy/build/'}  # the server opens everything under build/ for developers only
# The first page of each course: title, introduction, screen, and the lessons in stages (name, what it is about, number of lessons)
COURSE = {
 'use': (('Get to work in Vintidia', 'ابدأ العمل على فينتيديا'), ('Sign in, find what you need and work with your team. Each lesson shows one thing.', 'سجّل الدخول واعثر على ما تحتاجه واعمل مع فريقك. كل درس يشرح شيئًا واحدًا.'), 'dashboard',
  ((('First day', 'اليوم الأول'), ('Find your way and make it yours.', 'تعرّف على المكان ورتّبه كما تحب.'), 4), (('Daily work', 'العمل اليومي'), ('Work in a plugin and add your team.', 'اعمل داخل إضافة وأضف فريقك.'), 3), (('Run the system', 'إدارة النظام'), ('Plugins, languages and who changed what.', 'الإضافات واللغات ومن غيّر ماذا.'), 3)),
  (('lock', ('Your login', 'بيانات الدخول'), ('The address, email and password from your company.', 'العنوان والبريد وكلمة المرور من شركتك.')), ('device-mobile', ('Any device', 'أي جهاز'), ('A computer is best. A phone works too.', 'الحاسوب أفضل، والهاتف يعمل أيضًا.')), ('users', ('The right role', 'الدور المناسب'), ('You only see what your role allows. Ask your manager for more.', 'لا يظهر لك إلا ما يسمح به دورك. اطلب المزيد من مديرك.')))),
 'build': (('Build your first plugin', 'ابنِ إضافتك الأولى'), ('Make a real bookings plugin with our SDK. It runs on your computer and appears inside Vintidia.', 'اصنع إضافة حجوزات حقيقية بالـ SDK الخاص بنا. تعمل على جهازك وتظهر داخل فينتيديا.'), 'app-list',
  ((('Prepare', 'التجهيز'), ('Download the SDK and connect it.', 'نزّل الـ SDK واربطه.'), 3), (('Build', 'البناء'), ('Pages, records, forms and events. No database and no HTML.', 'الصفحات والسجلات والنماذج والأحداث، بدون قاعدة بيانات أو HTML.'), 6), (('Publish', 'النشر'), ('Languages, tests and your own server.', 'اللغات والاختبارات وخادمك الخاص.'), 3)),
  (('code', ('Some PHP', 'معرفة بـ PHP'), ('Variables, arrays and functions are enough. No framework.', 'تكفي المتغيرات والمصفوفات والدوال، بدون إطار عمل.')), ('lock', ('A test system', 'نظام اختبار'), ('We run it for you. <a href="mailto:{{contact}}?subject=Vintidia%20test%20system">Ask for access by email</a>.', 'نشغّله لك. <a href="mailto:{{contact}}?subject=Vintidia%20test%20system">اطلب الدخول بالبريد</a>.')), ('shield-check', ('Safe to try', 'تجربة آمنة'), ('Your code stays on your computer, so you cannot break anything.', 'يبقى الكود على جهازك، فلا يمكنك تعطيل أي شيء.')))),
}
for k, v in COURSE.items(): assert sum(x[2] for x in v[3]) == len(TRACKS[k][2]), k
url = lambda t, i: ROOT[t] + TRACKS[t][2][i][0] + '/'
LINK = lambda t, i, inner, cur=False: f'<li><a href="{{{{home}}}}{url(t, i)}" data-l="{t}/{TRACKS[t][2][i][0]}"{" aria-current=page" if cur else ""}><i><b>{i + 1}</b>{{{{i:check}}}}</i>{inner}</a></li>'
def switch(t): return f'<nav class="cr-sw" aria-label="{T("Choose a course", "اختر الدورة")}">' + ''.join(f'<a href="{{{{home}}}}{ROOT[k]}"{" aria-current=true" if k == t else ""}>{{{{i:{v[1]}}}}}{T(*v[0])}</a>' for k, v in TRACKS.items()) + '</nav>'
count = lambda ls: T(f'{len(ls)} lessons', f'{len(ls)} {"دروس" if len(ls) < 11 else "درسًا"}')
done = lambda t: f'<span class="pg" data-t="{t}" data-x="{T("# of % lessons done", "أنهيت # من %")}">{count(TRACKS[t][2])}</span>'

def course(t):
    (h1, lead, shot, stages, need), ls, n, st = COURSE[t], TRACKS[t][2], 0, ''
    for name, about, k in stages:
        st += f'<section class="cr-st"><div><h3>{T(*name)}</h3><p>{T(*about)}</p></div><ol>' + ''.join(LINK(t, i, f'<span><strong>{T(*ls[i][1])}</strong><small>{T(*ls[i][2])}</small></span>{{{{i:arrow-right}}}}') for i in range(n, n + k)) + '</ol></section>'; n += k
    return f"""<div class="cr"><div class="cr-bar"><div class="wrap"><p class="cr-bc"><a href="{{{{home}}}}academy/">{T("Academy", "الأكاديمية")}</a></p>{switch(t)}</div></div>
<section class="wrap cr-top"><div><h1>{T(*h1)}</h1><p class="cr-ld">{T(*lead)}</p><div class="acts"><a class="btn" data-go="{t}" data-again="{T("Continue: ", "أكمل: ")}" href="{{{{home}}}}{url(t, 0)}">{T("Start the course", "ابدأ الدورة")}</a><a class="btn ghost" href="#lessons">{T("See the lessons", "شاهد الدروس")}</a></div><div class="cr-pr"><div class="br"><i></i></div>{done(t)}</div></div>
<figure class="cr-v" aria-hidden="true"><div><img src="{{{{base}}}}assets/academy/{shot}-{{{{lang}}}}.webp" width="1400" height="800" alt=""></div></figure></section>
<section class="wrap cr-sec" id="lessons"><h2>{T("Your path", "مسار التعلّم")}</h2><div class="cr-l" data-t="{t}">{st}</div></section>
<section class="wrap cr-need"><h2>{T("Before you start", "قبل أن تبدأ")}</h2>{"".join(f"<div>{{{{i:{i}}}}}<h3>{T(*a)}</h3><p>{T(*b)}</p></div>" for i, a, b in need)}</section></div>"""

def pages():
    """(path, title, description, body) of every course page and lesson"""
    for t, (name, _, ls) in TRACKS.items():
        yield ROOT[t], f'[[{name[0]} | Vintidia Academy||{name[1]} | أكاديمية فينتيديا]]', T(*COURSE[t][1]), course(t)
        for i, (slug, title, intro, body) in enumerate(ls):
            last = i == len(ls) - 1
            nxt = f'<a class="fw" data-next href="{{{{home}}}}{ROOT[t] if last else url(t, i + 1)}"><span><small>{T("Done", "تم") if last else T("Done. Next lesson", "تم. الدرس التالي")}</small><strong>{T("Finish the course", "أنهِ الدورة") if last else T(*ls[i + 1][1])}</strong></span>{{{{i:arrow-right}}}}</a>'
            prev = f'<a class="bk" href="{{{{home}}}}{url(t, i - 1)}">{{{{i:arrow-right}}}}{T("Previous", "السابق")}</a>' if i else ''
            side = ''.join(LINK(t, k, f'<span>{T(*l[1])}</span>', k == i) for k, l in enumerate(ls))
            yield url(t, i), f'[[{title[0]} | Vintidia Academy||{title[1]} | أكاديمية فينتيديا]]', T(*intro), f"""<div class="cr"><div class="cr-bar"><div class="wrap"><p class="cr-bc"><a href="{{{{home}}}}academy/">{T("Academy", "الأكاديمية")}</a><span>/</span><a href="{{{{home}}}}{ROOT[t]}">{T(*name)}</a></p>{switch(t)}</div></div>
<div class="wrap cr-les les"><aside><details open><summary>{done(t)}{{{{i:chevron-down}}}}</summary><div class="br"><i></i></div><ol class="ll" data-t="{t}">{side}</ol></details></aside>
<article class="doc ls" data-done="{t}/{slug}"><header class="cr-h"><span>{T(f"Lesson {i + 1} of {len(ls)}", f"الدرس {i + 1} من {len(ls)}")}</span><h1>{T(*title)}</h1><p>{T(*intro)}</p></header>{body}<footer class="cr-nx">{prev}{nxt}</footer></article></div></div>"""
