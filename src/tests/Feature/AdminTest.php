<?php

namespace Tests\Feature;

use App\Admin\Perms;
use App\Models\AdminLog;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        cache()->flush();
        $this->seed();
    }

    /** Sign in as another user with a fresh session (the session remembers the password of the user). */
    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user, $guard = null)
    {
        $this->flushSession();
        return parent::actingAs($user, $guard);
    }

    private function user(string|array $roles = 'Super admin', array $x = []): User
    {
        static $n = 0;
        $u = User::create($x + ['name' => 'U'.++$n, 'email' => "u$n@example.com", 'password' => 'long-password-1', 'is_active' => true]);
        $u->roles()->sync(Role::whereIn('name', (array) $roles)->pluck('id'));
        return $u->fresh();
    }

    private function withPerms(array $p): User
    {
        $r = Role::create(['name' => 'R'.uniqid(), 'permissions' => $p]);
        return $this->user($r->name);
    }

    private function project(string $slug = 'store'): Project
    {
        return Project::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug), 'status' => 'planned']);
    }

    /* ---------- start ---------- */

    public function test_fresh_system_has_roles_and_nothing_invented(): void
    {
        $this->assertSame(['Super admin', 'Manager', 'Viewer'], Role::orderBy('id')->pluck('name')->all());
        $this->assertSame(0, Project::count());
        $this->assertSame(config('app.name'), setting('general.name'));
        foreach (Role::all() as $r) foreach ($r->permissions as $p) $this->assertContains($p, Perms::all(), "$r->name: $p");
    }

    /* ---------- sign-in ---------- */

    public function test_sign_in_limits_and_switched_off_accounts(): void
    {
        $u = $this->user();
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee(config('brand.name'));
        $this->post('/login', ['email' => $u->email, 'password' => 'long-password-1'])->assertRedirect('/');
        $this->get('/')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $u->update(['is_active' => false]);
        $this->app['auth']->forgetGuards();
        $this->get('/')->assertRedirect('/login');
        $this->assertGuest();
        $this->post('/login', ['email' => $u->email, 'password' => 'long-password-1'])->assertSessionHasErrors('email');
        for ($i = 0; $i < 5; $i++) $this->post('/login', ['email' => 'x@example.com', 'password' => 'no']);
        $this->post('/login', ['email' => 'x@example.com', 'password' => 'no'])->assertSessionHasErrors(['email']);
        $this->assertStringContainsString('Too many', session('errors')->first('email'));
    }

    public function test_first_password_must_be_changed(): void
    {
        $u = $this->user('Viewer', ['must_change_password' => true]);
        $this->actingAs($u)->get('/projects')->assertRedirect('/account');
        $this->put('/account', ['name' => 'A', 'email' => $u->email, 'current_password' => 'long-password-1'])->assertSessionHasErrors('password');
        $this->put('/account', ['name' => 'A', 'email' => $u->email, 'current_password' => 'long-password-1', 'password' => 'another-pass-1', 'password_confirmation' => 'another-pass-1'])->assertSessionHasNoErrors();
        $this->assertFalse($u->fresh()->must_change_password);
    }

    /* ---------- permissions ---------- */

    public function test_every_address_needs_its_permission(): void
    {
        $p = $this->project();
        $calls = [
            ['get', 'settings', 'settings.edit'], ['put', 'settings', 'settings.edit'],
            ['get', 'users', 'users.view'], ['get', 'users/new', 'users.manage'], ['post', 'users', 'users.manage'], ['get', 'roles', 'roles.manage'], ['get', 'roles/new', 'roles.manage'], ['post', 'roles', 'roles.manage'], ['get', 'activity', 'activity.view'],
            ['get', 'projects', 'projects.view'], ['get', 'projects/new', 'projects.create'], ['post', 'projects', 'projects.create'], ['get', "projects/{$p->id}", 'projects.view'], ['put', "projects/{$p->id}", 'projects.edit'], ['delete', "projects/{$p->id}", 'projects.delete'],
        ];
        foreach ($calls as [$m, $u, $perm]) {
            $this->assertContains($perm, Perms::all(), $perm);
            $this->actingAs($this->withPerms(array_values(array_diff(Perms::all(), [$perm]))));
            $this->assertSame(403, $this->$m("/$u")->status(), "$m $u must need $perm");
        }
        $this->assertSame(1, Project::count());
    }

    public function test_dashboard_shows_only_what_the_user_may_see(): void
    {
        $this->project('hidden-project');
        $this->actingAs($this->user());
        $this->get('/')->assertOk()->assertSee('Hidden-project')->assertSee('Activity');
        $this->actingAs($this->withPerms([]));
        $this->get('/')->assertOk()->assertDontSee('Hidden-project')->assertDontSee('Latest activity');
        $this->get('/search?q=Hidden')->assertOk()->assertDontSee('Hidden-project');
        $this->actingAs($this->user('Viewer'))->get('/search?q=Hidden')->assertSee('Hidden-project');
    }

    public function test_roles_add_up(): void
    {
        $r = Role::create(['name' => 'Editor', 'permissions' => ['projects.edit']]);
        $u = $this->user(['Viewer', 'Editor']);
        $this->assertTrue($u->can('activity.view') && $u->can('projects.edit'));
        $this->assertFalse($u->can('users.manage') || $u->can('settings.edit'));
        $this->assertTrue($this->user()->can('roles.manage'));
        $this->assertFalse($this->user([])->can('projects.view'));
    }

    public function test_nobody_can_give_more_than_they_have(): void
    {
        $super = $this->user();
        $mgr = $this->withPerms(['users.view', 'users.manage', 'roles.manage', 'projects.view']);
        $role = fn ($n) => Role::where('name', $n)->value('id');
        $base = ['name' => 'N', 'email' => 'n@example.com', 'password' => 'long-password-2', 'is_active' => 1];
        $this->actingAs($mgr);
        $this->post('/users', $base + ['roles' => [$role('Super admin')]])->assertSessionHasErrors('roles');
        $this->post('/users', $base + ['roles' => [$role('Manager')]])->assertSessionHasErrors('roles');
        $this->assertNull(User::firstWhere('email', 'n@example.com'));
        $this->put("/users/{$super->id}", $base + ['roles' => [$mgr->roles[0]->id]])->assertForbidden();
        $this->delete("/users/{$super->id}")->assertForbidden();
        $this->post('/roles', ['name' => 'Big', 'permissions' => ['settings.edit']])->assertSessionHasErrors();
        $this->post('/roles', ['name' => 'Small', 'permissions' => ['projects.view'], 'is_super' => 1])->assertSessionHasNoErrors();
        $this->assertFalse(Role::firstWhere('name', 'Small')->is_super);
        $this->post('/users', $base + ['roles' => [$role('Small')]])->assertSessionHasNoErrors();
        $this->assertTrue(User::firstWhere('email', 'n@example.com')->must_change_password);
    }

    public function test_last_super_admin_is_protected(): void
    {
        $a = $this->user();
        $viewer = Role::where('name', 'Viewer')->value('id');
        $this->actingAs($a);
        $this->put("/users/{$a->id}", ['name' => 'A', 'email' => $a->email, 'is_active' => 1, 'roles' => [$viewer]])->assertSessionHasErrors('roles');
        $this->delete("/users/{$a->id}")->assertSessionHas('bad');
        $this->assertTrue($a->fresh()->isSuper());
    }

    /* ---------- settings ---------- */

    public function test_settings(): void
    {
        $this->actingAs($this->user());
        $this->put('/settings', ['name' => 'Acme Control', 'website' => 'https://acme.example'])->assertSessionHasNoErrors();
        $this->assertSame('Acme Control', setting('general.name'));
        $this->get('/')->assertSee('Acme Control')->assertSee('acme.example');
        $this->put('/settings', ['name' => 'X', 'website' => 'javascript:alert(1)'])->assertSessionHasErrors('website');
        $this->put('/settings', ['name' => ''])->assertSessionHasErrors('name');
        $this->assertSame('Changed settings', AdminLog::latest('id')->value('action'));
    }

    /* ---------- example module ---------- */

    public function test_projects_example_module(): void
    {
        $this->actingAs($this->user());
        $this->post('/projects', ['name' => 'Shop', 'slug' => 'shop', 'status' => 'live', 'url' => 'https://shop.example'])->assertSessionHasNoErrors();
        $p = Project::sole();
        $this->post('/projects', ['name' => 'Again', 'slug' => 'shop', 'status' => 'live'])->assertSessionHasErrors('slug');
        $this->put("/projects/{$p->id}", ['name' => 'Shop 2', 'slug' => 'shop', 'status' => 'nope'])->assertSessionHasErrors('status');
        $this->put("/projects/{$p->id}", ['name' => 'Shop 2', 'slug' => 'shop', 'status' => 'paused', 'url' => 'javascript:alert(1)'])->assertSessionHasErrors('url');
        $this->put("/projects/{$p->id}", ['name' => 'Shop 2', 'slug' => 'shop', 'status' => 'paused'])->assertSessionHasNoErrors();
        $this->assertSame(['Shop 2', 'paused'], [$p->fresh()->name, $p->fresh()->status]);
        $this->delete("/projects/{$p->id}")->assertRedirect('/projects');
        $this->assertSame(0, Project::count());
        $this->assertSame(['Added project', 'Changed project', 'Deleted project'], AdminLog::orderBy('id')->pluck('action')->all());
    }

    public function test_every_page_opens_without_template_code(): void
    {
        $this->actingAs($this->user());
        $p = $this->project();
        $pages = ['', 'projects', 'projects/new', "projects/{$p->id}", 'users', 'users/new', 'users/'.auth()->id(), 'roles', 'roles/new', 'roles/'.Role::where('name', 'Manager')->value('id'), 'activity', 'settings', 'account', 'search?q=st', 'search'];
        foreach ($pages as $u) {
            $html = $this->get("/$u")->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression('/@(__raw|if|else|endif|foreach|endforeach|can|endcan|php|endphp|include|unless|endunless|error|enderror|class|checked|selected|disabled)\b|\{\{|\}\}/', preg_replace('#<script.*?</script>#s', '', $html), $u);
            foreach (['intellnix', 'vintidia', 'countries'] as $w) $this->assertStringNotContainsStringIgnoringCase($w, $html, "$u: $w");
        }
        $this->get('/projects')->assertSee('Store');
    }

    public function test_empty_center_pages(): void
    {
        $this->actingAs($this->user());
        $this->get('/')->assertOk()->assertSee('No projects yet')->assertSee('Get set up')->assertSee('0 of 3 steps complete')->assertSee('Invite your team');
        $this->get('/projects')->assertOk()->assertSee('No projects yet');
    }

    public function test_language_is_saved_per_user(): void
    {
        $u = $this->user();
        $this->actingAs($u);
        $this->get('/')->assertOk()->assertSee('dir="ltr"', false)->assertSee('Welcome back');
        $this->from('/account')->post('/language', ['locale' => 'ar'])->assertRedirect('/account')->assertCookie('vx_lang', 'ar', false);
        $this->assertSame('ar', $u->fresh()->locale);
        $this->get('/')->assertOk()->assertSee('dir="rtl"', false)->assertSee('lang="ar"', false)->assertSee('مرحبًا بعودتك');
        $this->get('/account')->assertOk()->assertSee('<option value="ar" lang="ar" selected>', false);
        $this->post('/language', ['locale' => 'it']);
        $this->get('/')->assertOk()->assertSee('Bentornato')->assertSee('dir="ltr"', false);
        $this->post('/language', ['locale' => 'xx'])->assertSessionHasErrors('locale');
        $this->assertSame('it', $u->fresh()->locale);
        // the saved language wins over the cookie of another device
        $this->withUnencryptedCookie('vx_lang', 'en')->get('/projects')->assertSee('Progetti');
    }

    public function test_guests_can_choose_the_sign_in_language(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in');
        $this->post('/language', ['locale' => 'ar'])->assertCookie('vx_lang', 'ar', false);
        $this->withUnencryptedCookie('vx_lang', 'ar')->get('/login')->assertOk()->assertSee('dir="rtl"', false)->assertSee('تسجيل الدخول');
        $this->withUnencryptedCookie('vx_lang', 'zz')->get('/login')->assertOk()->assertSee('dir="ltr"', false);
    }

    public function test_every_page_opens_in_arabic_and_italian(): void
    {
        $u = $this->user();
        $p = $this->project(); $p->update(['name' => 'Shop', 'status' => 'live']);
        AdminLog::add('Signed in');
        foreach (['ar' => ['مساحة العمل', 'منشور', 'سجّل الدخول'], 'it' => ['Area di lavoro', 'Online', 'Accesso eseguito']] as $l => $words) {
            $u->forceFill(['locale' => $l])->save();
            $this->actingAs($u->fresh());
            foreach (['/', '/projects', "/projects/{$p->id}", '/users', '/users/new', '/roles', '/roles/new', '/activity', '/settings', '/account', '/search?q=Sh'] as $url) {
                $this->get($url)->assertOk()->assertDontSee('{{', false);
            }
            $this->get('/projects')->assertSee($words[0]);
            $this->get('/')->assertSee($words[1])->assertSee($words[2]);
        }
    }

    public function test_notifications_show_changes_by_others_until_seen(): void
    {
        $me = $this->user(); $other = $this->user();
        $this->actingAs($other); AdminLog::add('Added project', 'Bell-test');
        $this->actingAs($me); AdminLog::add('Changed settings', 'Own-change');
        $html = $this->get('/account')->assertOk()->getContent();
        $this->assertStringContainsString('Bell-test', $html);
        $this->assertStringNotContainsString('Own-change</span>', $html);
        $this->assertStringContainsString('1 new', $html);
        $this->post('/notifications/seen')->assertNoContent();
        $this->assertNotNull($me->fresh()->notifications_seen_at);
        $this->get('/account')->assertOk()->assertDontSee('1 new')->assertSee('Bell-test');
        // without the activity log permission the bell stays empty
        $this->actingAs($this->withPerms([]))->get('/account')->assertOk()->assertDontSee('Bell-test')->assertSee('No notifications yet');
    }
}
