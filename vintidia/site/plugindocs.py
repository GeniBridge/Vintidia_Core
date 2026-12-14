"""How developers write plugins with the Vintidia SDK: the Academy course "Build a plugin" and the reference page developers/sdk/.

Code comes from vintidia_core/sdk (the SDK itself and examples/bookings), which is tested there. When the SDK changes, change this file too.
"""
import pathlib
import re
from lessons import CODE, DO, FILE as _F, H, IS, NOTE, P, SHOT, T

SDK = pathlib.Path(__file__).resolve().parents[2] / 'vintidia_core/sdk'
BOOK = SDK / 'examples/bookings'
def FILE(path, start=None, end=None, at=BOOK): return _F(path, start, end, at)
c = lambda s: f'<code dir="ltr">{s}</code>'
MAIL = 'mailto:{{contact}}?subject=Vintidia%20test%20system'
ZIP = '{{base}}assets/academy/vintidia-sdk.zip'
OUTSIDE = '''/** Euro for one dollar, from an open service. */
function euro(): ?float
{
    $c = curl_init('https://open.er-api.com/v6/latest/USD');
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5]);
    $answer = json_decode((string) curl_exec($c), true);

    return $answer['rates']['EUR'] ?? null;
}

$app->page('rate', function (Request $r) {
    $rate = euro();
    if ($rate === null) {
        return Page::make('Euro')->notice('The other system does not answer. Try again later.', 'warning');
    }

    return Page::make('Euro')->stats(['1 USD' => round($rate, 2).' EUR']);
});'''
# Lesson 3 comes before the card of lesson 6, so it shows the file without it
START_JSON = re.sub(r'  "cards": \[.*?\n  \],\n', '', (BOOK / 'vintidia.json').read_text().strip(), flags=re.S)
KEY = '''use Vintidia\\Env;

$key = Env::get(__DIR__, 'DELIVERY_KEY');   // the line DELIVERY_KEY=… is in .env'''

BUILD = [
 ('get-ready', ('Get ready', 'استعد'), ('Your plugin runs on your own computer and talks to Vintidia through our SDK.', 'تعمل إضافتك على جهازك، وتتحدث مع فينتيديا عبر الـ SDK الخاص بنا.'),
  H('How it works', 'كيف تعمل') + IS((('Your computer', 'جهازك'), ('Your code stays here. It is never copied into Vintidia.', 'يبقى الكود هنا، ولا يُنسخ إلى فينتيديا أبدًا.')), (('The SDK', 'الـ SDK'), ('Sends plain data between your code and Vintidia.', 'ينقل بيانات فقط بين الكود وفينتيديا.')), (('Vintidia', 'فينتيديا'), ('Draws the page, saves the records and protects the customer’s data.', 'ترسم الصفحة وتحفظ السجلات وتحمي بيانات العميل.'))) +
  P('So you write no database, no migrations and no HTML. And a mistake in your plugin can never break the customer’s system.', 'لذلك لا تكتب قاعدة بيانات ولا migrations ولا HTML. وأي خطأ في إضافتك لا يمكنه تعطيل نظام العميل.') +
  H('You need', 'ما تحتاجه') + '<ul class="ck">' + ''.join(f'<li>{{{{i:check}}}}<span>{T(*x)}</span></li>' for x in (('PHP 8.1 or newer, with curl', 'PHP 8.1 أو أحدث مع curl'), ('A code editor', 'محرر أكواد'), (f'A login for a Vintidia test system. <a href="{MAIL}">Ask for one by email</a>', f'حساب على نظام اختبار فينتيديا. <a href="{MAIL}">اطلبه بالبريد</a>'))) + '</ul>' +
  H('Download the SDK', 'نزّل الـ SDK') + P(f'<a href="{ZIP}" download>Download vintidia-sdk.zip</a> and unzip it. This folder is your new plugin:', f'<a href="{ZIP}" download>نزّل vintidia-sdk.zip</a> وفك ضغطه. هذا المجلد هو إضافتك الجديدة:') + CODE('vintidia-sdk/', '''app.php          # your code
vintidia.json    # name, menu and permissions
tests/           # your tests
vintidia         # the command
sdk/             # ours: do not change it''') + P('Check that PHP is ready:', 'تأكد أن PHP جاهز:') + CODE('Terminal', 'php vintidia test') + P(f'You should see {c("OK: 1 tests, 1 checks.")}', f'يجب أن ترى {c("OK: 1 tests, 1 checks.")}')),
 ('connect', ('Connect it', 'اربطها'), ('Three lines and one command, and your plugin appears inside Vintidia.', 'ثلاثة أسطر وأمر واحد، وتظهر إضافتك داخل فينتيديا.'),
  DO(('In your test system open <b>Tools</b>, then <b>Connected plugins</b>.', 'في نظام الاختبار افتح <b>الأدوات</b> ثم <b>الإضافات المتصلة</b>.'), ('Type the name <b>Bookings</b> and choose <b>Add plugin</b>.', 'اكتب الاسم <b>Bookings</b> واختر <b>إضافة</b>.'), (f'Copy the three lines into a new file called {c(".env")}, next to {c("app.php")}.', f'انسخ الأسطر الثلاثة إلى ملف جديد اسمه {c(".env")} بجانب {c("app.php")}.')) + SHOT('app-connect', 'The three lines that connect your plugin', 'الأسطر الثلاثة التي تربط إضافتك') +
  H('Start it', 'شغّلها') + CODE('Terminal', 'php vintidia dev') + P('Open the address it shows. This page comes from your computer:', 'افتح العنوان الذي يظهر. هذه الصفحة قادمة من جهازك:') + SHOT('app-hello', 'The first page of the plugin inside Vintidia', 'أول صفحة للإضافة داخل فينتيديا') +
  H('Change something', 'غيّر شيئًا') + P(f'Change the text in {c("app.php")}, save, and reload the page. That is how you will work: save and reload.', f'غيّر النص في {c("app.php")} ثم احفظ وأعد تحميل الصفحة. هكذا ستعمل دائمًا: احفظ ثم أعد التحميل.') +
  NOTE(f'The secret opens your plugin’s data. Never share {c(".env")} and never put it in a public project.', f'الرمز السري يفتح بيانات إضافتك. لا تشارك ملف {c(".env")} ولا تضعه في مشروع عام.')),
 ('describe', ('Describe it: vintidia.json', 'عرّفها: vintidia.json'), ('One small file tells Vintidia the name, the menu and what the plugin needs.', 'ملف صغير يخبر فينتيديا بالاسم والقائمة وما تحتاجه الإضافة.'),
  CODE('vintidia.json', START_JSON) + IS((('name', 'name'), ('One text, or one for each language.', 'نص واحد، أو نص لكل لغة.')), (('pages', 'pages'), (f'Every page has a key. The page {c("home")} must exist. {c("menu: true")} puts it in the side menu.', f'لكل صفحة مفتاح. يجب أن توجد الصفحة {c("home")}. وتضعها {c("menu: true")} في القائمة الجانبية.')), (('permissions', 'permissions'), ('What the plugin wants to read or change in Vintidia. Ask only for what you need.', 'ما تريد الإضافة قراءته أو تغييره في فينتيديا. اطلب ما تحتاجه فقط.')), (('events', 'events'), ('What it wants to hear about, for example a new project.', 'ما تريد أن تعرف به، مثل إضافة مشروع جديد.'))) +
  P(f'Copy this into your own {c("vintidia.json")}. You do not need to start the command again; it notices the change in a few seconds.', f'انسخ هذا إلى ملف {c("vintidia.json")} لديك. لا حاجة لإعادة تشغيل الأمر، فهو يلاحظ التغيير خلال ثوانٍ.') +
  P('The terminal now says that a permission is waiting. You will approve it in lesson 7.', 'تظهر الآن في الـ terminal رسالة بأن صلاحية تنتظر الموافقة. ستوافق عليها في الدرس 7.')),
 ('pages', ('Make a page', 'اصنع صفحة'), ('You say what the page shows. Vintidia draws it, in its own design.', 'أنت تحدد ما تعرضه الصفحة، وفينتيديا ترسمها بتصميمها.'),
  FILE('app.php', '// The list', '\n\n// The form') + P(f'Put it in {c("app.php")}, above {c("$app->run();")}, in place of the first page. Reload:', f'ضعها في {c("app.php")} قبل {c("$app->run();")} بدل الصفحة الأولى. ثم أعد التحميل:') + SHOT('app-empty', 'The list before the first booking', 'القائمة قبل أول حجز') +
  H('The parts of a page', 'أجزاء الصفحة') + IS(((c('button()'), c('button()')), ('Opens a page or runs an action.', 'يفتح صفحة أو ينفّذ إجراء.')), ((c('stats()'), c('stats()')), ('Large numbers.', 'أرقام كبيرة.')), ((c('table()'), c('table()')), (f'A list. {c("to")} makes each row open a page, {c("empty")} is shown when there is nothing.', f'قائمة. تجعل {c("to")} كل صف يفتح صفحة، وتظهر {c("empty")} عندما لا يوجد شيء.')), ((c('details()'), c('details()')), ('Names and values of one thing.', 'أسماء وقيم لعنصر واحد.')), ((c('notice()'), c('notice()')), ('An important message.', 'رسالة مهمة.')), ((c('form()'), c('form()')), ('Fields to fill in. See lesson 6.', 'حقول للتعبئة. انظر الدرس 6.'))) +
  NOTE('HTML and scripts are shown as plain text. That keeps every customer safe.', 'يظهر أي HTML أو script كنص عادي. وهذا يحمي كل العملاء.')),
 ('records', ('Save records', 'احفظ السجلات'), ('No database and no migrations. You save a record, and it is there.', 'بدون قاعدة بيانات وبدون migrations. احفظ السجل وستجده.'),
  CODE(T('Save and read', 'الحفظ والقراءة'), '''$bookings = $r->records('bookings');

$new = $bookings->add(['customer' => 'Mona', 'day' => '2027-01-10']);

$bookings->find($new['id']);                        // one, or null
$bookings->all(sort: 'day');                        // a list
$bookings->all(where: ['day' => '2027-01-10']);     // only these
$bookings->count();
$bookings->change($new['id'], ['day' => '2027-01-11']);
$bookings->delete($new['id']);''') + P(f'The list {c("bookings")} is made the first time you save something in it. Every record gets an {c("id")}, {c("created_at")} and {c("updated_at")}.', f'تُنشأ القائمة {c("bookings")} عند أول حفظ فيها. ويحصل كل سجل على {c("id")} و{c("created_at")} و{c("updated_at")}.') +
  H('Good to know', 'من المهم أن تعرف') + IS((('Only yours', 'لك وحدك'), ('No other plugin can read your records, and you cannot read theirs.', 'لا تستطيع أي إضافة أخرى قراءة سجلاتك، ولا أنت سجلاتها.')), (('Limits', 'الحدود'), ('10,000 records, 20 lists and 32 KB for each record.', '10,000 سجل و20 قائمة و32 كيلوبايت لكل سجل.')), (('Many records', 'سجلات كثيرة'), (f'{c("all()")} gives 50 at a time. Ask for more with {c("page: 2")} or {c("size: 200")}.', f'تعطي {c("all()")} 50 سجلًا في المرة. اطلب المزيد بـ {c("page: 2")} أو {c("size: 200")}.')), (('When it is deleted', 'عند الحذف'), ('Deleting the plugin deletes its records too.', 'حذف الإضافة يحذف سجلاتها أيضًا.')))),
 ('forms', ('Forms and checks', 'النماذج والتحقق'), ('A form asks, an action checks and saves.', 'النموذج يسأل، والإجراء يتحقق ويحفظ.'),
  H('The form', 'النموذج') + CODE('app.php', '''use Vintidia\\Field;
use Vintidia\\Go;

$app->page('edit', function (Request $r) {
    $booking = $r->records('bookings')->find($r->get('id'));

    return Page::make($booking ? $booking['customer'] : 'New booking')
        ->form('save', [
            Field::text('customer', 'Customer')->required(),
            Field::date('day', 'Day')->required(),
            Field::area('note', 'Note'),
        ], submit: 'Save', values: $booking ?? []);
});''') + P(f'The same page adds and changes. The row in the list opens {c("edit?id=5")}, and {c("values")} fills the fields.', f'الصفحة نفسها للإضافة والتعديل. يفتح الصف {c("edit?id=5")} وتملأ {c("values")} الحقول.') +
  H('The action', 'الإجراء') + CODE('app.php', '''$app->action('save', function (Request $r) {
    $values = $r->check([
        'customer' => 'required|max:80',
        'day' => 'required|date',
        'note' => 'max:500',
    ]);

    $bookings = $r->records('bookings');
    $old = $bookings->find($r->get('id'));
    $old ? $bookings->change($old['id'], $values) : $bookings->add($values);

    return Go::to('home', 'Booking saved');
});''') + P(f'{c("check()")} gives back only the fields you name. If something is wrong, the person sees the message next to the field, in their language. You write nothing for that.', f'تعيد {c("check()")} الحقول التي ذكرتها فقط. وإذا كان هناك خطأ تظهر الرسالة بجانب الحقل بلغة المستخدم، دون أن تكتب شيئًا.') + SHOT('app-form', 'The form with messages next to the fields', 'النموذج مع رسائل بجانب الحقول') +
  H('A button that deletes', 'زر للحذف') + FILE('app.php', "$app->action('delete'", '\n\n// A card') + P(f'The button itself is in the finished plugin: {c("button(…, action: &#39;delete&#39;, ask: &#39;Delete this booking?&#39;)")}.', f'الزر نفسه موجود في الإضافة الكاملة: {c("button(…, action: &#39;delete&#39;, ask: &#39;Delete this booking?&#39;)")}.') +
  H('A card on the dashboard', 'بطاقة في لوحة التحكم') + P(f'A card shows the most important things as soon as a person signs in. Name it in {c("vintidia.json")}:', f'تعرض البطاقة أهم المعلومات فور دخول المستخدم. اذكرها في {c("vintidia.json")}:') + CODE('vintidia.json', '''"cards": [
  { "key": "next", "title": { "en": "Next bookings", "ar": "الحجوزات القادمة" } }
]''') + FILE('app.php', '// A card', '\n\n// A new project') + P('Open the dashboard: the card is there. It shows at most 6 rows and 4 columns, and no forms.', 'افتح لوحة التحكم وستجد البطاقة. تعرض 6 صفوف و4 أعمدة كحد أقصى، وبدون نماذج.')),
 ('vintidia-data', ('Use Vintidia’s data', 'استخدم بيانات فينتيديا'), ('Read what is already in the system, after a person approves.', 'اقرأ ما هو موجود في النظام بعد موافقة شخص مسؤول.'),
  P(f'In lesson 3 you asked for {c("projects.view")}. Until someone approves, Vintidia refuses.', f'في الدرس 3 طلبت {c("projects.view")}. وترفض فينتيديا حتى يوافق شخص مسؤول.') + DO(('Open <b>Tools</b>, <b>Connected plugins</b>, then your plugin.', 'افتح <b>الأدوات</b> ثم <b>الإضافات المتصلة</b> ثم إضافتك.'), ('Read what it asks for and choose <b>Approve</b>.', 'اقرأ ما تطلبه ثم اختر <b>موافقة</b>.')) + SHOT('app-approve', 'The plugin asks to see projects', 'الإضافة تطلب عرض المشاريع') +
  H('Show the projects in your form', 'اعرض المشاريع في نموذجك') + CODE('app.php', '''$projects = array_column($r->vintidia('projects')->all(), 'name', 'id');

Field::choose('project', 'Project', $projects),      // in the form
'project' => 'number',                               // in check()''') + P(f'{c("vintidia()")} works like {c("records()")}: {c("all()")}, {c("find()")}, {c("add()")} and {c("change()")}. Each needs its own permission, for example {c("projects.create")}.', f'تعمل {c("vintidia()")} مثل {c("records()")}: {c("all()")} و{c("find()")} و{c("add()")} و{c("change()")}. ولكل منها صلاحية، مثل {c("projects.create")}.') +
  NOTE('Today only Projects offers its data. Customers, invoices and others follow when they are built.', 'اليوم تتيح المشاريع بياناتها فقط. ويأتي العملاء والفواتير وغيرها عند اكتمال بنائها.')),
 ('events', ('React to events', 'تفاعل مع الأحداث'), ('Vintidia tells your plugin when something happens.', 'تخبر فينتيديا إضافتك عندما يحدث شيء.'),
  P('This plans a first meeting for every new project:', 'هذا يحجز اجتماعًا أول لكل مشروع جديد:') + FILE('app.php', '// A new project in Vintidia', '\n\n$app->run') + P(f'Add {c("use Vintidia&#92;Event;")} at the top of the file.', f'أضف {c("use Vintidia&#92;Event;")} أعلى الملف.') +
  H('Try it', 'جرّبه') + DO(('Add a project in your test system.', 'أضف مشروعًا في نظام الاختبار.'), (f'The terminal shows {c("event project.created")}.', f'يظهر في الـ terminal {c("event project.created")}.'), ('Open your bookings: the meeting is there.', 'افتح الحجوزات: ستجد الاجتماع.')) + SHOT('app-event', 'The first meeting of the new project in the list', 'الاجتماع الأول للمشروع الجديد في القائمة') +
  IS((('Not running?', 'الإضافة لا تعمل؟'), ('Vintidia keeps the event for one day and sends it when you are back.', 'تحتفظ فينتيديا بالحدث يومًا واحدًا وترسله عند عودتك.')), (('Twice?', 'وصل مرتين؟'), (f'It can happen. {c("$e->id")} stays the same, so check it as above.', f'قد يحدث. يبقى {c("$e->id")} كما هو، فتحقق منه كما في المثال.')), (('All events', 'كل الأحداث'), (f'{c("project.created")}, {c("project.changed")}, {c("project.deleted")}', f'{c("project.created")} و{c("project.changed")} و{c("project.deleted")}')))),
 ('other-systems', ('Connect other systems', 'اربط أنظمة أخرى'), ('Your code runs on your side, so you can call delivery, payment or any other service.', 'الكود يعمل لديك، لذلك يمكنك الاتصال بالتوصيل أو الدفع أو أي خدمة أخرى.'),
  CODE('app.php', OUTSIDE) + P(f'Open it at {c("/apps/bookings/rate")}. To put it in the menu, add it to {c("vintidia.json")}.', f'افتحها من {c("/apps/bookings/rate")}. ولإظهارها في القائمة أضفها إلى {c("vintidia.json")}.') +
  H('Keys of other systems', 'مفاتيح الأنظمة الأخرى') + P(f'Keep them in {c(".env")}, never in the code:', f'احفظها في {c(".env")} وليس في الكود أبدًا:') + CODE('app.php', KEY) +
  DO(('Always set a time limit. Vintidia waits 10 seconds for your page.', 'حدد دائمًا مهلة زمنية. تنتظر فينتيديا صفحتك 10 ثوانٍ.'), ('Always plan for no answer: show a message, do not stop.', 'توقّع دائمًا عدم الرد: اعرض رسالة ولا تتوقف.'), ('Send out only the customer data that is really needed.', 'أرسل فقط بيانات العميل الضرورية فعلًا.'))),
 ('languages', ('Speak every language', 'تحدّث بكل لغة'), ('Each person uses Vintidia in their own language. Your plugin should too.', 'يستخدم كل شخص فينتيديا بلغته، وكذلك يجب أن تكون إضافتك.'),
  CODE('app.php', "$r->t('New booking', ar: 'حجز جديد', it: 'Nuova prenotazione')") + P(f'English comes first and is used when a language is missing. For the menu, write the languages in {c("vintidia.json")}, as in lesson 3.', f'الإنجليزية أولًا، وتُستخدم عند غياب لغة. أما القائمة فاكتب لغاتها في {c("vintidia.json")} كما في الدرس 3.') + SHOT('app-list', 'The list of bookings', 'قائمة الحجوزات') +
  P('Right to left works by itself, because Vintidia draws the page.', 'الاتجاه من اليمين إلى اليسار يعمل تلقائيًا لأن فينتيديا ترسم الصفحة.') + P(f'The complete plugin is ready to read: <a href="{{{{base}}}}assets/academy/bookings-plugin.zip" download>download bookings-plugin.zip</a>.', f'الإضافة الكاملة جاهزة للقراءة: <a href="{{{{base}}}}assets/academy/bookings-plugin.zip" download>نزّل bookings-plugin.zip</a>.')),
 ('test', ('Test it', 'اختبرها'), ('Tests run on your computer in a second, without a connection.', 'تعمل الاختبارات على جهازك في ثانية واحدة وبدون اتصال.'),
  FILE('tests/first.php') + CODE('Terminal', 'php vintidia test') + IS(((c('open()'), c('open()')), ('Opens a page.', 'يفتح صفحة.')), ((c('send()'), c('send()')), ('Sends a form or presses a button.', 'يرسل نموذجًا أو يضغط زرًا.')), ((c('card()'), c('card()')), ('Opens a dashboard card.', 'يفتح بطاقة لوحة التحكم.')), ((c('happens()'), c('happens()')), ('Sends an event.', 'يرسل حدثًا.')), ((c('records()'), c('records()')), ('What your plugin saved.', 'ما حفظته إضافتك.')), ((c('vintidia->give()'), c('vintidia->give()')), ('Pretend data of Vintidia, for example two projects.', 'بيانات تجريبية من فينتيديا، مثل مشروعين.'))) +
  H('Look for mistakes', 'ابحث عن الأخطاء') + CODE('Terminal', 'php vintidia check') + P(f'It compares {c("vintidia.json")} with {c("app.php")} and names what is missing.', f'يقارن {c("vintidia.json")} مع {c("app.php")} ويذكر ما ينقص.') + H('And by hand', 'وبنفسك') + DO(('Use every page in Arabic and on a phone.', 'استخدم كل صفحة بالعربية وعلى الهاتف.'), ('Send forms empty and with strange text.', 'أرسل النماذج فارغة وبنصوص غريبة.'), ('Stop the command: Vintidia must say clearly that the plugin is not available.', 'أوقف الأمر: يجب أن تقول فينتيديا بوضوح إن الإضافة غير متاحة.'))),
 ('publish', ('Put it online and send it', 'انشرها وأرسلها'), ('A finished plugin runs on your own server, all day.', 'تعمل الإضافة المكتملة على خادمك طوال اليوم.'),
  DO((f'Copy the folder to your server. It needs PHP 8.1, curl and an {c("https://")} address.', f'انسخ المجلد إلى خادمك. يحتاج إلى PHP 8.1 وcurl وعنوان {c("https://")}.'), (f'Only {c("app.php")} may be open to visitors. {c(".env")} must never be.', f'يجب أن يكون {c("app.php")} فقط متاحًا للزوار. ولا يُتاح {c(".env")} أبدًا.'), (f'In Vintidia, enter the address of {c("app.php")} as the <b>Live address</b> of your plugin.', f'في فينتيديا أدخل عنوان {c("app.php")} في حقل <b>العنوان الفعلي</b> للإضافة.'), (f'Stop {c("php vintidia dev")} and open the plugin again. It now comes from your server.', f'أوقف {c("php vintidia dev")} وافتح الإضافة مجددًا. ستعمل الآن من خادمك.')) +
  P('The SDK checks that every question really comes from Vintidia. Others get no answer.', 'يتحقق الـ SDK من أن كل طلب قادم فعلًا من فينتيديا، ولا يرد على غيرها.') + H('Send it to us', 'أرسلها إلينا') + DO(('Open <b>Tools</b>, <b>Connected plugins</b>, then your plugin.', 'افتح <b>الأدوات</b> ثم <b>الإضافات المتصلة</b> ثم إضافتك.'), ('Under <b>Review</b>, write what it does and why it needs each permission.', 'في قسم <b>المراجعة</b> اكتب ما تفعله الإضافة وسبب احتياجها لكل صلاحية.'), ('Choose <b>Send for review</b>.', 'اختر <b>إرسال للمراجعة</b>.')) + P('Our team tries it, then approves it or sends it back with a note. Until then only you and the Super admin can open it. If you ask for a new permission later, it needs a new review.', 'يجرّبها فريقنا ثم يوافق عليها أو يعيدها مع ملاحظة. وحتى ذلك الحين يمكنك أنت والمدير العام فقط فتحها. وإذا طلبت صلاحية جديدة لاحقًا تحتاج إلى مراجعة جديدة.') +
  H('What we look at', 'ما الذي نراجعه') + '<ul class="ck">' + ''.join(f'<li>{{{{i:check}}}}<span>{T(*x)}</span></li>' for x in (('It asks only for the permissions it needs', 'تطلب الصلاحيات التي تحتاجها فقط'), ('It works in Arabic and English, and on a phone', 'تعمل بالعربية والإنجليزية وعلى الهاتف'), ('It says what it does with customer data', 'توضح ما تفعله ببيانات العملاء'), ('It never asks for a Vintidia password', 'لا تطلب كلمة مرور فينتيديا أبدًا'), ('It answers quickly', 'ترد بسرعة'))) + '</ul>'),
]


def reference():
    """(path, meta, body) of developers/sdk/: everything on one page, to look things up"""
    pts = lambda *rows: '<dl class="pts">' + ''.join(f'<div><dt dir="ltr"><code>{a}</code></dt><dd>{T(*b)}</dd></div>' for a, b in rows) + '</dl>'
    S = [
     ('start', ('Start', 'البداية'), ('Start in five minutes', 'ابدأ في خمس دقائق'), DO((f'<a href="{ZIP}" download>Download the SDK</a> and unzip it.', f'<a href="{ZIP}" download>نزّل الـ SDK</a> وفك ضغطه.'), (f'In your test system: <b>Tools</b>, <b>Connected plugins</b>, <b>Add plugin</b>. Copy the three lines into {c(".env")}.', f'في نظام الاختبار: <b>الأدوات</b> ثم <b>الإضافات المتصلة</b> ثم <b>إضافة</b>. انسخ الأسطر الثلاثة إلى {c(".env")}.'), (f'Run {c("php vintidia dev")} and open the address it shows.', f'نفّذ {c("php vintidia dev")} وافتح العنوان الذي يظهر.')) +
      pts(('php vintidia dev', ('Connects to your test system. Save and reload to see a change', 'يتصل بنظام الاختبار. احفظ وأعد التحميل لترى التغيير')), ('php vintidia check', ('Looks for mistakes', 'يبحث عن الأخطاء')), ('php vintidia test', ('Runs the tests, without a connection', 'ينفّذ الاختبارات بدون اتصال'))) + P(f'You need PHP 8.1 with curl. No framework, no Composer, no database. No test system yet? <a href="{MAIL}">Ask for one</a>.', f'تحتاج إلى PHP 8.1 مع curl. بدون إطار عمل أو Composer أو قاعدة بيانات. ليس لديك نظام اختبار؟ <a href="{MAIL}">اطلبه</a>.')),
     ('json', ('vintidia.json', 'vintidia.json'), ('vintidia.json', 'vintidia.json'), FILE('vintidia.json') + pts(('name', ('A text, or one for each language', 'نص أو نص لكل لغة')), ('pages', (f'{c("key")}: small letters, digits and -. {c("home")} must exist. {c("menu")}: show in the side menu', f'{c("key")}: حروف صغيرة وأرقام و-. يجب أن توجد {c("home")}. {c("menu")}: الظهور في القائمة')), ('cards', (f'Cards on the dashboard, at most 5. {c("place")}: main or side', f'بطاقات لوحة التحكم، 5 كحد أقصى. {c("place")}: main أو side')), ('permissions', (f'Today: {c("projects.view")}, {c("projects.create")}, {c("projects.edit")}. A person must approve', f'اليوم: {c("projects.view")} و{c("projects.create")} و{c("projects.edit")}. تحتاج موافقة شخص مسؤول')), ('events', (f'{c("project.created")}, {c("project.changed")}, {c("project.deleted")}. They need {c("projects.view")}', f'{c("project.created")} و{c("project.changed")} و{c("project.deleted")}. وتحتاج {c("projects.view")}')))),
     ('app', ('App', 'App'), ('The plugin: App', 'الإضافة: App'), FILE('app.php', '// The list', '\n\n// The form') + pts(('page($key, fn)', ('A page. Must return Page::make(…)', 'صفحة. يجب أن تعيد Page::make(…)')), ('action($name, fn)', ('After a form or button. Returns Go', 'بعد نموذج أو زر. تعيد Go')), ('card($key, fn)', ('A card on the dashboard. Returns Page::make(…): 6 rows, 4 columns, no forms', 'بطاقة في لوحة التحكم. تعيد Page::make(…): 6 صفوف و4 أعمدة وبدون نماذج')), ('on($event, fn)', ('When something happens in Vintidia', 'عندما يحدث شيء في فينتيديا')), ('run()', ('The last line of app.php', 'آخر سطر في app.php')))),
     ('request', ('Request', 'Request'), ('What was asked: Request', 'الطلب: Request'), pts(("get('id')", ('A value from the form, the button or the address', 'قيمة من النموذج أو الزر أو العنوان')), ('check([…])', ('Checks the form and gives clean values', 'يتحقق من النموذج ويعيد قيمًا سليمة')), ('user(), userId()', ('Who is working', 'من يعمل الآن')), ('lang()', ('en, ar, it…', 'en أو ar أو it…')), ("t('Save', ar: 'حفظ')", ('A text in the person’s language', 'نص بلغة المستخدم')), ("records('bookings')", ('Your own records', 'سجلاتك الخاصة')), ("vintidia('projects')", ('Vintidia’s data, after approval', 'بيانات فينتيديا بعد الموافقة'))) +
      f'<h3>{T("Rules for check()", "قواعد check()")}</h3>' + pts(('required', ('Must be filled in', 'يجب تعبئته')), ('max:80', ('At most 80 characters', 'بحد أقصى 80 حرفًا')), ('number, date, time', ('A number, a day, a time', 'رقم أو تاريخ أو وقت')), ('email, phone', ('An email address, a phone number', 'بريد إلكتروني أو رقم هاتف')), ('in:new,done', ('One of these values', 'إحدى هذه القيم'))) + P(f'Join them with {c("&#124;")}: {c("required&#124;max:80")}.', f'اجمعها بـ {c("&#124;")}: {c("required&#124;max:80")}.')),
     ('records', ('Records', 'السجلات'), ('Records', 'السجلات'), pts(('all(where, sort, page, size)', (f'A list. {c("sort: &#39;-day&#39;")} is last first. 50 at a time, at most 200', f'قائمة. {c("sort: &#39;-day&#39;")} تعني الأحدث أولًا. 50 في المرة وبحد أقصى 200')), ('count(where)', ('How many', 'العدد')), ('find($id)', ('One, or null', 'سجل واحد أو null')), ('add([…])', ('Saves and gives it back with its id', 'يحفظ السجل ويعيده مع id')), ('change($id, […])', ('Changes only these values', 'يغيّر هذه القيم فقط')), ('delete($id)', ('Deletes it', 'يحذفه'))) + P(f'Names: small letters, digits and _. With {c("vintidia()")}, {c("where")}, {c("sort")} and {c("size")} are not available yet.', f'الأسماء: حروف صغيرة وأرقام و_. ولا تتوفر {c("where")} و{c("sort")} و{c("size")} مع {c("vintidia()")} بعد.')),
     ('page', ('Page', 'الصفحة'), ('The parts of a page: Page', 'أجزاء الصفحة: Page'), pts(('make($title, $text)', ('Starts the page', 'يبدأ الصفحة')), ('button($label, to:, action:, with:, ask:, kind:)', (f'{c("with")}: values to send. {c("ask")}: a question first. {c("kind")}: primary or danger', f'{c("with")}: قيم تُرسل. {c("ask")}: سؤال قبل التنفيذ. {c("kind")}: primary أو danger')), ('text(), heading()', ('Plain text, a title', 'نص عادي وعنوان')), ('notice($text, $kind)', ('info, success, warning or danger', 'info أو success أو warning أو danger')), ('stats([…])', ('Up to 8 large numbers', 'حتى 8 أرقام كبيرة')), ('details([…])', ('Names and values', 'أسماء وقيم')), ('table($columns, $rows, to:, empty:)', ('Up to 10 columns and 200 rows', 'حتى 10 أعمدة و200 صف')), ('form($action, $fields, submit:, values:)', ('Up to 40 fields', 'حتى 40 حقلًا'))) +
      f'<h3>{T("Fields", "الحقول")}</h3>' + pts(('text, area, number', ('Text, long text, number', 'نص ونص طويل ورقم')), ('email, phone, date, time', ('Their own keyboard or picker on a phone', 'لوحة مفاتيح أو منتقي مناسب على الهاتف')), ('choose($name, $label, $options)', ('A list to choose from', 'قائمة للاختيار')), ('check($name, $label)', ('Yes or no', 'نعم أو لا')), ('hidden($name, $value)', ('Sent but not shown. Check it again', 'يُرسل ولا يظهر. تحقق منه مرة أخرى')), ('->required() ->help() ->value()', ('After any field', 'بعد أي حقل')))),
     ('go', ('Go and Event', 'Go وEvent'), ('Go and Event', 'Go وEvent'), pts(("Go::to('home', 'Saved')", ('Opens a page of your plugin, with a message', 'يفتح صفحة من إضافتك مع رسالة')), ("Go::back('Saved')", ('Stays on the same page', 'يبقى في الصفحة نفسها')), ('$e->id', ('The event’s number. The same when it arrives twice', 'رقم الحدث. لا يتغير إذا وصل مرتين')), ('$e->name, $e->data', ('What happened, and to what', 'ما الذي حدث ولأي عنصر')), ('$e->records(), $e->vintidia()', ('As in Request', 'كما في Request')))),
     ('limits', ('Safety and limits', 'الأمان والحدود'), ('Safety and limits', 'الأمان والحدود'), '<ul class="ck">' + ''.join(f'<li>{{{{i:check}}}}<span>{T(*x)}</span></li>' for x in (('Your code never enters Vintidia, and Vintidia’s code never reaches you', 'لا يدخل كودك إلى فينتيديا، ولا يصل كود فينتيديا إليك'), ('Pages are plain data: no HTML, scripts or outside links', 'الصفحات بيانات فقط: بدون HTML أو scripts أو روابط خارجية'), ('A plugin sees only its own records and what a person approved', 'لا ترى الإضافة إلا سجلاتها وما وافق عليه شخص مسؤول'), ('Every question to your server is signed. The SDK checks it', 'كل طلب إلى خادمك موقّع، ويتحقق منه الـ SDK'))) + '</ul>' +
      pts(('10 s', ('Longest wait for a page', 'أقصى انتظار للصفحة')), ('1 MB', ('Largest page', 'أكبر حجم للصفحة')), ('600', ('Requests a minute', 'طلبًا في الدقيقة')), ('10,000', ('Records, in 20 lists, 32 KB each', 'سجل في 20 قائمة، 32 كيلوبايت لكل سجل')), ('1 day', ('An event waits for your plugin', 'مدة انتظار الحدث لإضافتك')))),
    ]
    toc = ''.join(f'<a href="#{i}">{T(*n)}</a>' for i, n, _, _ in S)
    body = ''.join(f'<section id="{i}"><h2>{T(*t)}</h2>{b}</section>' for i, _, t, b in S)
    return 'developers/sdk/', dict(title='[[Vintidia SDK reference | Vintidia Developers||دليل Vintidia SDK | مطورو فينتيديا]]', desc='[[Every command, page part, rule and limit of the Vintidia SDK.||كل أوامر Vintidia SDK وأجزاء الصفحة والقواعد والحدود.]]'), f'''<section class="band lh"><div class="wrap"><p><a href="{{{{home}}}}developers/">{T("Developers", "المطورون")}</a></p><h1>{T("SDK reference", "دليل الـ SDK")}</h1><p>{T("Every command, page part and limit on one page.", "كل الأوامر وأجزاء الصفحة والحدود في صفحة واحدة.")}</p><div class="acts"><a class="btn white" href="{ZIP}" download>{T("Download the SDK", "نزّل الـ SDK")}</a><a class="btn line" href="{{{{home}}}}academy/build/">{T("Learn step by step", "تعلّم خطوة بخطوة")}</a></div></div></section>
<div class="wrap docs sdk"><nav class="toc" aria-label="{T("On this page", "في هذه الصفحة")}">{toc}</nav><div class="doc">{body}</div></div>'''
