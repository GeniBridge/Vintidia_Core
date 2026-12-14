<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Perms;
use App\Http\Controllers\Controller;
use App\Http\Controllers\HookController;
use App\Models\AdminLog;
use App\Modules\Modules;
use App\Sdk\ApiException;
use App\Sdk\ApiKey;
use App\Sdk\Call;
use App\Sdk\Client;
use App\Sdk\Connection;
use App\Sdk\Guard;
use App\Sdk\Spec;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Tools → Connections (only Super admin): other systems that plugins talk to, and API keys. Secrets are never shown again. */
class ConnectionController extends Controller
{
    public function __construct(private Modules $modules) {}

    public function index()
    {
        $rows = collect($this->modules->all())->filter(fn ($m) => $this->modules->enabled($m->name))->flatMap(fn ($m) => collect(Spec::of($m))->map(fn ($s) => ['s' => $s, 'm' => $m, 'c' => Connection::for($s)])->values());
        return view('admin.connections', ['rows' => $rows, 'keys' => ApiKey::orderByRaw('revoked_at is not null')->latest('id')->get()]);
    }

    /** @return array{0: Spec, 1: Connection} */
    private function find(string $plugin, string $key): array
    {
        abort_unless($this->modules->enabled($plugin) && ($s = Spec::find($plugin, $key)), 404);
        return [$s, Connection::for($s)];
    }

    public function edit(string $plugin, string $key)
    {
        [$s, $c] = $this->find($plugin, $key);
        return view('admin.connection', ['s' => $s, 'c' => $c, 'm' => $this->modules->get($plugin), 'calls' => Call::where(['plugin' => $plugin, 'key' => $key])->latest('id')->take(15)->get()]);
    }

    public function update(Request $r, string $plugin, string $key)
    {
        [$s, $c] = $this->find($plugin, $key);
        $modes = array_diff($s->modes(), ['practice']);
        $rules = ['mode' => ['required', Rule::in($s->modes())], 'enabled' => ['required', 'boolean']];
        foreach ($modes as $mode) {
            foreach (array_keys($s->secrets()) as $k) $rules["v.$mode.$k"] = ['nullable', 'string', 'max:2000', 'not_regex:/[\r\n]/'];
            if ($s->urlEditable) $rules["v.$mode.url"] = ['nullable', 'string', 'max:255', fn ($a, $v, $fail) => Guard::goodUrl($v) ?: $fail(__('Use a full public https:// address.'))];
        }
        $d = $r->validate($rules);
        $all = $c->secrets ?? [];
        foreach ($modes as $mode) foreach ([...array_keys($s->secrets()), ...($s->urlEditable ? ['url'] : [])] as $k) if (($v = $d['v'][$mode][$k] ?? null) !== null) $all[$mode][$k] = trim($v); // empty: keep what is stored
        $c->fill(['secrets' => $all, 'mode' => $d['mode'], 'enabled' => (bool) $d['enabled']]);
        if ($c->enabled && $s->callsOut() && ! $c->complete($s)) return back()->withErrors(['enabled' => __('Fill in every field of the chosen mode before switching on.')])->withInput($r->only('mode', 'enabled'));
        if ($s->webhook && ! $c->webhook_secret) $c->webhook_secret = Str::random(48);
        $c->save();
        AdminLog::add('Changed connection', $s->title, $c->mode.', '.($c->enabled ? 'on' : 'off'));
        return back()->with('ok', __('Saved.'));
    }

    public function test(string $plugin, string $key)
    {
        [$s, $c] = $this->find($plugin, $key);
        if (! $s->check || ! $c->exists || ! $c->complete($s)) return back()->withErrors(['test' => __('Save the settings first.')]);
        try {
            $reply = (new Client($s, $c))->get($s->check);
            return $reply->ok() ? back()->with('ok', __('The connection works.')) : back()->withErrors(['test' => __('The other system answered with code :code.', ['code' => $reply->status])]);
        } catch (ApiException $e) {
            return back()->withErrors(['test' => $e->getMessage()]);
        }
    }

    /** A new webhook secret, or the one the other system gives. Shown once. */
    public function newSecret(Request $r, string $plugin, string $key)
    {
        [$s, $c] = $this->find($plugin, $key);
        abort_unless($s->webhook, 404);
        $d = $r->validate(['own' => ['nullable', 'string', 'min:12', 'max:500', 'not_regex:/\s/']]);
        $new = $d['own'] ?? Str::random(48);
        $c->forceFill(['webhook_secret' => $new])->save();
        AdminLog::add('Changed webhook secret', $s->title);
        return back()->with('ok', __('Saved.'))->with(isset($d['own']) ? [] : ['secret' => $new]);
    }

    /** Developer mode: signs a made-up event like the other system would, and gives it to the plugin. */
    public function sendEvent(Request $r, string $plugin, string $key)
    {
        [$s, $c] = $this->find($plugin, $key);
        abort_unless($s->webhook, 404);
        $body = (string) $r->validate(['body' => ['required', 'json', 'max:100000']])['body'];
        if (! $c->enabled || ! $c->webhook_secret) return back()->withErrors(['event' => __('Switch the connection on first.')])->withInput();
        $w = $s->webhook;
        $sign = $w['type'] === 'token' ? $c->webhook_secret : $w['prefix'].($w['format'] === 'hex' ? hash_hmac($w['algo'], $body, $c->webhook_secret) : base64_encode(hash_hmac($w['algo'], $body, $c->webhook_secret, true)));
        $x = Request::create("/hooks/$plugin/$key", 'POST', server: ['CONTENT_TYPE' => 'application/json'], content: $body);
        $x->headers->set($w['header'], $sign);
        if ($w['id_header']) $x->headers->set($w['id_header'], 'practice-'.Str::random(12));
        $a = app(HookController::class)($x, $this->modules, $plugin, $key);
        return $a->getStatusCode() === 200 ? back()->withInput()->with('ok', __('The plugin handled the event.')) : back()->withInput()->withErrors(['event' => __('The plugin could not handle the event. See Tools → Developer for the error.')]);
    }

    public function createKey() { return view('admin.api-key', ['groups' => $this->scopes()]); }

    /** Only permissions that plugins really offer through the API. */
    private function scopes(): array
    {
        $used = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($x) => str_starts_with($x->uri(), 'api/v1/'))->flatMap(fn ($x) => $x->gatherMiddleware())
            ->filter(fn ($m) => is_string($m) && str_starts_with($m, 'scope:'))->flatMap(fn ($m) => explode(',', substr($m, 6)))->unique()->all();
        $out = [];
        foreach (Perms::groups() as $rows) foreach ($rows as $row => $perms) if ($p = array_intersect_key($perms, array_flip($used))) $out[$row] = $p;
        return $out;
    }

    public function storeKey(Request $r)
    {
        $d = $r->validate(['name' => ['required', 'string', 'max:80'], 'scopes' => ['required', 'array', 'min:1'], 'scopes.*' => ['string', Rule::in(collect($this->scopes())->flatMap(fn ($p) => array_keys($p))->all())], 'days' => ['required', Rule::in(['30', '90', '365', '0'])]]);
        [$k, $plain] = ApiKey::make($d['name'], $d['scopes'], $d['days'] === '0' ? null : now()->addDays((int) $d['days']), $r->user()->id);
        AdminLog::add('Added API key', $k->name, implode(', ', $k->scopes));
        return redirect('/connections')->with('key', $plain);
    }

    public function revokeKey(int $id)
    {
        $k = ApiKey::findOrFail($id);
        if (! $k->revoked_at) { $k->forceFill(['revoked_at' => now()])->save(); AdminLog::add('Removed API key', $k->name); }
        return redirect('/connections')->with('ok', __('The key no longer works.'));
    }
}
