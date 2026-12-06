<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Country;
use App\Models\Project;
use App\Models\ProjectCountry;
use App\Support\Markets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Countries and projects, with tax, payment methods and company details (own values or inherited). */
class MarketController extends Controller
{
    /** Validates and fills the three parts the user may change. @return string[] changed parts */
    private function parts(Request $r, Model $row, bool $default, array $allowed): array
    {
        $s = ['nullable', 'string', 'max:255'];
        $done = [];
        foreach (Markets::PARTS as $p => $label) {
            if (! in_array($p, $allowed, true)) continue;
            $inherit = ! $default && $r->boolean("{$p}_inherit");
            $row->{"{$p}_inherit"} = $inherit;
            $row->$p ??= [];
            if (! $inherit) {
                $rules = match ($p) {
                    'taxes' => ['taxes' => ['nullable', 'array', 'max:20'], 'taxes.*.name' => ['required', 'string', 'max:60'], 'taxes.*.rate' => ['required', 'regex:/^\d{1,3}(\.\d{1,3})?$/', 'numeric', 'max:100'], 'taxes.*.mode' => ['required', Rule::in(['added', 'included'])], 'taxes.*.note' => $s],
                    'payments' => ['payments' => ['nullable', 'array', 'max:30'], 'payments.*.method' => ['required', Rule::in(array_keys(Markets::METHODS))], 'payments.*.name' => ['required', 'string', 'max:60'], 'payments.*.name_ar' => ['nullable', 'string', 'max:60'], 'payments.*.note' => $s, 'payments.*.on' => ['nullable', 'boolean']],
                    'company' => ['company.nameEn' => [$default ? 'required' : 'nullable', 'string', 'max:255'], 'company.nameAr' => [$default ? 'required' : 'nullable', 'string', 'max:255'], 'company.commercialRegistration' => $s, 'company.taxRegistration' => $s, 'company.issuedCapital.en' => $s, 'company.issuedCapital.ar' => $s, 'company.registeredOffice.en' => $s, 'company.registeredOffice.ar' => $s, 'company.email' => [$default ? 'required' : 'nullable', 'email', 'max:160'], 'company.phone' => ['nullable', 'string', 'max:40', 'regex:/^[+0-9 ()-]+$/']],
                };
                $d = $r->validate($rules, ['taxes.*.rate.regex' => __('Write the rate as a number, for example 14 or 4.5.'), 'taxes.*.name.required' => __('Each tax needs a name.'), 'payments.*.name.required' => __('Each payment method needs a name.')], ['company.nameEn' => __('legal name (English)'), 'company.nameAr' => __('legal name (Arabic)'), 'company.email' => __('email'), 'company.phone' => __('phone'), 'taxes.*.rate' => __('rate')]);
                $row->$p = match ($p) {
                    'taxes' => array_values(array_map(fn ($x) => ['name' => $x['name'], 'rate' => (string) $x['rate'], 'mode' => $x['mode'], 'note' => $x['note'] ?? ''], $d['taxes'] ?? [])),
                    'payments' => array_values(array_map(fn ($x) => ['method' => $x['method'], 'name' => $x['name'], 'name_ar' => $x['name_ar'] ?? '', 'note' => $x['note'] ?? '', 'on' => (bool) ($x['on'] ?? false)], $d['payments'] ?? [])),
                    'company' => array_map(fn ($v) => is_array($v) ? array_map(fn ($y) => (string) $y, $v) : (string) $v, array_replace_recursive(Markets::COMPANY, $d['company'] ?? [])),
                };
            }
            if ($row->isDirty([$p, "{$p}_inherit"])) $done[] = strtolower($label).($inherit ? ' (inherited)' : '');
        }
        return $done;
    }

    private function allowed(Request $r): array { return array_keys(array_filter(Markets::PERMS, fn ($perm) => $r->user()->can($perm))); }

    /* ---------- countries ---------- */

    public function countries() { return view('admin.countries', ['rows' => Country::withCount('projects')->orderByDesc('is_default')->orderBy('sort')->get()]); }

    public function createCountry() { return $this->countryForm(new Country(['is_active' => true, 'languages' => [], 'name' => [], 'taxes' => [], 'payments' => [], 'company' => [], 'taxes_inherit' => true, 'payments_inherit' => true, 'company_inherit' => true])); }

    public function editCountry(int $id) { return $this->countryForm(Country::findOrFail($id)); }

    private function countryForm(Country $c) { return view('admin.country', ['c' => $c, 'default' => Country::fallback(), 'used' => Country::pluck('code')->all()]); }

    public function storeCountry(Request $r) { return $this->saveCountry($r, new Country); }

    public function updateCountry(Request $r, int $id) { return $this->saveCountry($r, Country::findOrFail($id)); }

    private function saveCountry(Request $r, Country $c)
    {
        $new = ! $c->exists;
        $def = (bool) $c->is_default;
        $changed = [];
        if ($new || $r->user()->can('countries.edit')) {
            $d = $r->validate([
                'code' => $new ? ['required', Rule::in(array_keys(Markets::countries())), Rule::unique('countries')] : ['prohibited'], 'name.ar' => ['nullable', 'string', 'max:80'], 'name.it' => ['nullable', 'string', 'max:80'],
                'currency' => ['nullable', Rule::in(Markets::currencies())], 'timezone' => ['nullable', 'timezone:all'], 'languages' => ['nullable', 'array'], 'languages.*' => [Rule::in(['en', 'ar', 'it'])], 'notes' => ['nullable', 'string', 'max:2000'],
            ], ['code.unique' => __('This country is already in the list.')]);
            $code = $new ? $d['code'] : $c->code;
            if ($new) $c->fill(['code' => $code, 'sort' => (int) Country::max('sort') + 1, 'taxes' => [], 'payments' => [], 'company' => []]);
            if (! $def) $c->name = ['en' => Markets::countries()[$code] ?? $code, 'ar' => ($d['name']['ar'] ?? '') ?: \Locale::getDisplayRegion("-$code", 'ar'), 'it' => ($d['name']['it'] ?? '') ?: \Locale::getDisplayRegion("-$code", 'it')];
            $c->fill(['currency' => $d['currency'] ?? null, 'timezone' => $d['timezone'] ?? null, 'languages' => $d['languages'] ?? [], 'notes' => $d['notes'] ?? null, 'is_active' => $def || $r->boolean('is_active')]);
            if ($c->isDirty()) $changed[] = 'general';
        }
        array_push($changed, ...$this->parts($r, $c, $def, $this->allowed($r)));
        $c->save();
        AdminLog::add($new ? 'Added country' : 'Changed country', $c->name['en'] ?? $c->code, implode(', ', $changed));
        return redirect("/countries/{$c->id}")->with('ok', $new ? __('Country added.') : __('Saved.'));
    }

    public function destroyCountry(int $id)
    {
        $c = Country::withCount('projects')->findOrFail($id);
        if ($c->is_default) return back()->with('bad', __('The default profile cannot be deleted.'));
        if ($c->projects_count) return back()->with('bad', __('Projects use this country. Remove it from them first, or switch it off.'));
        AdminLog::add('Deleted country', $c->name['en'] ?? $c->code);
        $c->delete();
        return redirect('/countries')->with('ok', __('Country deleted.'));
    }

    /* ---------- projects ---------- */

    public function projects() { return view('admin.projects', ['rows' => Project::with(['countries.country'])->orderBy('sort')->get()]); }

    public function createProject() { return view('admin.project', ['p' => new Project(['status' => 'planned']), 'free' => collect()]); }

    public function editProject(int $id)
    {
        $p = Project::with(['countries.country'])->findOrFail($id);
        return view('admin.project', ['p' => $p, 'free' => Country::where('is_default', false)->whereNotIn('id', $p->countries->pluck('country_id'))->orderBy('sort')->get()]);
    }

    public function storeProject(Request $r) { return $this->saveProject($r, new Project(['sort' => (int) Project::max('sort') + 1])); }

    public function updateProject(Request $r, int $id) { return $this->saveProject($r, Project::findOrFail($id)); }

    private function saveProject(Request $r, Project $p)
    {
        $new = ! $p->exists;
        $d = $r->validate(['name' => ['required', 'string', 'max:80'], 'slug' => ['required', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('projects')->ignore($p->id)], 'division' => ['nullable', 'string', 'max:60'], 'status' => ['required', Rule::in(array_keys(Project::STATUS))], 'url' => ['nullable', 'url:https', 'max:255'], 'description' => ['nullable', 'string', 'max:1000']]);
        $p->fill(['division' => $d['division'] ?? '', 'url' => $d['url'] ?? ''] + $d)->save();
        AdminLog::add($new ? 'Added project' : 'Changed project', $p->name);
        return redirect("/projects/{$p->id}")->with('ok', $new ? __('Project added. Now add its countries.') : __('Saved.'));
    }

    public function destroyProject(int $id)
    {
        $p = Project::findOrFail($id);
        AdminLog::add('Deleted project', $p->name);
        $p->delete();
        return redirect('/projects')->with('ok', __('Project deleted from this list.'));
    }

    public function addCountry(Request $r, int $id)
    {
        $p = Project::findOrFail($id);
        $c = Country::where('is_default', false)->findOrFail($r->validate(['country_id' => ['required', 'integer']])['country_id']);
        $pc = ProjectCountry::firstOrCreate(['project_id' => $p->id, 'country_id' => $c->id], ['taxes' => [], 'payments' => [], 'company' => []]);
        AdminLog::add('Added project country', "{$p->name} · {$c->name['en']}");
        return redirect("/projects/{$p->id}/countries/{$pc->id}")->with('ok', __('Country added. It uses the country settings until you change them.'));
    }

    private function pc(int $id, int $pc): ProjectCountry { return ProjectCountry::with(['project', 'country'])->where('project_id', $id)->findOrFail($pc); }

    public function editMarket(int $id, int $pc)
    {
        $x = $this->pc($id, $pc);
        return view('admin.market', ['x' => $x, 'now' => Markets::resolve($x->project->slug, $x->country->code), 'base' => Markets::resolve(null, $x->country->code)]);
    }

    public function updateMarket(Request $r, int $id, int $pc)
    {
        $x = $this->pc($id, $pc);
        $x->is_active = $r->boolean('is_active');
        $changed = $this->parts($r, $x, false, array_keys(Markets::PARTS));
        $x->save();
        AdminLog::add('Changed project country', "{$x->project->name} · {$x->country->name['en']}", implode(', ', $changed));
        return back()->with('ok', __('Saved.'));
    }

    public function removeMarket(int $id, int $pc)
    {
        $x = $this->pc($id, $pc);
        AdminLog::add('Removed project country', "{$x->project->name} · {$x->country->name['en']}");
        $x->delete();
        return redirect("/projects/$id")->with('ok', __('Country removed from this project.'));
    }
}
