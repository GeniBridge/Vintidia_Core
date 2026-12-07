<?php

namespace Tests\Feature;

use App\Admin\Perms;
use App\Models\AdminLog;
use App\Models\Role;
use App\Models\User;
use App\Modules\Manager;
use App\Modules\Manifest;
use App\Modules\ModuleException;
use App\Modules\Modules;
use App\Modules\ModuleServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** A test plugin that requires Projects (written to modules/ZzNeeds for the test only). */
class ZzNeedsProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        $this->permissions('Workspace', ['Needs' => ['zz_needs.view' => 'View']]);
        $this->menu('extra', 'Needs', '/zz-needs', 'puzzle', 'zz_needs.view');
        $this->menuGroup('extra', 'Extra', 20);
    }
}

class PluginsTest extends TestCase
{
    use RefreshDatabase;

    private const FIXTURE = __DIR__.'/../../modules/ZzNeeds';

    protected function setUp(): void
    {
        // the folder must exist before the application starts, like a real plugin
        File::ensureDirectoryExists(self::FIXTURE);
        File::put(self::FIXTURE.'/module.json', json_encode(['name' => 'zz_needs', 'title' => 'Needs', 'version' => '1.0.0', 'core' => '>=1.0 <2.0', 'requires' => ['projects' => '>=1.0'], 'provider' => ZzNeedsProvider::class]));
        parent::setUp();
        $this->withoutVite();
        cache()->flush();
        $this->seed();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(self::FIXTURE);
        parent::tearDown();
    }

    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user, $guard = null)
    {
        $this->flushSession();
        return parent::actingAs($user, $guard);
    }

    private function user(string|array $roles = 'Super admin'): User
    {
        static $n = 0;
        $u = User::create(['name' => 'P'.++$n, 'email' => "p$n@example.com", 'password' => 'long-password-1', 'is_active' => true]);
        $u->roles()->sync(Role::whereIn('name', (array) $roles)->pluck('id'));
        return $u->fresh();
    }

    private function mods(): Modules { return app(Modules::class); }

    public function test_fresh_core_has_no_plugin_installed(): void
    {
        $this->actingAs($this->user());
        $this->assertSame([], $this->mods()->state());
        $this->assertFalse(Schema::hasTable('projects'));
        $this->assertNotContains('projects.view', Perms::all());
        $this->get('/projects')->assertNotFound();
        $this->get('/')->assertOk()->assertSee('Add a plugin')->assertDontSee('href="/projects"', false);
        $this->get('/modules')->assertOk()->assertSee('Projects')->assertSee('Not installed');
    }

    public function test_install_switch_off_on_and_uninstall_from_the_page(): void
    {
        $this->actingAs($this->user());
        $this->post('/modules/projects/install')->assertRedirect('/modules')->assertSessionHas('ok');
        $this->assertTrue(Schema::hasTable('projects') && $this->mods()->enabled('projects'));
        $this->assertContains('projects.view', Role::where('name', 'Viewer')->first()->permissions);
        $this->get('/projects')->assertOk();
        $this->get('/')->assertSee('href="/projects"', false);
        $this->post('/projects', ['name' => 'Shop', 'slug' => 'shop', 'status' => 'live'])->assertSessionHasNoErrors();
        $this->get('/search?q=Sho')->assertSee('Shop');

        // off: pages 404, menu, permissions and search gone, data and role permissions kept
        $this->post('/modules/projects/disable')->assertSessionHas('ok');
        $this->get('/projects')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee('href="/projects"', false);
        $this->get('/search?q=Sho')->assertDontSee('Shop');
        $this->assertNotContains('projects.view', Perms::all());
        $this->assertSame(1, DB::table('projects')->count());
        $this->assertContains('projects.view', Role::where('name', 'Viewer')->first()->permissions);
        $viewer = $this->user('Viewer');
        $this->assertFalse($viewer->can('projects.view'));

        // a role saved while the plugin is off keeps the plugin's permissions
        $this->put('/roles/'.Role::where('name', 'Viewer')->value('id'), ['name' => 'Viewer', 'permissions' => ['users.view']])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing(['users.view', 'projects.view'], Role::where('name', 'Viewer')->first()->permissions);

        $this->post('/modules/projects/enable');
        $this->get('/projects')->assertOk()->assertSee('Shop');
        $this->assertTrue($viewer->fresh()->can('projects.view'));

        // uninstall: typed name required; then tables and permissions are gone
        $this->delete('/modules/projects', ['confirm' => 'Projects'])->assertSessionHasErrors('module');
        $this->assertTrue(Schema::hasTable('projects'));
        $this->delete('/modules/projects', ['confirm' => 'projects'])->assertSessionHas('ok');
        $this->assertFalse(Schema::hasTable('projects'));
        $this->assertFalse($this->mods()->installed('projects'));
        foreach (Role::all() as $r) $this->assertEmpty(preg_grep('/^projects\./', $r->permissions));
        $this->get('/projects')->assertNotFound();
        $this->assertSame(['Installed plugin', 'Switched off plugin', 'Switched on plugin', 'Uninstalled plugin'], AdminLog::where('action', 'like', '%plugin')->orderBy('id')->pluck('action')->all());

        // install again: empty table, nothing invented
        $this->post('/modules/projects/install');
        $this->assertSame(0, DB::table('projects')->count());
    }

    public function test_only_super_admin_manages_plugins(): void
    {
        $r = Role::create(['name' => 'Admin-ish', 'permissions' => array_values(array_diff(Perms::all(), []))]);
        $this->actingAs($this->user('Admin-ish'));
        $this->get('/modules')->assertForbidden();
        $this->post('/modules/projects/install')->assertForbidden();
        $this->get('/')->assertDontSee('href="/modules"', false);
        $this->assertFalse($this->mods()->installed('projects'));
    }

    public function test_requirements_are_installed_first_and_protected(): void
    {
        $mgr = app(Manager::class);
        $this->assertSame(['projects', 'zz_needs'], $mgr->install('zz_needs'));
        $this->assertTrue($this->mods()->enabled('projects'));

        $this->actingAs($this->user());
        $this->get('/')->assertSee('Extra')->assertSee('href="/zz-needs"', false);

        foreach ([fn () => $mgr->disable('projects'), fn () => $mgr->uninstall('projects', 'projects')] as $refused) {
            try { $refused(); $this->fail('should be refused'); } catch (ModuleException $e) { $this->assertStringContainsString('Needs', $e->getMessage()); }
        }
        $mgr->disable('zz_needs');
        $mgr->disable('projects');
        try { $mgr->enable('zz_needs'); $this->fail('should be refused'); } catch (ModuleException) {}
        $mgr->enable('projects');
        $mgr->enable('zz_needs');
        $mgr->uninstall('zz_needs', 'zz_needs');
        $mgr->uninstall('projects', 'projects');
        $this->assertSame([], $this->mods()->state());
    }

    public function test_update_runs_new_migrations_and_records_the_version(): void
    {
        app(Manager::class)->install('projects');
        DB::table('modules')->where('name', 'projects')->update(['version' => '0.9.0']);
        $this->mods()->forget();
        $this->artisan('module:update')->expectsOutputToContain('projects updated to 1.0.0')->assertSuccessful();
        $this->assertSame('1.0.0', $this->mods()->installedVersion('projects'));
        $this->artisan('module:update projects')->expectsOutputToContain('up to date');
    }

    public function test_commands(): void
    {
        $this->artisan('module:install projects')->expectsOutputToContain('Installed: projects')->assertSuccessful();
        $this->artisan('module:install projects')->assertFailed();
        $this->artisan('module:disable projects')->assertSuccessful();
        $this->artisan('module:enable projects')->assertSuccessful();
        $this->artisan('module:uninstall projects')->expectsQuestion('This deletes the tables and data of projects. Type projects to confirm', 'no')->assertFailed();
        $this->assertTrue(Schema::hasTable('projects'));
        $this->artisan('module:uninstall projects --force')->assertSuccessful();
        $this->assertFalse(Schema::hasTable('projects'));
        $this->artisan('module:install nothing')->assertFailed();
    }

    public function test_make_copies_the_template(): void
    {
        $dir = base_path('modules/Zzwidgets');
        try {
            $this->artisan('module:make Zzwidgets')->assertSuccessful();
            $m = Manifest::read($dir);
            $this->assertSame(['zzwidgets', '0.1.0', 'Modules\\Zzwidgets\\ZzwidgetsServiceProvider'], [$m->name, $m->version, $m->provider]);
            $this->assertFileExists("$dir/Models/Zzwidget.php");
            $this->assertStringContainsString("'zzwidgets.view'", File::get("$dir/routes.php"));
            $this->assertCount(1, File::glob("$dir/database/migrations/*_zzwidgets_create_zzwidgets.php"));
            $this->artisan('module:make Zzwidgets')->assertFailed();
            $this->artisan('module:make bad-name')->assertFailed();
        } finally {
            File::deleteDirectory($dir);
        }
    }

    public function test_version_rules(): void
    {
        foreach ([['1.0.0', '>=1.0 <2.0', true], ['2.0.0', '>=1.0 <2.0', false], ['1.4.2', '^1.2', true], ['2.1.0', '^1.2', false], ['1.0', '1.0.0', true], ['1.0.0', '*', true], ['1.0.0', 'junk', false]] as [$v, $c, $ok]) {
            $this->assertSame($ok, Manifest::satisfies($v, $c), "$v $c");
        }
    }
}
