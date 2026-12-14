<?php

namespace Tests\Feature;

use App\Apps\Bridge;
use App\Apps\ConnectedPlugin;
use App\Apps\Events;
use App\Apps\Page;
use App\Models\Role;
use App\Models\User;
use App\Modules\Manager;
use App\Sdk\Guard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Connected plugins (docs/APPS.md): they run outside; here are their secret, permissions, pages, records and events. */
class ConnectedPluginTest extends TestCase
{
    use RefreshDatabase;

    private string $secret;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite(); cache()->flush(); config(['core.dev' => true]); $this->seed();
        app(Manager::class)->install('projects');
        $this->app->instance(Guard::class, new FakeGuard);
        Http::preventStrayRequests();
    }

    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user, $guard = null) { $this->flushSession(); return parent::actingAs($user, $guard); }

    private function user(string $role = 'Super admin'): User
    {
        static $n = 0;
        $u = User::create(['name' => 'C'.++$n, 'email' => "c$n@example.com", 'password' => 'long-password-1', 'is_active' => true]);
        $u->roles()->sync(Role::where('name', $role)->pluck('id'));
        return $u->fresh();
    }

    private function plugin(User $u, string $name = 'Bookings', array $hello = []): ConnectedPlugin
    {
        $this->actingAs($u)->post('/plugins', ['name' => $name])->assertRedirect();
        $this->secret = session('secret');
        $this->api('post', 'hello', $hello + ['name' => $name, 'pages' => [['key' => 'home', 'title' => ['en' => 'All', 'ar' => 'الكل'], 'menu' => true]]])->assertOk();
        return ConnectedPlugin::latest('id')->first();
    }

    private function api(string $method, string $path, array $body = []) { return $this->json($method, "/api/plugin/$path", $body, ['Authorization' => 'Bearer '.$this->secret]); }

    private function live(ConnectedPlugin $a, array $answer): void { $a->forceFill(['url' => 'https://plugin.example.com/app.php'])->save(); Http::swap(new \Illuminate\Http\Client\Factory); Http::fake(['*' => Http::response($answer)]); }

    public function test_secret_is_shown_once_and_stored_safely(): void
    {
        $a = $this->plugin($this->user());
        $this->assertStringStartsWith('vs_', $this->secret);
        $this->assertStringNotContainsString($this->secret, json_encode(DB::table('apps')->get()));
        $this->get("/plugins/{$a->id}"); $this->get("/plugins/{$a->id}")->assertOk()->assertDontSee($this->secret);
        $old = $this->secret; $this->post("/plugins/{$a->id}/secret");
        $this->json('get', '/api/plugin/data/x', [], ['Authorization' => "Bearer $old"])->assertStatus(401);
        $this->json('get', '/api/plugin/data/x')->assertStatus(401);
    }

    public function test_a_developer_sees_only_their_own(): void
    {
        $mine = $this->user('Developer'); $a = $this->plugin($mine);
        $this->get('/plugins')->assertOk()->assertSee('Bookings');
        foreach (['/users', '/modules', '/connections', '/developer', '/settings', '/activity'] as $u) $this->get($u)->assertStatus($u === '/activity' ? 403 : 403);
        $this->actingAs($this->user('Developer'))->get('/plugins')->assertOk()->assertDontSee('Bookings');
        $this->get("/plugins/{$a->id}")->assertNotFound(); $this->delete("/plugins/{$a->id}")->assertNotFound(); $this->get("/apps/{$a->handle}/home")->assertNotFound();
        $this->actingAs($this->user('Viewer'))->get('/plugins')->assertForbidden();
    }

    public function test_permissions_need_approval_by_someone_who_has_them(): void
    {
        $a = $this->plugin($this->user('Developer'), 'Reader', ['permissions' => ['projects.view', 'projects.create']]);
        $h = ['Authorization' => 'Bearer '.$this->secret];
        $this->getJson('/api/v1/projects', $h)->assertForbidden();
        $this->post("/plugins/{$a->id}/approve")->assertSessionHas('ok');
        $this->getJson('/api/v1/projects', $h)->assertOk();
        $this->postJson('/api/v1/projects', ['name' => 'Shop', 'slug' => 'shop'], $h)->assertCreated()->assertJsonPath('data.status', 'planned');
        $this->postJson('/api/v1/projects', ['name' => '', 'slug' => 'Bad Slug'], $h)->assertStatus(422)->assertJsonPath('error', 'invalid');
        $this->patchJson('/api/v1/projects/1', ['name' => 'X'], $h)->assertForbidden(); // not asked for
        // asking for more later waits again; unknown permissions are refused with a list
        $this->api('post', 'hello', ['name' => 'Reader', 'pages' => [['key' => 'home']], 'permissions' => ['projects.view', 'projects.edit']])->assertOk()->assertJsonPath('waiting', ['projects.edit']);
        $this->postJson('/api/v1/projects', ['name' => 'B', 'slug' => 'b'], $h)->assertForbidden(); // no longer asked for
        $this->api('post', 'hello', ['name' => 'Reader', 'pages' => [['key' => 'home']], 'permissions' => ['users.manage']])->assertStatus(422)->assertSee('projects.view');
        // a person without the permission cannot give it
        Role::where('name', 'Developer')->first()->forceFill(['permissions' => ['apps.develop']])->save();
        $b = $this->plugin($this->user('Developer'), 'Other', ['permissions' => ['projects.view']]);
        $this->post("/plugins/{$b->id}/approve"); $this->assertSame([], $b->fresh()->allowed());
    }

    public function test_records_without_migrations_and_apart(): void
    {
        $this->plugin($this->user(), 'One'); $one = $this->secret;
        $id = $this->api('post', 'data/bookings', ['customer' => 'منى', 'day' => '2027-01-10', 'n' => 2])->assertCreated()->json('data.id');
        $this->api('post', 'data/bookings', ['customer' => 'Karim', 'day' => '2027-01-09', 'n' => 10]);
        $this->api('get', 'data/bookings?sort=day')->assertJsonPath('data.0.customer', 'Karim')->assertJsonPath('total', 2);
        $this->api('get', 'data/bookings?sort=-n')->assertJsonPath('data.0.n', 10);
        $this->api('get', 'data/bookings?where[customer]='.urlencode('منى'))->assertJsonPath('total', 1);
        $this->api('patch', "data/bookings/$id", ['day' => '2027-02-01'])->assertJsonPath('data.customer', 'منى')->assertJsonPath('data.day', '2027-02-01');
        $this->api('post', 'data/bookings', ["x') or 1=1 --" => 1])->assertStatus(422);
        $this->api('get', "data/bookings?sort=day')--&where[a');drop]=1")->assertOk()->assertJsonPath('total', 2);
        $this->api('post', 'data/bookings', ['big' => str_repeat('x', 40000)])->assertStatus(422);
        $this->plugin($this->user(), 'Two');
        $this->api('get', 'data/bookings')->assertJsonPath('total', 0); $this->api('get', "data/bookings/$id")->assertNotFound(); $this->api('delete', "data/bookings/$id")->assertNotFound();
        $this->secret = $one; $this->api('delete', "data/bookings/$id")->assertOk();
        $a = ConnectedPlugin::where('name', 'One')->first(); $this->actingAs($this->user())->delete("/plugins/{$a->id}"); $this->assertSame(0, DB::table('app_records')->where('app_id', $a->id)->count());
    }

    public function test_pages_are_plain_data_drawn_here(): void
    {
        $a = $this->plugin($this->user());
        $evil = '<script>alert(1)</script>';
        $this->live($a, ['title' => $evil, 'html' => $evil, 'buttons' => [['label' => 'Go', 'to' => 'edit?id=5'], ['label' => 'Out', 'to' => 'https://evil.example.com'], ['label' => 'Js', 'to' => 'javascript:alert(1)'], ['label' => 'Up', 'to' => '../../users']],
            'blocks' => [['type' => 'html', 'text' => 'raw-html'], ['type' => 'text', 'text' => $evil], ['type' => 'table', 'columns' => [['key' => 'a', 'label' => 'A']], 'rows' => [['cells' => ['a' => $evil], 'to' => 'x" onclick="y']]],
                ['type' => 'form', 'action' => 'save', 'fields' => [['name' => 'customer', 'label' => 'Customer', 'value' => '"><img src=x>'], ['name' => '_token', 'value' => 'x'], ['name' => 'f', 'kind' => 'file']]]]]);
        $html = $this->get("/apps/{$a->handle}/home")->assertOk()->getContent();
        foreach ([$evil, '<img src=x', 'raw-html', 'evil.example.com', 'javascript:alert', 'onclick="y', 'type="file"'] as $x) $this->assertStringNotContainsString($x, $html, $x);
        $this->assertStringContainsString('href="/apps/bookings/edit?id=5"', $html);
        Http::assertSent(fn ($r) => hash_equals(hash_hmac('sha256', $r->header('X-Vintidia-Time')[0].'.'.$r->body(), $this->secret), $r->header('X-Vintidia-Signature')[0]) && ! str_contains($r->body(), $this->secret));
        foreach ([null, 'x', [[]], ['blocks' => 'x'], ['blocks' => [['type' => ['a']], 5, ['type' => 'table', 'columns' => 'x', 'rows' => 3], ['type' => 'form', 'action' => [], 'fields' => 1], ['type' => 'stats', 'items' => [['label' => ['x' => []]]]]]]] as $odd) $this->assertIsArray(Page::clean((array) $odd, $a));
    }

    public function test_actions_errors_and_where_to_go(): void
    {
        $a = $this->plugin($this->user());
        $this->live($a, ['errors' => ['customer' => 'Needed']]);
        $this->post('/apps/bookings/edit/save?id=3', ['customer' => ''])->assertRedirect('/apps/bookings/edit?id=3')->assertSessionHasErrors(['customer' => 'Needed']);
        $this->live($a, ['go' => 'home', 'ok' => 'Saved it']);
        $this->post('/apps/bookings/edit/save', ['customer' => 'Mona'])->assertRedirect('/apps/bookings/home')->assertSessionHas('ok', 'Saved it');
        Http::assertSent(fn ($r) => $r['kind'] === 'action' && $r['input'] === ['customer' => 'Mona'] && $r['user']['id'] === auth()->id());
        $this->live($a, ['go' => 'https://evil.example.com']);
        $this->post('/apps/bookings/edit/save')->assertRedirect('/apps/bookings/edit');
    }

    public function test_offline_is_said_clearly(): void
    {
        $u = $this->user(); $a = $this->plugin($u);
        $this->get('/apps/bookings/home')->assertStatus(503)->assertSee('php vintidia dev');
        $a->forceFill(['enabled' => false])->save(); $this->get('/apps/bookings/home')->assertNotFound();
        $this->json('get', '/api/plugin/data/x', [], ['Authorization' => 'Bearer '.$this->secret])->assertStatus(401);
    }

    public function test_relay_to_the_developers_computer(): void
    {
        $a = $this->plugin($this->user());
        DB::table('app_messages')->insert(['id' => str_repeat('A', 26), 'app_id' => $a->id, 'kind' => 'page', 'body' => '{"page":"home"}', 'status' => 'waiting', 'created_at' => now(), 'updated_at' => now()]);
        $one = $this->secret; $this->plugin($this->user(), 'Two');
        $this->api('get', 'pull?wait=0')->assertJsonPath('id', null); $this->api('post', 'reply/'.str_repeat('A', 26), ['title' => 'x'])->assertStatus(410); // another plugin's question
        $this->secret = $one;
        $this->api('get', 'pull?wait=0')->assertJsonPath('question', ['kind' => 'page', 'page' => 'home']);
        $this->assertTrue($a->fresh()->connected());
        $this->api('post', 'reply/'.str_repeat('A', 26), ['title' => 'Hi'])->assertOk();
        $this->assertSame('{"title":"Hi"}', DB::table('app_messages')->where('id', str_repeat('A', 26))->value('reply'));
        $this->api('post', 'bye'); $this->assertFalse($a->fresh()->connected());
    }

    public function test_events_need_the_permission_and_are_sent_until_they_arrive(): void
    {
        $a = $this->plugin($this->user(), 'Bookings', ['permissions' => ['projects.view'], 'events' => ['project.created']]);
        $make = fn ($s) => $this->post('/projects', ['name' => "P $s", 'slug' => $s, 'status' => 'planned']);
        $make('one'); $this->assertSame(0, DB::table('app_messages')->count()); // not approved yet
        $this->post("/plugins/{$a->id}/approve"); $make('two');
        $this->assertSame(1, DB::table('app_messages')->count());
        $a->forceFill(['url' => 'https://plugin.example.com/app.php'])->save();
        Http::fake(['*' => Http::response('', 500)]); Events::send(app(Bridge::class));
        $this->assertSame(1, (int) DB::table('app_messages')->value('tries')); Events::send(app(Bridge::class)); $this->assertSame(1, (int) DB::table('app_messages')->value('tries')); // waits first
        $this->live($a, ['done' => true]); $this->travel(3)->minutes(); Events::send(app(Bridge::class));
        $this->assertSame(0, DB::table('app_messages')->count()); Http::assertSent(fn ($r) => $r['event'] === 'project.created' && $r['data']['name'] === 'P two');
        $this->api('post', 'hello', ['name' => 'B', 'pages' => [['key' => 'home']], 'events' => ['project.created']])->assertStatus(422)->assertSee('needs the permission');
    }

    public function test_menu_permission_and_languages(): void
    {
        $u = $this->user(); $a = $this->plugin($u);
        $this->get('/')->assertSee('/apps/bookings/home', false);
        $v = $this->user('Viewer'); $this->actingAs($v)->get('/')->assertDontSee('/apps/bookings/home', false);
        $r = Role::where('name', 'Viewer')->first(); $r->forceFill(['permissions' => [...$r->permissions, 'app.bookings.use']])->save();
        $this->actingAs($v->fresh())->get('/')->assertSee('/apps/bookings/home', false); $this->get("/plugins/{$a->id}")->assertNotFound();
        $this->live($a, ['title' => 'T', 'blocks' => [['type' => 'table', 'columns' => [], 'rows' => []]]]);
        foreach (['ar', 'it', 'en'] as $l) { $u->forceFill(['locale' => $l])->save(); $this->actingAs($u->fresh()); foreach (['/plugins', "/plugins/{$a->id}", '/apps/bookings/home', '/roles/new'] as $x) $this->get($x)->assertOk()->assertDontSee('{{', false); }
    }

    public function test_dashboard_cards_load_after_the_page(): void
    {
        $u = $this->user(); $a = $this->plugin($u, 'Bookings', ['cards' => [['key' => 'next', 'title' => ['en' => 'Next ones', 'ar' => 'القادمة']], ['key' => 'x', 'place' => 'side']]]);
        Http::fake(); $this->get('/')->assertOk()->assertSee('Next ones')->assertSee('data-load="/apps/bookings/cards/next"', false); Http::assertNothingSent(); // the dashboard never waits for a plugin
        $this->putJson('/dashboard/layout', ['main' => ['core.activity'], 'side' => ['app.bookings.next'], 'hidden' => ['app.bookings.x']])->assertOk(); $this->get('/')->assertDontSee('cards/x"', false);
        $this->live($a, ['blocks' => [['type' => 'stats', 'items' => [['label' => 'Today', 'value' => '<i>5</i>']]], ['type' => 'form', 'action' => 'save', 'fields' => [['name' => 'a']]], ['type' => 'table', 'columns' => [['key' => 'c', 'label' => 'C']], 'rows' => array_fill(0, 20, ['cells' => ['c' => 'row']])]]]);
        $html = $this->get('/apps/bookings/cards/next')->assertOk()->assertDontSee('<form', false)->assertSee('&lt;i&gt;5', false)->getContent(); $this->assertSame(6, substr_count($html, '>row<'));
        $this->get('/apps/bookings/cards/nope')->assertNotFound();
        $a->forceFill(['url' => null])->save(); $this->get('/apps/bookings/cards/next')->assertOk()->assertSee('not running');
        $this->actingAs($this->user('Viewer')); $this->get('/')->assertDontSee('Next ones'); $this->get('/apps/bookings/cards/next')->assertNotFound();
    }

    public function test_review(): void
    {
        $dev = $this->user('Developer'); $a = $this->plugin($dev, 'Visits', ['permissions' => ['projects.view']]); $boss = $this->user(); $v = $this->user('Viewer');
        $r = Role::where('name', 'Viewer')->first(); $r->forceFill(['permissions' => [...$r->permissions, 'app.visits.use']])->save();
        $this->assertNotContains('app.visits.use', \App\Admin\Perms::all()); $this->actingAs($v->fresh())->get('/apps/visits/home')->assertNotFound(); // a draft is for its developer only
        $this->actingAs($dev)->post("/plugins/{$a->id}/send", ['note' => 'short'])->assertSessionHasErrors('note');
        $this->post("/plugins/{$a->id}/send", ['note' => 'It plans visits and shows the project names.'])->assertSessionHas('ok');
        $this->post("/plugins/{$a->id}/review", ['answer' => 'approved'])->assertForbidden();
        $this->actingAs($boss)->get('/plugins')->assertSee('Waiting for review'); $this->get("/plugins/{$a->id}")->assertSee('It plans visits');
        $this->post("/plugins/{$a->id}/review", ['answer' => 'returned'])->assertSessionHasErrors('note');
        $this->post("/plugins/{$a->id}/review", ['answer' => 'returned', 'note' => 'Please add Arabic.']); $this->actingAs($dev)->get("/plugins/{$a->id}")->assertSee('Please add Arabic.');
        $this->post("/plugins/{$a->id}/send", ['note' => 'Arabic is there now, please look again.']);
        $this->actingAs($boss)->post("/plugins/{$a->id}/review", ['answer' => 'approved'])->assertSessionHasErrors('answer'); // permissions first
        $this->post("/plugins/{$a->id}/approve"); $this->post("/plugins/{$a->id}/review", ['answer' => 'approved'])->assertSessionHas('ok');
        $this->assertContains('app.visits.use', \App\Admin\Perms::all()); $this->actingAs($v->fresh())->get('/apps/visits/home')->assertStatus(503); // may open it; it is only not running
        // asking for more later needs a new review
        $this->api('post', 'hello', ['name' => 'Visits', 'pages' => [['key' => 'home']], 'permissions' => ['projects.view', 'projects.edit']])->assertOk(); $this->assertSame('draft', $a->fresh()->review);
    }

    public function test_writing_plugins_only_in_developer_mode(): void
    {
        config(['core.dev' => false]);
        $this->actingAs($this->user('Developer'))->get('/')->assertOk();
        $this->assertNotContains('apps.develop', \App\Admin\Perms::all());
    }
}
