<?php

namespace App\Http\Controllers\Admin;

use App\Apps\Bridge;
use App\Apps\ConnectedPlugin;
use App\Apps\Page;
use App\Apps\PluginOffline;
use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Sdk\Guard;
use App\Sdk\Scopes;
use App\Support\Languages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Tools → Connected plugins, and the pages of those plugins. A developer sees only their own. */
class ConnectedPluginController extends Controller
{
    private function mine(Request $r, int $id): ConnectedPlugin { $a = ConnectedPlugin::findOrFail($id); abort_unless($a->canManage($r->user()), 404); return $a; }

    public function index(Request $r)
    {
        $u = $r->user(); abort_unless($u->isSuper() || $u->allows('apps.develop'), 403);
        return view('admin.plugins', ['rows' => ConnectedPlugin::when(! $u->isSuper(), fn ($q) => $q->where('owner_id', $u->id))->orderBy('name')->get()]);
    }

    public function store(Request $r)
    {
        $u = $r->user(); abort_unless($u->isSuper() || $u->allows('apps.develop'), 403);
        $name = trim($r->validate(['name' => ['required', 'string', 'max:60']])['name']);
        if (! $u->isSuper() && ConnectedPlugin::where('owner_id', $u->id)->count() >= 10) return back()->withErrors(['name' => __('You can have 10 plugins here. Delete one first.')]);
        $base = trim(Str::limit(Str::slug($name), 30, ''), '-'); $base = preg_match('/^[a-z]/', $base) ? $base : 'plugin'.($base ? "-$base" : '');
        for ($h = $base, $i = 2; ConnectedPlugin::where('handle', $h)->exists(); $i++) $h = "$base-$i";
        $a = new ConnectedPlugin(['name' => $name, 'handle' => $h, 'owner_id' => $u->id]);
        if ($u->isSuper()) $a->review = 'approved'; // nobody else has to approve it
        $secret = $a->newSecret(); $a->save();
        AdminLog::add('Added connected plugin', $a->name);
        return redirect("/plugins/{$a->id}")->with('secret', $secret);
    }

    public function show(Request $r, int $id)
    {
        $a = $this->mine($r, $id); $offered = Scopes::offered();
        return view('admin.plugin', ['a' => $a, 'offered' => $offered, 'cannot' => array_values(array_filter($a->waiting(), fn ($p) => ! $r->user()->can($p))), 'records' => DB::table('app_records')->where('app_id', $a->id)->count(),
            'events' => DB::table('app_messages')->where('app_id', $a->id)->where('kind', 'event')->count()]);
    }

    /** A person can only approve what they may do themselves. */
    public function approve(Request $r, int $id)
    {
        $a = $this->mine($r, $id); $ok = array_values(array_filter($a->wanted ?? [], fn ($p) => $r->user()->can($p)));
        $a->forceFill(['scopes' => $ok])->save();
        AdminLog::add('Approved permissions of connected plugin', $a->name, implode(', ', $ok));
        return back()->with('ok', __('Permissions approved.'));
    }

    public function update(Request $r, int $id)
    {
        $a = $this->mine($r, $id);
        $d = $r->validate(['enabled' => ['required', 'boolean'], 'url' => ['nullable', 'string', 'max:255', fn ($k, $v, $fail) => Guard::goodUrl($v) ?: $fail(__('Use a full public https:// address.'))]]);
        $a->forceFill(['enabled' => (bool) $d['enabled'], 'url' => $d['url'] ?? null])->save();
        AdminLog::add('Changed connected plugin', $a->name, $a->enabled ? 'on' : 'off');
        return back()->with('ok', __('Saved.'));
    }

    public function secret(Request $r, int $id)
    {
        $a = $this->mine($r, $id); $s = $a->newSecret(); $a->save();
        AdminLog::add('Changed secret of connected plugin', $a->name);
        return back()->with('secret', $s);
    }

    /** The developer says it is ready and explains it. */
    public function send(Request $r, int $id)
    {
        $a = $this->mine($r, $id);
        $d = $r->validate(['note' => ['required', 'string', 'min:20', 'max:2000']]);
        if (! $a->manifest) return back()->withErrors(['note' => __('Connect the plugin first.')])->withInput();
        if ($a->review === 'approved') return back();
        $a->forceFill(['review' => 'sent', 'review_note' => $d['note'], 'review_at' => now()])->save();
        AdminLog::add('Sent plugin for review', $a->name);
        return back()->with('ok', __('Sent. You see the answer on this page.'));
    }

    /** Only a Super admin: approve, or send back with the reason. */
    public function review(Request $r, int $id)
    {
        abort_unless($r->user()->isSuper(), 403);
        $a = ConnectedPlugin::findOrFail($id);
        $d = $r->validate(['answer' => ['required', 'in:approved,returned'], 'note' => ['required_if:answer,returned', 'nullable', 'string', 'max:2000']]);
        abort_unless($a->review === 'sent', 409);
        if ($d['answer'] === 'approved' && $a->waiting()) return back()->withErrors(['answer' => __('Approve its permissions first.')]);
        $a->forceFill(['review' => $d['answer'], 'review_note' => $d['note'] ?? null, 'review_at' => now()])->save();
        AdminLog::add($d['answer'] === 'approved' ? 'Approved plugin' : 'Returned plugin', $a->name);
        return back()->with('ok', __('Saved.'));
    }

    public function destroy(Request $r, int $id)
    {
        $a = $this->mine($r, $id); $a->delete(); AdminLog::add('Deleted connected plugin', $a->name);
        return redirect('/plugins')->with('ok', __('The plugin and its records were deleted.'));
    }

    /* ---------- the plugin's own pages ---------- */

    private function plugin(Request $r, string $handle): ConnectedPlugin
    {
        $a = ConnectedPlugin::where('handle', $handle)->firstOrFail(); abort_unless($a->canUse($r->user()), 404); return $a;
    }

    private function who(Request $r): array
    {
        $u = $r->user(); $l = app()->getLocale();
        return ['user' => ['id' => $u->id, 'name' => $u->name], 'lang' => $l, 'rtl' => Languages::rtl($l)];
    }

    public function page(Request $r, Bridge $bridge, string $handle, string $page)
    {
        $a = $this->plugin($r, $handle);
        try {
            $answer = $bridge->ask($a, 'page', ['page' => $page, 'query' => (object) array_filter($r->query(), 'is_scalar')] + $this->who($r));
            return view('admin.plugin-page', ['a' => $a, 'key' => $page, 'p' => Page::clean($answer, $a)]);
        } catch (PluginOffline $e) {
            return response()->view('admin.plugin-page', ['a' => $a->fresh(), 'key' => $page, 'p' => null, 'why' => $e->getMessage()], 503);
        }
    }

    /** One dashboard card, asked for by the browser after the dashboard is open. */
    public function card(Request $r, Bridge $bridge, string $handle, string $key)
    {
        $a = $this->plugin($r, $handle);
        abort_unless(collect($a->cards())->contains('key', $key), 404);
        try { $p = Page::clean($bridge->ask($a, 'card', ['card' => $key] + $this->who($r)), $a); } catch (PluginOffline $e) { return response()->view('admin.plugin-card-body', ['p' => null, 'why' => $e->getMessage()]); }
        return response()->view('admin.plugin-card-body', ['p' => $p]);
    }

    public function action(Request $r, Bridge $bridge, string $handle, string $page, string $action)
    {
        $a = $this->plugin($r, $handle);
        $input = collect($r->post())->except(['_token', '_method'])->filter(fn ($v, $k) => is_scalar($v) || $v === null)->take(60)->map(fn ($v) => $v === null ? '' : mb_substr((string) $v, 0, 5000))->all();
        $back = "/apps/{$a->handle}/$page".($r->getQueryString() ? '?'.$r->getQueryString() : '');
        try {
            $x = $bridge->ask($a, 'action', ['page' => $page, 'action' => $action, 'query' => (object) array_filter($r->query(), 'is_scalar'), 'input' => (object) $input] + $this->who($r));
        } catch (PluginOffline $e) {
            return redirect($back)->withErrors(['plugin' => $e->getMessage()])->withInput($input);
        }
        if (is_array($x['errors'] ?? null) && $x['errors']) return redirect($back)->withErrors(collect($x['errors'])->take(40)->mapWithKeys(fn ($t, $k) => [(string) $k => ConnectedPlugin::text($t, 200)])->all())->withInput($input);
        $to = redirect(Page::link($x['go'] ?? null, $a) ?? $back);
        return ($m = ConnectedPlugin::text($x['ok'] ?? '', 200)) !== '' ? $to->with('ok', $m) : $to;
    }
}
