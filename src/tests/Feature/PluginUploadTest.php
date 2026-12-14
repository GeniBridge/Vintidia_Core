<?php

namespace Tests\Feature;

use App\Models\AdminLog;
use App\Models\Role;
use App\Models\User;
use App\Modules\Modules;
use App\Modules\PluginInspector;
use App\Modules\VirusScanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Stands in for ClamAV. */
class FakeScanner extends VirusScanner
{
    public function __construct(public bool $on = true, public ?string $finds = null) {}
    public function available(): bool { return $this->on; }
    public function scan(string $file): ?string { if (! $this->on) throw new \RuntimeException('The virus scanner is not set up (CLAMAV_HOST).'); return $this->finds; }
}

class PluginUploadTest extends TestCase
{
    use RefreshDatabase;

    private string $work;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->clean();
        $this->work = sys_get_temp_dir().'/vx-plugin-zips-'.getmypid();
        File::ensureDirectoryExists($this->work);
        $this->app->instance(VirusScanner::class, new FakeScanner);
        $this->actingAs($this->super());
    }

    protected function tearDown(): void
    {
        $this->clean();
        File::deleteDirectory($this->work);
        parent::tearDown();
    }

    private function clean(): void
    {
        File::deleteDirectory(config('core.plugins_path'));
        File::deleteDirectory(config('core.plugin_uploads_path'));
    }

    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user, $guard = null)
    {
        $this->flushSession();
        return parent::actingAs($user, $guard);
    }

    private function super(string $role = 'Super admin'): User
    {
        static $n = 0;
        $u = User::create(['name' => 'P'.++$n, 'email' => "p$n@example.com", 'password' => 'long-password-1', 'is_active' => true]);
        $u->roles()->sync(Role::where('name', $role)->pluck('id'));
        return $u->fresh();
    }

    /** A plugin "Notes" made from the Projects template; $change edits its files before zipping. */
    private function zip(?callable $change = null, string $folder = 'Notes', array $extra = []): UploadedFile
    {
        $src = base_path('modules/Projects');
        $dir = $this->work.'/src-'.uniqid();
        $lower = strtolower($folder); $one = rtrim($folder, 's'); $lone = strtolower($one);
        $map = ['Projects' => $folder, 'projects' => $lower, 'Project' => $one, 'project' => $lone];
        foreach (File::allFiles($src) as $f) {
            $rel = strtr($f->getRelativePathname(), $map);
            File::ensureDirectoryExists(dirname("$dir/$folder/$rel"));
            file_put_contents("$dir/$folder/$rel", strtr($f->getContents(), $map));
        }
        if ($change) $change("$dir/$folder");
        $zip = $this->work.'/'.uniqid().'.zip';
        $z = new \ZipArchive; $z->open($zip, \ZipArchive::CREATE);
        foreach (File::allFiles($dir, true) as $f) $z->addFile($f->getPathname(), str_replace('\\', '/', $f->getRelativePathname()));
        foreach ($extra as $name => $content) $z->addFromString($name, $content);
        $z->close();
        return new UploadedFile($zip, "$folder.zip", 'application/zip', null, true);
    }

    private function manifest(string $dir, array $set): void
    {
        $j = json_decode(file_get_contents("$dir/module.json"), true);
        file_put_contents("$dir/module.json", json_encode(array_merge($j, $set), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    private function staged(): array { return glob(config('core.plugin_uploads_path').'/*') ?: []; }

    private function rejected(UploadedFile $file, string $failedCheck, bool $alreadyInstalled = false): void
    {
        $this->post('/plugin-upload', ['plugin' => $file])->assertOk()->assertSee('The plugin was not installed')->assertSee($failedCheck)->assertDontSee('name="token"', false);
        $this->assertSame([], $this->staged(), 'nothing of a rejected upload is kept');
        if ($alreadyInstalled) return;
        $this->assertDirectoryDoesNotExist(config('core.plugins_path').'/Notes');
        $this->assertNull(app(Modules::class)->get('notes'));
    }

    private function token(string $html): string
    {
        preg_match('/name="token" value="([A-Za-z0-9]{40})"/', $html, $m);
        return $m[1];
    }

    public function test_a_good_plugin_is_checked_installed_and_works(): void
    {
        $html = $this->post('/plugin-upload', ['plugin' => $this->zip()])->assertOk()->assertSee('checks passed')->assertDontSee('check failed')->getContent();
        $this->assertCount(1, $this->staged());
        $this->post('/plugin-upload/install', ['token' => $this->token($html)])->assertRedirect('/modules')->assertSessionHas('ok');

        $this->assertSame([], $this->staged());
        $this->assertFileExists(config('core.plugins_path').'/Notes/module.json');
        $this->assertTrue(app(Modules::class)->enabled('notes'));
        $this->assertTrue(app(Modules::class)->uploaded('notes'));
        $this->get('/notes')->assertOk()->assertSee('Notes');
        $this->assertTrue(AdminLog::where('action', 'Uploaded plugin')->exists());
        $this->get('/modules')->assertOk()->assertSee('Uploaded');
    }

    public function test_a_newer_version_updates_and_the_same_version_is_refused(): void
    {
        $html = $this->post('/plugin-upload', ['plugin' => $this->zip(fn ($d) => $this->manifest($d, ['version' => '1.0.0']))])->getContent();
        $this->post('/plugin-upload/install', ['token' => $this->token($html)]);

        $this->rejected($this->zip(fn ($d) => $this->manifest($d, ['version' => '1.0.0'])), 'Newer than the installed version', alreadyInstalled: true);
        $this->assertTrue(app(Modules::class)->installed('notes'), 'the installed plugin is untouched');
        $this->assertFileExists(config('core.plugins_path').'/Notes/module.json');

        $html = $this->post('/plugin-upload', ['plugin' => $this->zip(fn ($d) => $this->manifest($d, ['version' => '1.1.0']))])->assertSee('can be updated')->getContent();
        $this->post('/plugin-upload/install', ['token' => $this->token($html)])->assertSessionHas('ok');
        $this->assertSame('1.1.0', app(Modules::class)->installedVersion('notes'));
    }

    public function test_not_a_zip(): void
    {
        $f = $this->work.'/x.zip'; file_put_contents($f, 'hello');
        $this->post('/plugin-upload', ['plugin' => new UploadedFile($f, 'Notes.zip', 'application/zip', null, true)])->assertSee('The file is a .zip archive')->assertSee('The plugin was not installed');
        $this->assertSame([], $this->staged());
    }

    public function test_unsafe_paths(): void
    {
        $this->rejected($this->zip(null, 'Notes', ['../evil.php' => '<?php echo 1;']), 'File names are safe');
    }

    public function test_missing_files(): void
    {
        $this->rejected($this->zip(fn ($d) => unlink("$d/lang/ar.json")), 'No required file is missing');
        $this->rejected($this->zip(fn ($d) => File::deleteDirectory("$d/tests")), 'No required file is missing');
        $this->rejected($this->zip(fn ($d) => unlink("$d/module.json")), 'module.json is present and readable');
    }

    public function test_every_shown_text_needs_arabic_and_italian(): void
    {
        $empty = fn ($d) => [file_put_contents("$d/lang/ar.json", '{}'), file_put_contents("$d/lang/it.json", '{}')];
        $this->rejected($this->zip($empty), 'Every text the plugin shows has Arabic and Italian');
        // a new text in a page, a menu label and a card title, each without translation
        $this->rejected($this->zip(fn ($d) => file_put_contents("$d/resources/views/index.blade.php", "{{ __('A brand new text') }}", FILE_APPEND)), 'A brand new text');
        $this->rejected($this->zip(fn ($d) => file_put_contents("$d/NotesServiceProvider.php", str_replace("'All notes'", "'Every note'", file_get_contents("$d/NotesServiceProvider.php")))), 'Every note');
        // an empty translation counts as missing
        $this->rejected($this->zip(function ($d) { $j = json_decode(file_get_contents("$d/lang/it.json"), true); $j[array_key_first($j)] = ''; file_put_contents("$d/lang/it.json", json_encode($j)); }), 'Every text the plugin shows has Arabic and Italian');
    }

    public function test_file_types(): void
    {
        $this->rejected($this->zip(fn ($d) => file_put_contents("$d/run.sh", "#!/bin/sh\nrm -rf /")), 'Only allowed file types');
        $this->rejected($this->zip(fn ($d) => file_put_contents("$d/resources/logo.png", '<?php system("id");')), 'Each file is the type its name says');
        $this->rejected($this->zip(fn ($d) => file_put_contents("$d/resources/a.svg", '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')), 'Images contain no scripts');
    }

    public function test_dangerous_code(): void
    {
        $ctrl = fn ($d) => "$d/Http/Controllers/NoteController.php";
        $this->rejected($this->zip(fn ($d) => file_put_contents($ctrl($d), str_replace('public function index(', "public function x() { return shell_exec('id'); }\n    public function index(", file_get_contents($ctrl($d))))), 'No system commands');
        $this->rejected($this->zip(fn ($d) => file_put_contents($ctrl($d), str_replace('public function index(', "public function x() { return \$_GET['a']; }\n    public function index(", file_get_contents($ctrl($d))))), 'No direct use of request data');
        $this->rejected($this->zip(fn ($d) => file_put_contents("$d/resources/views/index.blade.php", file_get_contents("$d/resources/views/index.blade.php").'@php exec("id") @endphp')), 'No system commands');
        $this->rejected($this->zip(fn ($d) => file_put_contents($ctrl($d), str_replace('public function index(', "public function x() { return \\Illuminate\\Support\\Facades\\Http::get('https://example.com'); }\n    public function index(", file_get_contents($ctrl($d))))), 'Contacts other servers only through the connection SDK');
        $this->rejected($this->zip(fn ($d) => file_put_contents($ctrl($d), "<?php\nnamespace Modules\\Notes\\Http\\Controllers;\nclass NoteController {\n")), 'PHP code has no syntax errors');
        $this->rejected($this->zip(fn ($d) => file_put_contents("$d/Models/Other.php", "<?php\nnamespace App\\Models;\nclass Other {}\n")), 'own namespace');
        $migration = fn ($d) => glob("$d/database/migrations/*.php")[0];
        $this->rejected($this->zip(fn ($d) => file_put_contents($migration($d), str_replace("dropIfExists('notes')", "dropIfExists('users')", file_get_contents($migration($d))))), 'Touches only its own tables');
    }

    public function test_viruses(): void
    {
        $this->app->instance(VirusScanner::class, new FakeScanner(true, 'Eicar-Test-Signature'));
        $this->rejected($this->zip(), 'Eicar-Test-Signature');
        $this->app->instance(VirusScanner::class, new FakeScanner(false));
        $this->rejected($this->zip(), 'The virus scan could not be done');
        $this->get('/modules')->assertSee('The virus scanner is not set up on this server');
    }

    public function test_compatibility(): void
    {
        $this->rejected($this->zip(fn ($d) => $this->manifest($d, ['core' => '>=2.0'])), 'Works with this core version');
        $this->rejected($this->zip(fn ($d) => $this->manifest($d, ['requires' => ['invoices' => '>=1.0']])), 'invoices is not available');
        app(\App\Modules\Manager::class)->install('projects');
        $this->rejected($this->zip(fn ($d) => $this->manifest($d, ['conflicts' => ['projects']])), 'Cannot be installed together with: projects');
    }

    public function test_a_plugin_that_comes_with_the_system_cannot_be_replaced(): void
    {
        $this->post('/plugin-upload', ['plugin' => $this->zip(null, 'Projects')])->assertSee('comes with the system and cannot be replaced');
        $this->assertSame([], $this->staged());
    }

    public function test_only_super_admin_and_files_of_uploaded_plugins_can_be_deleted(): void
    {
        $html = $this->post('/plugin-upload', ['plugin' => $this->zip()])->getContent();
        $this->post('/plugin-upload/install', ['token' => $this->token($html)]);
        $this->delete('/modules/notes/files')->assertSessionHasErrors('module'); // installed: uninstall first
        $this->delete('/modules/projects/files')->assertSessionHasErrors('module'); // comes with the system
        $this->delete('/modules/notes', ['confirm' => 'notes'])->assertSessionHas('ok');
        $this->delete('/modules/notes/files')->assertSessionHas('ok');
        $this->assertDirectoryDoesNotExist(config('core.plugins_path').'/Notes');

        $this->post('/plugin-upload/install', ['token' => str_repeat('a', 40)])->assertSessionHasErrors('module');
        $this->actingAs($this->super('Manager'));
        $this->post('/plugin-upload', ['plugin' => $this->zip()])->assertForbidden();
        $this->assertSame([], $this->staged());
    }
}
