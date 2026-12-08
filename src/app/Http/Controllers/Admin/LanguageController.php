<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Support\Languages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;

/** System → Languages: add a language, translate it by hand, switch it on for everyone. */
class LanguageController extends Controller
{
    private function find(string $code): array
    {
        abort_unless(isset(Languages::added()[$code], Languages::CATALOGUE[$code]), 404);
        return Languages::added()[$code];
    }

    private function progress(string $code, array $keys): array
    {
        $n = count(array_intersect_key(Languages::texts($code), array_flip($keys)));
        return ['n' => $n, 'total' => count($keys), 'pct' => $keys ? (int) floor($n / count($keys) * 100) : 100];
    }

    public function index()
    {
        $keys = Languages::sourceKeys();
        $default = Languages::default();
        $rows = collect(array_keys(Languages::BUILTIN))->mapWithKeys(fn ($c) => [$c => ['code' => $c, 'builtin' => true, 'on' => Languages::isOn($c)]])
            ->merge(collect(Languages::added())->filter(fn ($x, $c) => isset(Languages::CATALOGUE[$c]))
                ->map(fn ($x, $c) => ['code' => $c, 'builtin' => false, 'on' => (bool) ($x['on'] ?? false)] + $this->progress($c, $keys)))
            ->map(fn ($x) => $x + ['default' => $x['code'] === $default])
            ->sortByDesc('default');
        return view('admin.languages', [
            'rows' => $rows, 'total' => count($keys),
            'choices' => collect(Languages::CATALOGUE)->except(array_keys(Languages::added()))->sortBy(fn ($n) => $n[1]),
        ]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['code' => ['required', Rule::in(array_keys(Languages::CATALOGUE))]]);
        $all = Languages::added();
        abort_if(isset($all[$d['code']]), 422);
        $all[$d['code']] = ['on' => false];
        Languages::save($all);
        AdminLog::add('Added language', Languages::englishName($d['code']));
        return redirect("/languages/{$d['code']}")->with('ok', __(':name added. Translate the texts, then switch it on.', ['name' => Languages::name($d['code'])]));
    }

    /** Switch on (everyone can choose it) or off (people using it go to the default language). Built-in languages too. */
    public function update(Request $r, string $code)
    {
        if (! isset(Languages::BUILTIN[$code])) $this->find($code);
        $on = $r->boolean('on');
        if (! $on && $code === Languages::default()) return back()->with('bad', __('The default language is always on. Make another language the default first.'));
        Languages::switch($code, $on);
        AdminLog::add($on ? 'Switched on language' : 'Switched off language', Languages::englishName($code));
        return back()->with('ok', $on ? __(':name switched on. Everyone can choose it now.', ['name' => Languages::name($code)]) : __(':name switched off.', ['name' => Languages::name($code)]));
    }

    /** The language used before sign-in, for new users and for anyone whose language is switched off. */
    public function makeDefault(string $code)
    {
        if (! isset(Languages::BUILTIN[$code])) $this->find($code);
        Languages::setDefault($code);
        AdminLog::add('Changed default language', Languages::englishName($code));
        return back()->with('ok', __(':name is now the default language.', ['name' => Languages::name($code)]));
    }

    public function destroy(string $code)
    {
        $this->find($code);
        if ($code === Languages::default()) return back()->with('bad', __('The default language cannot be removed. Make another language the default first.'));
        Languages::switch($code, false);
        $all = Languages::added();
        unset($all[$code]);
        Languages::save($all);
        File::delete([Languages::file($code), Languages::file($code).'.lock']);
        AdminLog::add('Removed language', Languages::englishName($code));
        return redirect('/languages')->with('ok', __('Language removed.'));
    }

    public function edit(Request $r, string $code)
    {
        $lang = $this->find($code);
        $keys = Languages::sourceKeys();
        $texts = Languages::texts($code);
        $show = $r->query('show') === 'all' ? 'all' : 'missing';
        $q = trim((string) $r->query('q', ''));
        $list = collect($keys)->filter(fn ($k) => $show === 'all' || ! isset($texts[$k]))
            ->filter(fn ($k) => $q === '' || mb_stripos($k, $q) !== false || mb_stripos($texts[$k] ?? '', $q) !== false)->values();
        $page = new \Illuminate\Pagination\LengthAwarePaginator($list->forPage($p = max(1, (int) $r->query('page', 1)), 40)->values(), $list->count(), 40, $p, ['path' => "/languages/$code", 'query' => array_filter(['show' => $show === 'all' ? 'all' : null, 'q' => $q ?: null])]);
        return view('admin.language', ['code' => $code, 'lang' => $lang, 'page' => $page, 'texts' => $texts, 'show' => $show, 'q' => $q,
            'rtl' => Languages::rtl($code)] + $this->progress($code, $keys));
    }

    /** Save the texts of one page of the editor; an empty box goes back to English. */
    public function saveTexts(Request $r, string $code)
    {
        $this->find($code);
        $d = $r->validate(['k' => ['required', 'array', 'max:200'], 'k.*' => ['required', 'string', Rule::in(Languages::sourceKeys())], 't' => ['array'], 't.*' => ['nullable', 'string', 'max:2000']]);
        $changes = []; $bad = [];
        foreach ($d['k'] as $i => $english) {
            $t = trim((string) ($d['t'][$i] ?? ''));
            if ($t !== '' && ! Languages::fits($english, $t)) { $bad["t.$i"] = __('Keep the words that start with a colon and the | parts exactly as in the English text.'); continue; }
            $changes[$english] = $t;
        }
        Languages::putTexts($code, $changes);
        if ($changes) AdminLog::add('Changed translations', Languages::englishName($code), count(array_filter($changes)).' texts');
        return $bad ? back()->withErrors($bad)->withInput() : back()->with('ok', __('Saved.'));
    }
}
