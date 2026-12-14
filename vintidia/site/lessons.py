"""Academy lessons, English and Arabic. Courses: "use" (customers), "build" and "sdk" (developers).

Screens: assets/academy/NAME-en.webp and NAME-ar.webp, taken from a real Vintidia Core with example names.
Code: read from academy/Bookings/, a plugin that is tested and passes every upload check. Change it there, run its tests, then build.
The sdk course and the reference page (sdkdocs.py) read the code of /srv/vintidia_core/examples/Rates, which the Core tests check.
"""
import html, pathlib, re

HERE = pathlib.Path(__file__).parent / 'academy' / 'Bookings'
RATES = pathlib.Path(__file__).resolve().parents[2] / 'vintidia_core/examples/Rates'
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
    return CODE(('modules/Bookings/' if at == HERE else 'Rates/') + re.sub(r'\d{4}_\d\d_\d\d_\d{6}', '…', str(f.relative_to(at))), s)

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

BUILD = [
 ('set-up', ('Set up your computer', 'جهّز جهازك'), ('Run Vintidia Core on your own machine. You should already know some PHP and Laravel.', 'شغّل Vintidia Core على جهازك. يُفترض أن لديك معرفة بـ PHP وLaravel.'),
  H('You need', 'ما تحتاجه') + '<ul class="ck">' + ''.join(f'<li>{{{{i:check}}}}<span>{x}</span></li>' for x in ('PHP 8.4, SQLite', 'Composer', 'Node.js 22', T('A copy of Vintidia Core. <a href="mailto:{{contact}}?subject=Vintidia%20Core%20for%20developers">Ask for it by email</a>.', 'نسخة من Vintidia Core. <a href="mailto:{{contact}}?subject=Vintidia%20Core%20for%20developers">اطلبها بالبريد</a>.'))) + '</ul>' +
  H('Start it', 'شغّلها') + CODE('Terminal', '''cd vintidia-core/src
composer install
cp .env.example .env
php artisan key:generate
npm ci && npm run build
touch database/database.sqlite
php artisan migrate --seed
php artisan admin:create you@example.com --file=.admin-pass
php artisan serve''') +
  P('Open <code dir="ltr">http://127.0.0.1:8000</code> and sign in with that email. Your password is in the file <code dir="ltr">.admin-pass</code>.', 'افتح <code dir="ltr">http://127.0.0.1:8000</code> وسجّل الدخول بهذا البريد. كلمة المرور في الملف <code dir="ltr">.admin-pass</code>.') +
  H('What you will build', 'ما الذي ستبنيه') + P('A plugin called Bookings: a list of appointments, with permissions, a dashboard number and search.', 'إضافة اسمها Bookings: قائمة مواعيد، لها صلاحيات ورقم في لوحة التحكم وبحث.') + SHOT('bookings', 'The finished Bookings plugin', 'إضافة الحجوزات بعد اكتمالها')),
 ('create', ('Create the plugin', 'أنشئ الإضافة'), ('One command makes a working plugin. You then turn it into yours.', 'أمر واحد ينشئ إضافة تعمل، ثم تحوّلها إلى إضافتك.'),
  CODE('Terminal', 'php artisan module:make Bookings\ncomposer dump-autoload') + P('Use a plural name that starts with a capital letter. The command copies the Projects plugin and renames everything in it.', 'استخدم اسمًا بصيغة الجمع يبدأ بحرف كبير. ينسخ الأمر إضافة Projects ويعيد تسمية كل ما فيها.') +
  H('What is inside', 'ماذا بداخلها') + CODE('modules/Bookings/', '''module.json                    # what the plugin is
BookingsServiceProvider.php    # connects it to the platform
routes.php                     # its pages
Http/Controllers/              # what each page does
Models/                        # its records
database/migrations/           # its tables
resources/views/               # its screens
lang/ar.json  lang/it.json     # its translations
tests/
CHANGELOG.md''') + P('This course does not use the folder <code dir="ltr">resources/views/dashboard</code>. Delete it.', 'لا نستخدم المجلد <code dir="ltr">resources/views/dashboard</code> في هذه الدورة. احذفه.') +
  NOTE('Everything stays in this folder. A plugin never changes the platform.', 'كل شيء يبقى في هذا المجلد. الإضافة لا تغيّر المنصة أبدًا.')),
 ('manifest', ('Describe it: module.json', 'عرّفها: module.json'), ('The platform reads this file to know what the plugin is and where it fits.', 'تقرأ المنصة هذا الملف لتعرف ما هي الإضافة وأين تناسب.'),
  FILE('module.json') + IS((('name', 'name'), ('The folder name in small letters.', 'اسم المجلد بحروف صغيرة.')), (('core', 'core'), ('The platform versions it works with. Others refuse to install it.', 'إصدارات المنصة التي تعمل معها. غيرها يرفض التثبيت.')), (('requires', 'requires'), ('Other plugins it needs, for example <code dir="ltr">{ "files": ">=1.0" }</code>.'.replace('{', '&#123;').replace('}', '&#125;'), 'إضافات أخرى تحتاجها، مثل <code dir="ltr">{ "files": ">=1.0" }</code>.'.replace('{', '&#123;').replace('}', '&#125;'))), (('menu', 'menu'), ('Where its menu goes: top, users, tools or settings.', 'مكان قائمتها: top أو users أو tools أو settings.')), (('version', 'version'), ('Make it higher for each release.', 'ارفعه مع كل إصدار.')))),
 ('table', ('Store the data', 'احفظ البيانات'), ('Create a table and the model that reads it.', 'أنشئ جدولًا والموديل الذي يقرأه.'),
  FILE('database/migrations/*.php') + FILE('Models/Booking.php') + H('Three rules', 'ثلاث قواعد') +
  DO(('Table names start with the plugin name: <code dir="ltr">bookings</code>, <code dir="ltr">bookings_notes</code>.', 'أسماء الجداول تبدأ باسم الإضافة: <code dir="ltr">bookings</code> و<code dir="ltr">bookings_notes</code>.'), ('<code dir="ltr">down()</code> must work, because uninstalling uses it.', 'يجب أن تعمل <code dir="ltr">down()</code> لأن إزالة التثبيت تستخدمها.'), ('Never read or change the tables of another plugin.', 'لا تقرأ جداول إضافة أخرى ولا تغيّرها.'))),
 ('pages', ('Pages and permissions', 'الصفحات والصلاحيات'), ('Each page has a route, and each route asks for a permission.', 'لكل صفحة مسار، وكل مسار يطلب صلاحية.'),
  FILE('routes.php') + NOTE('A route without <code dir="ltr">->can()</code> opens for everyone who signs in. Never leave one out.', 'المسار بدون <code dir="ltr">->can()</code> يفتح لكل من يسجّل الدخول. لا تنسه أبدًا.') + H('What the pages do', 'ماذا تفعل الصفحات') + FILE('Http/Controllers/BookingController.php') + P('Check every value on the server with <code dir="ltr">validate()</code>. Write important changes to the activity log with <code dir="ltr">AdminLog::add()</code>.', 'افحص كل قيمة على الخادم باستخدام <code dir="ltr">validate()</code>. وسجّل التغييرات المهمة في سجل النشاط باستخدام <code dir="ltr">AdminLog::add()</code>.')),
 ('screens', ('Build the screens', 'صمّم الشاشات'), ('Use the platform layout, and your pages match the rest of Vintidia.', 'استخدم تصميم المنصة لتشبه صفحاتك بقية فينتيديا.'),
  H('The list', 'القائمة') + FILE('resources/views/index.blade.php') + SHOT('empty', 'The list before the first booking', 'القائمة قبل أول حجز') + P('An empty list says what to do next. Never fill it with sample rows.', 'القائمة الفارغة توضح الخطوة التالية. لا تملأها ببيانات وهمية.') + H('The form', 'النموذج') + FILE('resources/views/edit.blade.php') +
  NOTE('Put every text inside <code dir="ltr">__()</code>, so it can be translated.', 'ضع كل نص داخل <code dir="ltr">__()</code> حتى يمكن ترجمته.')),
 ('connect', ('Connect it to the platform', 'اربطها بالمنصة'), ('The service provider adds your plugin to the menu, the roles, the dashboard and the search.', 'يضيف الـ Service Provider إضافتك إلى القائمة والأدوار ولوحة التحكم والبحث.'),
  H('Files, permissions and menu', 'الملفات والصلاحيات والقائمة') + FILE('BookingsServiceProvider.php', '$this->routes', '$this->kpi') + H('Dashboard and search', 'لوحة التحكم والبحث') + FILE('BookingsServiceProvider.php', '$this->kpi', '    }\n}') +
  P('Now install it and open the dashboard:', 'ثبّتها الآن وافتح لوحة التحكم:') + CODE('Terminal', 'php artisan module:install bookings') + SHOT('connected', 'The dashboard with the Bookings number and button', 'لوحة التحكم وفيها رقم الحجوزات وزرها') +
  P('The permissions are now on the Roles page too:', 'وتظهر الصلاحيات الآن في صفحة الأدوار أيضًا:') + SHOT('role2', 'The Bookings permissions in a role', 'صلاحيات الحجوزات داخل دور')),
 ('translate', ('Translate it', 'ترجمها'), ('Vintidia opens in English, Arabic and Italian, and so must your plugin.', 'تعمل فينتيديا بالإنجليزية والعربية والإيطالية، وكذلك يجب أن تعمل إضافتك.'),
  P('Write English in the code. Each language file gives the translation of the same text.', 'اكتب الإنجليزية في الكود. وفي ملف كل لغة ترجمة النص نفسه.') + FILE('lang/ar.json') + FILE('lang/it.json') +
  DO(('Both files must have the same texts.', 'يجب أن يحتوي الملفان على النصوص نفسها.'), ('Words the platform already knows, such as View, Edit and Cancel, need no translation.', 'الكلمات التي تعرفها المنصة مثل View وEdit وCancel لا تحتاج إلى ترجمة.'), ('In CSS use <code dir="ltr">margin-inline-start</code>, not <code dir="ltr">margin-left</code>, so Arabic works.', 'في CSS استخدم <code dir="ltr">margin-inline-start</code> بدل <code dir="ltr">margin-left</code> حتى تعمل العربية.'))),
 ('test', ('Test it', 'اختبرها'), ('Tests prove that the plugin works and that people without permission stay out.', 'الاختبارات تثبت أن الإضافة تعمل وأن من لا يملك صلاحية لا يدخل.'),
  FILE('tests/BookingsTest.php') + CODE('Terminal', 'vendor/bin/phpunit modules/Bookings/tests') + P('You should see <code dir="ltr">OK (2 tests, 11 assertions)</code>.', 'يجب أن ترى <code dir="ltr">OK (2 tests, 11 assertions)</code>.') + H('Try it by hand too', 'جرّبها بنفسك أيضًا') +
  DO(('Open each page in Arabic and on a phone.', 'افتح كل صفحة بالعربية وعلى الهاتف.'), ('Sign in as a Viewer and check that the add button is gone.', 'ادخل بدور «مشاهد» وتأكد أن زر الإضافة غير ظاهر.'), ('Switch the plugin off and on. The bookings must still be there.', 'أوقف الإضافة ثم شغّلها. يجب أن تبقى الحجوزات موجودة.'))),
 ('publish', ('Zip, check and install', 'اضغطها وافحصها وثبّتها'), ('Send your plugin as one .zip file. Vintidia checks it before anything is installed.', 'أرسل إضافتك كملف ‎.zip‎ واحد. تفحصها فينتيديا قبل تثبيت أي شيء.'),
  DO(('Raise the version in <code dir="ltr">module.json</code> and write what changed in <code dir="ltr">CHANGELOG.md</code>.', 'ارفع الإصدار في <code dir="ltr">module.json</code> واكتب ما تغيّر في <code dir="ltr">CHANGELOG.md</code>.'), ('Zip the folder itself, so <code dir="ltr">Bookings/</code> is at the top of the file.', 'اضغط المجلد نفسه ليكون <code dir="ltr">Bookings/</code> في أعلى الملف.')) + CODE('Terminal', 'cd modules && zip -r Bookings.zip Bookings') +
  DO(('On the system that will use it, open <b>Tools</b>, then <b>Plugins</b>.', 'على النظام الذي سيستخدمها افتح <b>الأدوات</b> ثم <b>الإضافات</b>.'), ('Choose the file, then <b>Check the plugin</b>.', 'اختر الملف ثم <b>فحص الإضافة</b>.'), ('All checks passed? Choose <b>Install</b>.', 'نجحت كل الفحوصات؟ اختر <b>تثبيت</b>.')) + SHOT('check', 'The report after uploading Bookings.zip', 'التقرير بعد رفع Bookings.zip') +
  H('If a check fails', 'إذا فشل أحد الفحوصات') + IS((('A text has no translation', 'نص بلا ترجمة'), ('Add it to both language files.', 'أضفه إلى ملفي اللغتين.')), (('Wrong table name', 'اسم جدول خاطئ'), ('Start it with the plugin name.', 'ابدأه باسم الإضافة.')), (('Contacts another server', 'يتصل بخادم آخر'), ('Use the connection SDK. <a href="{{home}}academy/build/sdk/">Learn it here</a>.', 'استخدم أداة الاتصال SDK. <a href="{{home}}academy/build/sdk/">تعلّمها هنا</a>.')), (('Same or older version', 'إصدار مساوٍ أو أقدم'), ('An update needs a higher version.', 'التحديث يحتاج إلى إصدار أعلى.'))) +
  H('The finished plugin', 'الإضافة الكاملة') + P('<a href="{{base}}assets/academy/Bookings.zip" download>Download Bookings.zip</a> and compare it with yours. To offer your own plugin in the marketplace, <a href="mailto:{{contact}}?subject=Marketplace%20plugin">write to us</a>.', '<a href="{{base}}assets/academy/Bookings.zip" download>نزّل Bookings.zip</a> وقارنها بإضافتك. ولعرض إضافتك في المتجر <a href="mailto:{{contact}}?subject=Marketplace%20plugin">راسلنا</a>.')),
]
from sdkdocs import SDK  # noqa: E402 (needs the helpers above)
TRACKS = {'use': (('Use Vintidia', 'استخدم فينتيديا'), 'users', USE), 'build': (('Build a plugin', 'ابنِ إضافة'), 'code', BUILD), 'sdk': (('Connect other systems', 'اربط أنظمة أخرى'), 'plug-connected', SDK)}
ROOT = {'use': 'academy/use/', 'build': 'academy/build/', 'sdk': 'academy/build/sdk/'}  # the server opens everything under build/ for developers only
url = lambda t, i: ROOT[t] + ('' if i == 0 else TRACKS[t][2][i][0] + '/')
def items(t, cur=None): return ''.join(f'<li><a href="{{{{home}}}}{url(t, i)}" data-l="{t}/{l[0]}"{" aria-current=page" if i == cur else ""}><i><b>{i + 1}</b>{{{{i:check}}}}</i><span>{T(*l[1])}</span></a></li>' for i, l in enumerate(TRACKS[t][2]))

def pages():
    """(path, title, description, body) of every lesson"""
    for t, (name, _, ls) in TRACKS.items():
        for i, (slug, title, intro, body) in enumerate(ls):
            sw = ''.join(f'<a href="{{{{home}}}}{ROOT[k]}"{" aria-current=true" if k == t else ""}>{{{{i:{v[1]}}}}}{T(*v[0])}</a>' for k, v in TRACKS.items())
            last = i == len(ls) - 1
            nxt = '{{home}}academy/' if last else '{{home}}' + url(t, i + 1)
            prev = f'<a class="pv" href="{{{{home}}}}{url(t, i - 1)}">{{{{i:arrow-right}}}}{T("Previous lesson", "الدرس السابق")}</a>' if i else ''
            yield url(t, i), f'[[{title[0]} | Vintidia Academy||{title[1]} | أكاديمية فينتيديا]]', T(*intro), f'''<section class="band lh"><div class="wrap"><p><a href="{{{{home}}}}academy/">{T("Academy", "الأكاديمية")}</a> / <a href="{{{{home}}}}{ROOT[t]}">{T(*name)}</a></p><h1>{T(*title)}</h1><p>{T(*intro)}</p></div></section>
<div class="wrap les"><aside><nav class="sw" aria-label="{T("Choose a course", "اختر الدورة")}">{sw}</nav><details open><summary><span class="pg" data-t="{t}" data-x="{T("# of % lessons done", "أنهيت # من % دروس")}">{T(f"{len(ls)} lessons", f"{len(ls)} دروس")}</span>{{{{i:chevron-down}}}}</summary><div class="br"><i></i></div><ol class="ll" data-t="{t}">{items(t, i)}</ol></details><p class="me" hidden><b></b><button type="button" data-out>{T("Log out", "تسجيل الخروج")}</button></p></aside>
<article class="doc ls" data-done="{t}/{slug}">{body}<footer><a class="btn" data-next href="{nxt}">{T("Finish the course", "أنهِ الدورة") if last else T("Done, next lesson", "تم، الدرس التالي")}</a>{prev}</footer></article></div>'''
