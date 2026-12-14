<?php
/**
 * Vintidia SDK for PHP, version 1.1.0. Needs PHP 8.1 or newer with the curl extension, nothing else.
 *
 * Your plugin runs on your own computer or server. It sends Vintidia plain data ("show this table, this form") and
 * Vintidia draws the page. It can read only what an administrator approved. Guide: https://vintidia.com (Developers).
 */

namespace Vintidia;

const VERSION = '1.1.0';

/** Something the other side refused; the message says what to do. */
class Problem extends \RuntimeException { public function __construct(string $text, public readonly int $status = 0, public readonly array $details = []) { parent::__construct($text); } }

/** Thrown by check(): the form shows these messages next to its fields. */
class Invalid extends \RuntimeException { public function __construct(public readonly array $errors) { parent::__construct('The form has mistakes'); } }

/** Your plugin: pages, actions and events. */
class App
{
    private array $pages = []; private array $actions = []; private array $events = []; private array $cards = [];
    private static ?self $last = null;

    public function __construct(public readonly string $folder) { self::$last = $this; }

    /** A page: page('home', fn (Request $r) => Page::make('Bookings')…). Its menu entry is in vintidia.json. */
    public function page(string $key, callable $do): self { $this->pages[$key] = $do; return $this; }

    /** A card for the dashboard: card('open', fn (Request $r) => Page::make('')->stats([…])->table(…)). Its title is in vintidia.json. Shown: texts, numbers and the first 6 rows. */
    public function card(string $key, callable $do): self { $this->cards[$key] = $do; return $this; }

    /** What happens after a form or button: action('save', fn (Request $r) => Go::to('home', 'Saved')). */
    public function action(string $name, callable $do): self { $this->actions[$name] = $do; return $this; }

    /** Something happened in Vintidia: on('project.created', function (Event $e) { … }). */
    public function on(string $event, callable $do): self { $this->events[$event] = $do; return $this; }

    public static function last(): ?self { return self::$last; }

    /** Last line of app.php. On your own server it answers Vintidia; during "php vintidia dev" the SDK asks for the answers itself. */
    public function run(): void
    {
        if (PHP_SAPI === 'cli' || defined('VINTIDIA_TEST')) return;
        header('Content-Type: application/json');
        $body = (string) file_get_contents('php://input'); $time = (string) ($_SERVER['HTTP_X_VINTIDIA_TIME'] ?? ''); $sent = (string) ($_SERVER['HTTP_X_VINTIDIA_SIGNATURE'] ?? '');
        $secret = Env::get($this->folder, 'VINTIDIA_SECRET');
        if ($secret === '' || abs(time() - (int) $time) > 300 || ! hash_equals(hash_hmac('sha256', "$time.$body", $secret), $sent)) { http_response_code(401); echo '{"error":"bad signature"}'; return; }
        try { $answer = $this->answer(json_decode($body, true) ?: [], new System(Env::get($this->folder, 'VINTIDIA_URL'), $secret)); }
        catch (\Throwable $e) { error_log((string) $e); $answer = ['error' => 'The plugin failed']; } // no details for visitors
        echo json_encode($answer, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /** One question from Vintidia → the answer as plain data. */
    public function answer(array $q, Store $system): array
    {
        $kind = $q['kind'] ?? '';
        if ($kind === 'event') {
            if (isset($this->events[$q['event'] ?? ''])) ($this->events[$q['event']])(new Event($q, $system));
            return ['done' => true];
        }
        $r = new Request($q, $system);
        if ($kind === 'page') {
            if (! isset($this->pages[$q['page']])) throw new Problem("There is no page \"{$q['page']}\" in app.php.");
            $x = ($this->pages[$q['page']])($r);
            if (! $x instanceof Page) throw new Problem("The page \"{$q['page']}\" must return Page::make(…).");
            return $x->data();
        }
        if ($kind === 'card') {
            if (! isset($this->cards[$q['card']])) throw new Problem("There is no card \"{$q['card']}\" in app.php.");
            $x = ($this->cards[$q['card']])($r);
            if (! $x instanceof Page) throw new Problem("The card \"{$q['card']}\" must return Page::make(…).");
            return $x->data();
        }
        if ($kind === 'action') {
            if (! isset($this->actions[$q['action']])) throw new Problem("There is no action \"{$q['action']}\" in app.php.");
            try { $x = ($this->actions[$q['action']])($r); } catch (Invalid $e) { return ['errors' => $e->errors]; }
            return $x instanceof Go ? $x->data() : [];
        }
        throw new Problem("Unknown question \"$kind\". Is your SDK up to date?");
    }

    public function names(): array { return ['pages' => array_keys($this->pages), 'actions' => array_keys($this->actions), 'events' => array_keys($this->events), 'cards' => array_keys($this->cards)]; }
}

/** What both a page and an event can use. */
abstract class Context
{
    public function __construct(protected array $q, private Store $system) {}

    /** Your own saved records: $r->records('bookings')->add(['customer' => 'Mona']). No database, no migrations. */
    public function records(string $list): Records { return new Records($this->system, $list); }

    /** Vintidia's data, only what was approved: $r->vintidia('projects')->all(). */
    public function vintidia(string $what): Records { return new Records($this->system, $what, true); }
}

/** Someone opened a page or pressed a button. */
class Request extends Context
{
    /** The value sent with a form or a button, or in the address (edit?id=5). */
    public function get(string $name, mixed $else = null): mixed { $v = $this->q['input'][$name] ?? $this->q['query'][$name] ?? null; return $v === null || $v === '' ? $else : $v; }

    public function user(): string { return (string) ($this->q['user']['name'] ?? ''); }
    public function userId(): int { return (int) ($this->q['user']['id'] ?? 0); }

    /** "en", "ar", "it"… */
    public function lang(): string { return (string) ($this->q['lang'] ?? 'en'); }

    /** A text in the person's language: $r->t('Save', ar: 'حفظ', it: 'Salva'). */
    public function t(string $en, string ...$other): string { return $other[$this->lang()] ?? $en; }

    /**
     * Checks what was typed and gives back clean values. Mistakes go back to the form by themselves.
     * $r->check(['customer' => 'required|max:80', 'day' => 'required|date', 'phone' => 'phone'])
     */
    public function check(array $rules): array
    {
        $ok = []; $bad = []; $t = fn (...$x) => $this->t(...$x);
        foreach ($rules as $name => $all) {
            $v = trim((string) ($this->q['input'][$name] ?? '')); $rs = explode('|', $all);
            if ($v === '') { if (in_array('required', $rs, true)) $bad[$name] = $t('This field is required.', ar: 'هذا الحقل مطلوب.', it: 'Campo obbligatorio.'); $ok[$name] = ''; continue; }
            foreach ($rs as $one) {
                [$rule, $with] = explode(':', $one, 2) + [1 => ''];
                $wrong = match ($rule) {
                    'required' => null,
                    'max' => mb_strlen($v) > (int) $with ? $t("At most $with characters.", ar: "بحد أقصى $with حرفًا.", it: "Massimo $with caratteri.") : null,
                    'number' => is_numeric($v) ? null : $t('Enter a number.', ar: 'أدخل رقمًا.', it: 'Inserisci un numero.'),
                    'date' => ($d = \DateTime::createFromFormat('!Y-m-d', $v)) && $d->format('Y-m-d') === $v ? null : $t('Enter a date.', ar: 'أدخل تاريخًا.', it: 'Inserisci una data.'),
                    'time' => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v) ? null : $t('Enter a time.', ar: 'أدخل وقتًا.', it: 'Inserisci un orario.'),
                    'email' => filter_var($v, FILTER_VALIDATE_EMAIL) ? null : $t('Enter an email address.', ar: 'أدخل بريدًا إلكترونيًا.', it: 'Inserisci un indirizzo email.'),
                    'phone' => preg_match('/^\+?[0-9 ()-]{7,20}$/', $v) ? null : $t('Enter a phone number.', ar: 'أدخل رقم هاتف.', it: 'Inserisci un numero di telefono.'),
                    'in' => in_array($v, explode(',', $with), true) ? null : $t('Choose from the list.', ar: 'اختر من القائمة.', it: 'Scegli dall’elenco.'),
                    default => throw new Problem("Unknown rule \"$rule\" for \"$name\"."),
                };
                if ($wrong) { $bad[$name] = $wrong; break; }
            }
            $ok[$name] = $v;
        }
        if ($bad) throw new Invalid($bad);
        return $ok;
    }
}

/** Something that happened in Vintidia. The same event can arrive twice: $e->id stays the same. */
class Event extends Context
{
    public readonly string $id; public readonly string $name; public readonly array $data;
    public function __construct(array $q, Store $system) { parent::__construct($q, $system); $this->id = (string) ($q['id'] ?? ''); $this->name = (string) ($q['event'] ?? ''); $this->data = (array) ($q['data'] ?? []); }
}

/** Where to go after an action. */
class Go
{
    private function __construct(private array $d) {}
    /** Go::to('home', 'Booking saved') or Go::to('edit?id=5'). */
    public static function to(string $page, string $message = ''): self { return new self(['go' => $page, 'ok' => $message]); }
    /** Stay on the same page. */
    public static function back(string $message = ''): self { return new self(['ok' => $message]); }
    public function data(): array { return $this->d; }
}

/** A page made of ready parts. Vintidia draws them in its own design, in every language and on the phone. */
class Page
{
    private array $d;
    private function __construct(string $title, string $text) { $this->d = ['title' => $title, 'text' => $text, 'buttons' => [], 'blocks' => []]; }
    public static function make(string $title, string $text = ''): self { return new self($title, $text); }
    public function data(): array { return $this->d; }

    /** A button at the top. Opens a page (to: 'new') or runs an action (action: 'delete', with: ['id' => 5], ask: 'Delete it?'). */
    public function button(string $label, string $to = '', string $action = '', array $with = [], string $ask = '', string $kind = ''): self { $this->d['buttons'][] = compact('label', 'to', 'action', 'with', 'ask', 'kind'); return $this; }
    public function text(string $text): self { return $this->add('text', compact('text')); }
    public function heading(string $text): self { return $this->add('heading', compact('text')); }
    /** kind: info, success, warning or danger. */
    public function notice(string $text, string $kind = 'info'): self { return $this->add('notice', compact('text', 'kind')); }
    /** Large numbers: stats(['Today' => 5, 'This week' => 21]). */
    public function stats(array $items): self { return $this->add('stats', ['items' => self::pairs($items)]); }
    /** Names and values of one thing: details(['Customer' => 'Mona', 'Day' => '2027-01-10']). */
    public function details(array $items): self { return $this->add('details', ['items' => self::pairs($items)]); }
    /** table(['customer' => 'Customer', 'day' => 'Day'], $rows, to: 'edit?id={id}', empty: 'No bookings yet'). */
    public function table(array $columns, iterable $rows, string $to = '', string $empty = '', string $help = ''): self
    {
        $cols = []; foreach ($columns as $key => $label) $cols[] = compact('key', 'label');
        $out = []; foreach ($rows as $r) { $r = (array) $r; $out[] = ['cells' => array_intersect_key($r, $columns), 'to' => $to === '' ? '' : preg_replace_callback('/\{(\w+)\}/', fn ($m) => rawurlencode((string) ($r[$m[1]] ?? '')), $to)]; }
        return $this->add('table', ['columns' => $cols, 'rows' => $out] + ($empty !== '' ? ['empty' => ['title' => $empty, 'text' => $help]] : []));
    }
    /** form('save', [Field::text('customer', 'Customer')->required()], submit: 'Save', values: $booking). */
    public function form(string $action, array $fields, string $submit = 'Save', array $values = []): self
    {
        return $this->add('form', ['action' => $action, 'submit' => $submit, 'fields' => array_map(fn (Field $f) => $f->data($values), $fields)]);
    }
    private function add(string $type, array $x): self { $this->d['blocks'][] = ['type' => $type] + $x; return $this; }
    private static function pairs(array $items): array { $o = []; foreach ($items as $label => $value) $o[] = ['label' => (string) $label, 'value' => (string) $value]; return $o; }
}

/** One field of a form. */
class Field
{
    private function __construct(private array $d) {}
    private static function make(string $kind, string $name, string $label): self { return new self(compact('kind', 'name', 'label')); }
    public static function text(string $name, string $label): self { return self::make('text', $name, $label); }
    public static function area(string $name, string $label): self { return self::make('textarea', $name, $label); }
    public static function number(string $name, string $label): self { return self::make('number', $name, $label); }
    public static function email(string $name, string $label): self { return self::make('email', $name, $label); }
    public static function phone(string $name, string $label): self { return self::make('phone', $name, $label); }
    public static function date(string $name, string $label): self { return self::make('date', $name, $label); }
    public static function time(string $name, string $label): self { return self::make('time', $name, $label); }
    public static function check(string $name, string $label): self { return self::make('checkbox', $name, $label); }
    /** choose('status', 'Status', ['new' => 'New', 'done' => 'Done']) */
    public static function choose(string $name, string $label, array $options): self { $f = self::make('select', $name, $label); $f->d['options'] = $options; return $f; }
    /** Sent with the form but not shown; a person can still change it, so check it again. */
    public static function hidden(string $name, string|int $value): self { $f = self::make('hidden', $name, $name); $f->d['value'] = $value; return $f; }
    public function required(): self { $this->d['required'] = true; return $this; }
    public function help(string $text): self { $this->d['help'] = $text; return $this; }
    public function value(string|int|float $v): self { $this->d['value'] = $v; return $this; }
    public function data(array $values): array { return $this->d + ['value' => $values[$this->d['name']] ?? '']; }
}

/** A list of records: your own, or Vintidia's. */
class Records
{
    public function __construct(private Store $system, private string $list, private bool $core = false) {}
    /** all(where: ['day' => '2027-01-10'], sort: '-day', page: 1, size: 50). "-" = last first. */
    public function all(array $where = [], string $sort = '', int $page = 1, int $size = 50): array { return $this->system->ask('GET', $this->path(), $this->core ? ['page' => $page] : array_filter(compact('where', 'sort', 'page', 'size')))['data'] ?? []; }
    public function count(array $where = []): int { return (int) ($this->system->ask('GET', $this->path(), $this->core ? [] : array_filter(['where' => $where, 'size' => 1]))['total'] ?? 0); }
    /** One record, or null when it does not exist. */
    public function find(int|string|null $id): ?array { if (! ctype_digit((string) $id)) return null; try { return $this->system->ask('GET', $this->path().'/'.$id)['data'] ?? null; } catch (Problem $e) { if ($e->status === 404) return null; throw $e; } }
    public function add(array $values): array { return $this->system->ask('POST', $this->path(), [], $values)['data']; }
    /** Changes only the values you give. */
    public function change(int|string $id, array $values): array { return $this->system->ask('PATCH', $this->path().'/'.(int) $id, [], $values)['data']; }
    public function delete(int|string $id): void { $this->system->ask('DELETE', $this->path().'/'.(int) $id); }
    private function path(): string { return ($this->core ? '/api/v1/' : '/api/plugin/data/').$this->list; }
}

/** Answers questions about records: the real system, or the pretend one in tests. */
interface Store { public function ask(string $method, string $path, array $query = [], ?array $body = null): array; }

/** The Vintidia system your plugin is connected to. */
class System implements Store
{
    public function __construct(private string $url, private string $secret) { $this->url = rtrim($url, '/'); }

    public function ask(string $method, string $path, array $query = [], ?array $body = null, int $wait = 20): array
    {
        if (! function_exists('curl_init')) throw new Problem('PHP needs the curl extension. Switch it on in php.ini.');
        if (! preg_match('#^https://|^http://(localhost|127\.0\.0\.1)(:\d+)?$#', $this->url)) throw new Problem('VINTIDIA_URL in .env must start with https://');
        $c = curl_init($this->url.$path.($query ? '?'.http_build_query($query) : ''));
        curl_setopt_array($c, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $wait, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer '.$this->secret, 'Accept: application/json', 'Content-Type: application/json', 'User-Agent: Vintidia-SDK-PHP/'.VERSION]]);
        if ($body !== null) curl_setopt($c, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
        $text = curl_exec($c); $status = (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE); $why = curl_error($c);
        if ($text === false || $status === 0) throw new Problem("No connection to {$this->url}. $why", 0);
        $d = json_decode((string) $text, true);
        if ($status >= 200 && $status < 300) return is_array($d) ? $d : [];
        $d = is_array($d) ? $d : [];
        throw new Problem(match ($d['error'] ?? '') {
            'bad_secret', 'bad_key' => 'Vintidia does not know this secret. Copy the three lines again from Tools → Connected plugins.',
            'not_allowed' => "\"$method $path\" is not allowed. Add the permission to vintidia.json and approve it in Vintidia.",
            'bad_record' => 'A record needs 1 to 60 values and at most 32 KB.', 'bad_name' => 'The name "'.($d['name'] ?? '').'" is not possible. Use small letters, digits and _.',
            'full' => 'Your plugin has reached the limit of 10,000 records.', 'too_many_lists' => 'Your plugin has reached the limit of 20 lists.',
            'invalid' => 'Vintidia refused the values: '.json_encode($d['fields'] ?? [], JSON_UNESCAPED_UNICODE), 'too_many_requests' => 'Too many requests. Wait a minute.',
            default => "Vintidia answered with code $status for $method $path.",
        }, $status, $d);
    }
}

/** Reads .env: address, name and secret. On a server, real environment variables win. */
class Env
{
    public static function get(string $folder, string $key): string
    {
        if (($v = getenv($key)) !== false && $v !== '') return $v;
        foreach (is_file("$folder/.env") ? file("$folder/.env", FILE_IGNORE_NEW_LINES) : [] as $l) if (preg_match('/^\s*'.$key.'\s*=\s*(.*?)\s*$/', $l, $m)) return trim($m[1], '"\'');
        return '';
    }
}
