<?php

namespace Modules\Projects\Tests;

use App\Models\AdminLog;
use App\Models\Role;
use App\Models\User;
use App\Modules\Manager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Projects\Models\Project;
use Tests\TestCase;

/** Tests of the Projects plugin (the core's plugin life cycle is tested in tests/Feature/PluginsTest.php). */
class ProjectsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        app(Manager::class)->install('projects');
    }

    /** Sign in as another user with a fresh session. */
    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user, $guard = null)
    {
        $this->flushSession();
        return parent::actingAs($user, $guard);
    }

    private function user(string|array $roles = 'Super admin', array $x = []): User
    {
        static $n = 0;
        $u = User::create($x + ['name' => 'J'.++$n, 'email' => "j$n@example.com", 'password' => 'long-password-1', 'is_active' => true]);
        $u->roles()->sync(Role::whereIn('name', (array) $roles)->pluck('id'));
        return $u->fresh();
    }

    private function project(string $slug = 'store'): Project
    {
        return Project::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug), 'status' => 'planned']);
    }

    public function test_list_add_edit_delete(): void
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
        $this->assertSame(['Added project', 'Changed project', 'Deleted project'], AdminLog::where('action', 'like', '% project')->orderBy('id')->pluck('action')->all());
    }

    public function test_every_page_needs_its_permission(): void
    {
        $p = $this->project();
        $this->actingAs($this->user([]));
        foreach ([['get', 'projects'], ['get', 'projects/new'], ['post', 'projects'], ['get', "projects/{$p->id}"], ['put', "projects/{$p->id}"], ['delete', "projects/{$p->id}"]] as [$m, $url]) {
            $this->{$m}('/'.$url)->assertForbidden();
        }
        $this->actingAs($this->user('Viewer'));
        $this->get('/projects')->assertOk();
        $this->post('/projects', ['name' => 'X', 'slug' => 'x', 'status' => 'live'])->assertForbidden();
    }

    public function test_translations_are_complete(): void
    {
        $ar = json_decode(file_get_contents(__DIR__.'/../lang/ar.json'), true);
        $it = json_decode(file_get_contents(__DIR__.'/../lang/it.json'), true);
        $this->assertSame([], array_values(array_diff(array_keys($ar), array_keys($it))));
        $this->assertSame([], array_values(array_diff(array_keys($it), array_keys($ar))));
    }
}
