<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Perms;
use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Users and roles. Nobody can give more than they have: only a super admin touches super admins,
 * and others can only hand out roles and permissions they hold themselves.
 */
class UserController extends Controller
{
    private function mayManage(User $me, User $u): bool { return $me->isSuper() || (! $u->isSuper() && ! array_diff($u->permissions(), $me->permissions())); }

    private function mayGive(User $me, Role $r): bool { return $me->isSuper() || (! $r->is_super && ! array_diff(array_intersect($r->permissions ?? [], Perms::all()), $me->permissions())); }

    private function lastSuper(?User $except): bool { return ! User::where('is_active', true)->when($except, fn ($q) => $q->whereKeyNot($except->id))->whereHas('roles', fn ($q) => $q->where('is_super', true))->exists(); }

    public function index() { return view('admin.users', ['rows' => User::with('roles')->orderBy('name')->get(), 'me' => auth()->user(), 'may' => fn ($u) => auth()->user()->can('users.manage') && $this->mayManage(auth()->user(), $u)]); }

    private function form(User $u) { return view('admin.user', ['u' => $u, 'roles' => Role::orderByDesc('is_super')->orderBy('name')->get(), 'give' => fn ($r) => $this->mayGive(auth()->user(), $r)]); }

    public function create() { return $this->form(new User(['is_active' => true])); }

    public function edit(int $id) { $u = User::with('roles')->findOrFail($id); abort_unless($this->mayManage(auth()->user(), $u), 403); return $this->form($u); }

    public function store(Request $r) { return $this->save($r, new User); }

    public function update(Request $r, int $id) { $u = User::with('roles')->findOrFail($id); abort_unless($this->mayManage(auth()->user(), $u), 403); return $this->save($r, $u); }

    private function save(Request $r, User $u)
    {
        $me = $r->user();
        $new = ! $u->exists;
        $d = $r->validate(['name' => ['required', 'string', 'max:80'], 'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($u->id)], 'password' => [$new ? 'required' : 'nullable', 'string', 'max:255', Password::min(10)], 'roles' => ['required', 'array', 'min:1'], 'roles.*' => ['integer', 'distinct', 'exists:roles,id']], ['roles.required' => 'Choose at least one role.']);
        $roles = Role::whereKey($d['roles'])->get();
        $had = $u->exists ? $u->roles->modelKeys() : [];
        foreach ($roles as $x) if (! in_array($x->id, $had) && ! $this->mayGive($me, $x)) throw ValidationException::withMessages(['roles' => __('You cannot give the role :role.', ['role' => $x->name])]);
        $active = $r->boolean('is_active');
        if (! $new && $u->isSuper() && (! $active || ! $roles->contains('is_super', true)) && $this->lastSuper($u)) throw ValidationException::withMessages(['roles' => __('This is the last super admin. Make another one first.')]);
        if ($u->id === $me->id && ! $active) throw ValidationException::withMessages(['is_active' => __('You cannot switch off your own account.')]);
        DB::transaction(function () use ($u, $d, $active, $roles, $new, $me) {
            $u->fill(['name' => $d['name'], 'email' => $d['email'], 'is_active' => $active]);
            if ($new) $u->locale = \App\Support\Languages::default();
            if (filled($d['password'] ?? null)) { $u->password = $d['password']; $u->must_change_password = $u->id !== $me->id; $u->setRememberToken(\Illuminate\Support\Str::random(60)); }
            $u->save();
            $u->roles()->sync($roles->modelKeys());
            AdminLog::add($new ? 'Added user' : 'Changed user', $u->name, 'Roles: '.$roles->pluck('name')->join(', ').($active ? '' : ' · switched off').(filled($d['password'] ?? null) && ! $new ? ' · new password' : ''));
        });
        return redirect("/users")->with('ok', $new ? __('User added. They must choose their own password at the first sign-in.') : __('User saved.'));
    }

    public function destroy(int $id)
    {
        $u = User::with('roles')->findOrFail($id);
        abort_unless($this->mayManage(auth()->user(), $u), 403);
        if ($u->id === auth()->id()) return back()->with('bad', __('You cannot delete your own account.'));
        if ($u->isSuper() && $this->lastSuper($u)) return back()->with('bad', __('This is the last super admin.'));
        AdminLog::add('Deleted user', $u->name);
        $u->delete();
        return redirect('/users')->with('ok', __('User deleted.'));
    }

    /* ---------- roles ---------- */

    public function roles() { return view('admin.roles', ['rows' => Role::withCount('users')->orderByDesc('is_super')->orderBy('name')->get(), 'may' => fn ($r) => ! $r->is_super && $this->mayGive(auth()->user(), $r), 'total' => count(Perms::all())]); }

    private function roleForm(Role $x) { return view('admin.role', ['x' => $x, 'groups' => Perms::groups(), 'mine' => auth()->user()->permissions()]); }

    public function createRole() { return $this->roleForm(new Role(['permissions' => []])); }

    public function editRole(int $id) { $x = Role::findOrFail($id); abort_unless(! $x->is_super && $this->mayGive(auth()->user(), $x), 403); return $this->roleForm($x); }

    public function storeRole(Request $r) { return $this->saveRole($r, new Role); }

    public function updateRole(Request $r, int $id) { $x = Role::findOrFail($id); abort_unless(! $x->is_super && $this->mayGive($r->user(), $x), 403); return $this->saveRole($r, $x); }

    private function saveRole(Request $r, Role $x)
    {
        $new = ! $x->exists;
        $d = $r->validate(['name' => ['required', 'string', 'max:60', Rule::unique('roles')->ignore($x->id)], 'description' => ['nullable', 'string', 'max:200'], 'permissions' => ['nullable', 'array'], 'permissions.*' => ['string', Rule::in($r->user()->permissions())]], ['permissions.*.in' => 'You can only give permissions you have.']);
        $x->fill(['name' => $d['name'], 'description' => $d['description'] ?? '', 'permissions' => array_values(array_unique([...$d['permissions'] ?? [], ...array_diff($x->permissions ?? [], Perms::all())])), 'is_super' => false])->save();
        AdminLog::add($new ? 'Added role' : 'Changed role', $x->name, count($x->permissions).' permissions');
        return redirect('/roles')->with('ok', __('Role saved.'));
    }

    public function destroyRole(int $id)
    {
        $x = Role::withCount('users')->findOrFail($id);
        abort_unless(! $x->is_super && $this->mayGive(auth()->user(), $x), 403);
        if ($x->users_count) return back()->with('bad', __('Some users have this role. Change their role first.'));
        AdminLog::add('Deleted role', $x->name);
        $x->delete();
        return redirect('/roles')->with('ok', __('Role deleted.'));
    }

    public function activity(Request $r)
    {
        $q = trim((string) $r->query('q', ''));
        $like = '%'.addcslashes($q, '%_\\').'%';
        return view('admin.activity', ['q' => $q, 'rows' => AdminLog::when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('user_name', 'like', $like)->orWhere('action', 'like', $like)->orWhere('target', 'like', $like)))->latest('id')->paginate(40)->withQueryString()]);
    }
}
