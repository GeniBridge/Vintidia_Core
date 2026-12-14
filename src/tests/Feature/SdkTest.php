<?php

namespace Tests\Feature;

use App\Models\AdminLog;
use App\Models\Role;
use App\Models\User;
use App\Modules\Manager;
use App\Modules\Modules;
use App\Modules\ModuleServiceProvider;
use App\Modules\PluginInspector;
use App\Modules\VirusScanner;
use App\Sdk\ApiException;
use App\Sdk\ApiKey;
use App\Sdk\Call;
use App\Sdk\Connect;
use App\Sdk\Event;
use App\Sdk\Guard;
use App\Sdk\Spec;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ZzApiProvider extends ModuleServiceProvider
{
    public static array $seen = [];
    public static bool $fail = false;

    public function boot(): void
    {
        $this->permissions('Workspace', ['Zz' => ['zz_api.view' => 'View']]);
        $this->webhook('ship', function (Event $e) {
            DB::table('cache')->insert(['key' => 'zz-'.count(self::$seen).uniqid(), 'value' => 'x', 'expiration' => 1]);
            if (self::$fail) throw new \RuntimeException('no');
            self::$seen[] = $e->json('order');
        });
    }
}

/** Never looks a name up on the internet. */
class FakeGuard extends Guard
{
    public function publicIp(string $host): string { return '93.184.216.34'; }
}

/** The connection SDK, API keys and Developer mode (docs/SDK.md). */
class SdkTest extends TestCase
{
    use RefreshDatabase;

    private const DIR = __DIR__.'/../../modules/ZzApi';
    private string $dev;

    protected function setUp(): void
    {
        File::ensureDirectoryExists(self::DIR);
        File::put(self::DIR.'/module.json', json_encode(['name' => 'zz_api', 'title' => 'Zz', 'version' => '1.0.0', 'core' => '>=1.0 <2.0', 'provider' => ZzApiProvider::class, 'connections' => [
            'ship' => ['title' => 'Ship', 'url' => 'https://api.ship.test/v1/', 'test_url' => 'https://test.ship.test', 'auth' => 'bearer', 'check' => '/me', 'webhook' => ['type' => 'hmac', 'header' => 'X-Sig', 'prefix' => 'sha256=', 'id_header' => 'X-Id']],
            'oa' => ['title' => 'Oa', 'url' => 'https://api.oa.test', 'auth' => 'oauth2', 'token_url' => 'https://login.oa.test/token'],
            'own' => ['title' => 'Own', 'url_editable' => true, 'auth' => 'basic'],
        ]]));
        File::put(self::DIR.'/practice.json', json_encode(['ship' => ['answers' => ['GET /orders/*' => ['body' => ['state' => 'on the way']]]]]));
        parent::setUp();
        $this->withoutVite();
        cache()->flush();
        $this->seed();
        $this->app->instance(Guard::class, new FakeGuard);
        ZzApiProvider::$seen = []; ZzApiProvider::$fail = false;
        app(Manager::class)->install('zz_api');
        $this->dev = sys_get_temp_dir().'/vx-dev-'.getmypid();
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(self::DIR); File::deleteDirectory($this->dev);
        File::deleteDirectory(config('core.plugins_path')); File::deleteDirectory(config('core.plugin_uploads_path'));
        parent::tearDown();
    }

    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user, $guard = null)
    {
        $this->flushSession();
        return parent::actingAs($user, $guard);
    }

    private function user(string $role = 'Super admin'): User
    {
        static $n = 0;
        $u = User::create(['name' => 'S'.++$n, 'email' => "s$n@example.com", 'password' => 'long-password-1', 'is_active' => true]);
        $u->roles()->sync(Role::where('name', $role)->pluck('id'));
        return $u->fresh();
    }

    private function on(string $key = 'ship', array $v = ['live' => ['token' => 'secret-token']], string $mode = 'live'): void
    {
        $this->actingAs($this->user());
        $this->put("/connections/zz_api/$key", ['mode' => $mode, 'enabled' => 1, 'v' => $v])->assertSessionHasNoErrors();
    }

    public function test_calls_carry_the_sign_in_and_are_logged_without_secrets(): void
    {
        $this->assertFalse(Connect::ready('zz_api.ship'));
        $this->on();
        $this->assertTrue(Connect::ready('zz_api.ship'));
        Http::fake(['api.ship.test/*' => Http::response(['order' => ['id' => 7]], 201)]);
        $reply = Connect::to('zz_api.ship')->post('/orders', ['name' => 'Mona']);
        $this->assertTrue($reply->ok()); $this->assertSame(7, $reply->json('order.id'));
        Http::assertSent(fn ($r) => $r->url() === 'https://api.ship.test/v1/orders' && $r->hasHeader('Authorization', 'Bearer secret-token') && $r['name'] === 'Mona');
        $this->assertStringNotContainsString('secret-token', json_encode(DB::table('connections')->get()).json_encode(DB::table('connection_calls')->get()).json_encode(DB::table('admin_logs')->get()));
        $this->get('/connections/zz_api/ship')->assertOk()->assertDontSee('secret-token')->assertSee('/orders');
        $this->assertSame(1, Call::count());
    }

    public function test_reading_is_tried_again_and_writing_is_not(): void
    {
        $this->on();
        Http::fakeSequence()->pushStatus(503)->pushStatus(503)->push(['ok' => 1]);
        $this->assertTrue(Connect::to('zz_api.ship')->get('/a')->ok());
        $this->assertSame(3, Call::count());
        Http::swap(new \Illuminate\Http\Client\Factory); Http::preventStrayRequests();
        Http::fakeSequence()->pushStatus(503)->push(['ok' => 1]);
        $this->assertSame(503, Connect::to('zz_api.ship')->post('/pay')->status);
        Http::swap(new \Illuminate\Http\Client\Factory); Http::preventStrayRequests();
        Http::fakeSequence()->pushStatus(503)->push(['ok' => 1]);
        $this->assertTrue(Connect::to('zz_api.ship')->once('pay-1')->post('/pay')->ok());
        Http::assertSent(fn ($r) => $r->hasHeader('Idempotency-Key', 'pay-1'));
    }

    public function test_oauth_token_is_fetched_once_and_renewed(): void
    {
        $this->on('oa', ['live' => ['client_id' => 'me', 'client_secret' => 'shh']]);
        $n = 0; $first = true;
        Http::fake(['login.oa.test/*' => function () use (&$n) { return Http::response(['access_token' => 't'.++$n, 'expires_in' => 3600]); },
            'api.oa.test/*' => function ($r) use (&$first) { if ($r->url() === 'https://api.oa.test/late' && $first) { $first = false; return Http::response('', 401); } return Http::response(['ok' => 1]); }]);
        Connect::to('zz_api.oa')->get('/a'); Connect::to('zz_api.oa')->get('/b');
        $this->assertSame(1, $n);
        $this->assertTrue(Connect::to('zz_api.oa')->get('/late')->ok());
        $this->assertSame(2, $n);
    }

    public function test_only_the_public_internet_and_safe_paths(): void
    {
        foreach (['http://a.example.com', 'https://localhost', 'https://127.0.0.1', 'https://10.0.0.5/x', 'https://[::1]', 'https://u:p@a.example.com', 'https://a.example.com:8080', 'https://a.example.com?x=1', 'https://vintidia_core', 'https://2130706433'] as $u) $this->assertFalse(Guard::goodUrl($u), $u);
        foreach (['https://shop.example.com', 'https://shop.example.com/wp-json/v3'] as $u) $this->assertTrue(Guard::goodUrl($u), $u);
        foreach (['orders', '//evil.test/x', '/a/../b', '/a/%2e%2e/b', '/a?x=1', "/a\nb", '/a\\b', '/@x y'] as $p) $this->assertFalse(Guard::goodPath($p), $p);
        $this->assertTrue(Guard::goodPath('/orders/55:cancel'));
        try { (new Guard)->publicIp('localhost'); $this->fail(); } catch (ApiException) { $this->addToAssertionCount(1); }
        $this->on();
        $this->expectException(\InvalidArgumentException::class);
        Connect::to('zz_api.ship')->headers(['authorization' => 'x']);
    }

    public function test_settings_page(): void
    {
        $this->actingAs($this->user('Manager'))->get('/connections')->assertForbidden();
        $this->on();
        $this->put('/connections/zz_api/ship', ['mode' => 'test', 'enabled' => 1])->assertSessionHasErrors('enabled'); // no test token yet
        $this->put('/connections/zz_api/ship', ['mode' => 'live', 'enabled' => 1, 'v' => ['live' => ['token' => '']]])->assertSessionHasNoErrors(); // empty keeps the stored one
        $this->assertTrue(Connect::ready('zz_api.ship'));
        $this->put('/connections/zz_api/own', ['mode' => 'live', 'enabled' => 1, 'v' => ['live' => ['url' => 'https://127.0.0.1', 'user' => 'a', 'password' => 'geheim']]])->assertSessionHasErrors('v.live.url');
        $this->assertStringNotContainsString('geheim', json_encode(session()->all()));
        $this->put('/connections/zz_api/own', ['mode' => 'practice', 'enabled' => 1])->assertSessionHasErrors('mode'); // only in Developer mode
        Http::fake(['*' => Http::response('', 200)]);
        $this->post('/connections/zz_api/ship/test')->assertSessionHas('ok');
        foreach (['en', 'ar', 'it'] as $l) { auth()->user()->forceFill(['locale' => $l])->save(); foreach (['/connections', '/connections/zz_api/ship', '/connections/zz_api/own', '/api-keys/new'] as $u) $this->get($u)->assertOk()->assertDontSee('{{', false); }
        $this->get('/connections/zz_api/nope')->assertNotFound();
    }

    private function hook(array $body, ?string $sig = null, string $id = 'e1')
    {
        $raw = json_encode($body);
        $secret = \App\Sdk\Connection::first()->webhook_secret;
        return $this->call('POST', '/hooks/zz_api/ship', [], [], [], ['HTTP_X_SIG' => $sig ?? 'sha256='.hash_hmac('sha256', $raw, $secret), 'HTTP_X_ID' => $id, 'CONTENT_TYPE' => 'application/json'], $raw);
    }

    public function test_webhook_is_checked_and_handled_once(): void
    {
        $this->postJson('/hooks/zz_api/ship', [])->assertNotFound();
        $this->on(); auth()->logout();
        $this->hook(['order' => 1], 'sha256=bad')->assertStatus(401);
        $this->hook(['order' => 1], '')->assertStatus(401);
        $this->assertSame([], ZzApiProvider::$seen);
        $this->hook(['order' => 1])->assertOk();
        $this->hook(['order' => 1])->assertOk()->assertJson(['status' => 'already_done']);
        $this->assertSame([1], ZzApiProvider::$seen);
        // a failed event leaves nothing behind and may be sent again
        ZzApiProvider::$fail = true; $rows = DB::table('cache')->where('key', 'like', 'zz-%')->count();
        $this->hook(['order' => 2], null, 'e2')->assertStatus(500);
        $this->assertSame($rows, DB::table('cache')->where('key', 'like', 'zz-%')->count());
        ZzApiProvider::$fail = false;
        $this->hook(['order' => 2], null, 'e2')->assertOk();
        $this->assertSame([1, 2], ZzApiProvider::$seen);
        app(Manager::class)->disable('zz_api');
        $this->hook(['order' => 3], null, 'e3')->assertNotFound();
    }

    public function test_api_keys(): void
    {
        app(Manager::class)->install('projects');
        $this->getJson('/api/v1/projects')->assertStatus(401);
        $this->actingAs($this->user());
        $this->post('/api-keys', ['name' => 'Shop', 'scopes' => ['users.manage'], 'days' => '30'])->assertSessionHasErrors('scopes.0');
        $this->post('/api-keys', ['name' => 'Shop', 'scopes' => ['projects.view'], 'days' => '30'])->assertRedirect('/connections');
        $key = session('key'); $this->get('/connections')->assertSee($key); $this->get('/connections')->assertDontSee($key);
        $this->assertStringNotContainsString($key, json_encode(DB::table('api_keys')->get()));
        auth()->logout();
        $h = ['Authorization' => "Bearer $key"];
        $this->getJson('/api/v1/projects', $h)->assertOk()->assertJson(['data' => [], 'total' => 0]);
        $this->getJson('/api/v1/projects/9', $h)->assertNotFound();
        [$k2, $p2] = ApiKey::make('x', ['zz_api.view'], null, null);
        $this->getJson('/api/v1/projects', ['Authorization' => "Bearer $p2"])->assertForbidden();
        // an address that names no permission is closed
        Route::get('api/v1/open', fn () => 'x')->middleware(\App\Http\Middleware\ApiKeyAuth::class);
        $this->getJson('/api/v1/open', $h)->assertForbidden();
        $this->travel(31)->days(); $this->getJson('/api/v1/projects', $h)->assertStatus(401); $this->travelBack();
        $this->actingAs($this->user())->delete('/api-keys/'.ApiKey::where('name', 'Shop')->value('id'));
        $this->getJson('/api/v1/projects', $h)->assertStatus(401);
    }

    public function test_uninstall_removes_the_connections(): void
    {
        $this->on();
        app(Manager::class)->uninstall('zz_api', 'zz_api');
        $this->assertSame(0, DB::table('connections')->count());
    }

    /* ---------- checks and Developer mode, with the example plugin ---------- */

    private function example(?callable $change = null): UploadedFile
    {
        File::deleteDirectory($this->dev);
        File::copyDirectory(is_dir('/examples/Rates') ? '/examples/Rates' : base_path('../examples/Rates'), $this->dev.'/Rates');
        if ($change) $change($this->dev.'/Rates');
        $zip = $this->dev.'/'.uniqid().'.zip';
        $z = new \ZipArchive; $z->open($zip, \ZipArchive::CREATE);
        foreach (File::allFiles($this->dev.'/Rates', true) as $f) $z->addFile($f->getPathname(), 'Rates/'.$f->getRelativePathname());
        $z->close();
        $this->app->instance(VirusScanner::class, new FakeScanner);
        return new UploadedFile($zip, 'Rates.zip', 'application/zip', null, true);
    }

    private function failed(UploadedFile $f): array
    {
        $r = app(PluginInspector::class)->inspect($f->getRealPath(), 'Rates.zip');
        return array_column(array_filter($r['checks'], fn ($c) => $c['ok'] === false), 'label');
    }

    public function test_upload_checks_know_the_sdk(): void
    {
        $this->assertSame([], $this->failed($this->example()));
        $c = fn ($d) => "$d/Http/Controllers/RateController.php";
        $swap = fn (string $a, string $b) => fn ($d) => File::put($c($d), str_replace($a, $b, File::get($c($d))));
        $own = 'Uses only its own connections'; $out = 'Contacts other servers only through the connection SDK';
        $this->assertSame([$own], $this->failed($this->example($swap("'rates.open')->get", "'zz_api.ship')->get"))));
        $this->assertSame([$own], $this->failed($this->example($swap("Connect::to('rates.open')", 'Connect::to($x)'))));
        $this->assertSame([$own], $this->failed($this->example($swap('use App\Sdk\Connect;', "use App\Sdk\Connect;\nuse App\Sdk\Connection;"))));
        $this->assertSame([$out], $this->failed($this->example($swap('use App\Sdk\Connect;', "use App\Sdk\Connect;\nuse Illuminate\Support\Facades\Http as H;"))));
        $this->assertContains('module.json is complete and correct', $this->failed($this->example(fn ($d) => File::put("$d/module.json", str_replace('https://open.er-api.com/v6', 'http://10.0.0.1', File::get("$d/module.json"))))));
    }

    public function test_developer_mode_is_off_by_default(): void
    {
        $this->actingAs($this->user());
        $this->get('/developer')->assertNotFound();
        $this->get('/')->assertDontSee('/developer"', false)->assertDontSee('Developer mode is on');
        $this->on();
        $this->post('/connections/zz_api/ship/event', ['body' => '{"order":5}'])->assertNotFound();
        $this->assertNotEmpty($this->failed($this->example(fn ($d) => File::delete("$d/lang/it.json"))));
    }

    public function test_practice_answers_and_events(): void
    {
        config(['core.dev' => true]);
        $this->on('ship', [], 'practice');
        $this->assertSame('on the way', Connect::to('zz_api.ship')->get('/orders/5')->json('state'));
        $this->assertSame(404, Connect::to('zz_api.ship')->get('/other')->status);
        $this->post('/connections/zz_api/ship/event', ['body' => '{"order":5}'])->assertSessionHas('ok');
        $this->assertSame([5], ZzApiProvider::$seen);
        ZzApiProvider::$fail = true;
        $this->post('/connections/zz_api/ship/event', ['body' => '{"order":6}'])->assertSessionHasErrors('event');
        $this->get('/developer')->assertOk()->assertSee('RuntimeException')->assertSee('Developer mode is on');
        config(['core.dev' => false]);
        $this->assertFalse(Connect::ready('zz_api.ship')); // never practice answers on a normal system
    }

    public function test_drafts_reload_and_start_again(): void
    {
        config(['core.dev' => true]);
        $this->actingAs($this->user());
        $draft = fn () => $this->example(fn ($d) => [File::delete("$d/lang/it.json"), File::deleteDirectory("$d/tests")]);
        $this->assertSame([], $this->failed($draft()));
        $send = function (UploadedFile $f) {
            preg_match('/name="token" value="([A-Za-z0-9]{40})"/', $this->post('/plugin-upload', ['plugin' => $f])->assertOk()->assertSee('before publishing')->getContent(), $m);
            $this->post('/plugin-upload/install', ['token' => $m[1]])->assertSessionHas('ok');
        };
        $send($draft());
        $this->get('/modules')->assertSee('Draft'); $this->get('/rates')->assertOk();
        // the same version again, with a new table change
        $send($this->example(fn ($d) => [File::delete("$d/lang/it.json"), File::put("$d/database/migrations/2026_12_14_100002_rates_more.php", "<?php\nuse Illuminate\\Database\\Migrations\\Migration;\nuse Illuminate\\Database\\Schema\\Blueprint;\nuse Illuminate\\Support\\Facades\\Schema;\nreturn new class extends Migration { public function up(): void { Schema::create('rates_more', fn (Blueprint \$t) => \$t->id()); } public function down(): void { Schema::dropIfExists('rates_more'); } };")]));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('rates_more'));
        DB::table('rates_items')->insert(['code' => 'EGP', 'rate' => 1]);
        $this->put('/connections/rates/open', ['mode' => 'practice', 'enabled' => 1]);
        $this->post('/developer/rates/again')->assertSessionHas('ok');
        $this->assertSame(0, DB::table('rates_items')->count());
        $this->assertTrue(Connect::ready('rates.open'));
        // danger still stops a draft
        $this->assertNotEmpty($this->failed($this->example(fn ($d) => File::append("$d/api.php", "\nshell_exec('ls');"))));
        $this->get('/developer/rates/check')->assertOk()->assertSee('before publishing')->assertSee('Nothing was installed or changed');
    }

    public function test_plugins_from_the_developer_folder(): void
    {
        $this->example();
        config(['core.dev_plugins_path' => $this->dev]);
        app(Modules::class)->forgetFound();
        $this->assertNull(app(Modules::class)->get('rates')); // ignored on a normal system
        config(['core.dev' => true]);
        app(Modules::class)->forgetFound();
        $this->assertSame($this->dev.'/Rates', app(Modules::class)->get('rates')->path);
        $this->artisan('module:check rates')->expectsOutputToContain('Ready to publish.')->assertSuccessful();
        $this->assertFileExists($this->dev.'/Rates/module.json');
    }
}
