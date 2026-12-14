<?php

namespace App\Modules;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Checks a plugin .zip before it may be installed: file format, archive safety, missing files, file types,
 * code safety, viruses (ClamAV) and compatibility with this system. Any failed check stops the install and
 * everything uploaded is deleted at once. A plugin that passes is kept in a staging folder until it is installed.
 *
 * The same checks will be used for plugins downloaded from the marketplace (later): inspect() takes a local .zip.
 */
class PluginInspector
{
    /** File types a plugin may contain. */
    public const ALLOWED = ['php', 'json', 'md', 'txt', 'svg', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'css', 'js', 'csv'];

    /** Functions a plugin may not call: system commands, code from strings, raw files, network, hiding code. */
    public const FORBIDDEN = [
        'exec', 'shell_exec', 'system', 'passthru', 'proc_open', 'popen', 'pcntl_exec', 'pcntl_fork', 'assert', 'create_function',
        'call_user_func', 'call_user_func_array', 'forward_static_call', 'forward_static_call_array', 'register_shutdown_function', 'register_tick_function',
        'dl', 'putenv', 'getenv', 'env', 'ini_set', 'ini_alter', 'ini_restore', 'set_include_path', 'apache_setenv', 'phpinfo', 'highlight_file', 'show_source',
        'base64_decode', 'gzinflate', 'gzuncompress', 'gzdecode', 'str_rot13', 'convert_uudecode', 'hex2bin', 'unserialize', 'extract', 'parse_str',
        'fopen', 'fwrite', 'fputs', 'file_put_contents', 'file_get_contents', 'file', 'readfile', 'fpassthru', 'tmpfile', 'tempnam', 'unlink', 'rmdir', 'mkdir',
        'rename', 'copy', 'symlink', 'link', 'chmod', 'chown', 'chgrp', 'touch', 'move_uploaded_file', 'parse_ini_file', 'glob', 'scandir', 'opendir', 'readdir',
        'curl_init', 'curl_exec', 'curl_multi_exec', 'fsockopen', 'pfsockopen', 'stream_socket_client', 'stream_socket_server', 'socket_create', 'mail',
    ];

    /** Allowed in a plugin's tests only (reading its own translation files). */
    private const TESTS_MAY = ['file_get_contents', 'file'];

    private const SUPERGLOBALS = ['$_GET', '$_POST', '$_REQUEST', '$_COOKIE', '$_FILES', '$_SERVER', '$_ENV', '$_SESSION', '$GLOBALS'];

    private const IGNORED = ['__MACOSX/', '.DS_Store', 'Thumbs.db'];

    /** In Developer mode a draft may still miss these; they are listed as "before publishing". Safety, code and virus checks always count. */
    private const DRAFT_MAY = ['No required file is missing', 'Translations are complete (Arabic and Italian)', 'Every text the plugin shows has Arabic and Italian', 'Newer than the installed version'];

    private array $checks = [];
    private bool $strict = true;
    private bool $inPlace = false;

    public function __construct(private Modules $modules, private VirusScanner $scanner) {}

    public static function stagingDir(): string { return rtrim((string) config('core.plugin_uploads_path'), '/'); }

    /**
     * @return array{ok: bool, checks: array<int, array{group: string, label: string, ok: bool|string|null, detail: string}>, manifest: ?array, folder: ?string, action: ?string, token: ?string}
     */
    public function inspect(string $zip, string $originalName): array
    {
        $this->strict = $this->inPlace || ! config('core.dev');
        $this->checks = [];
        $this->cleanOld();
        $token = Str::random(40);
        $stage = self::stagingDir()."/$token";
        $manifest = null; $folder = null; $action = null;

        try {
            // 1. Format
            $isZip = strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) === 'zip' && @file_get_contents($zip, false, null, 0, 4) === "PK\x03\x04";
            $this->add('Format', 'The file is a .zip archive', $isZip, $isZip ? '' : __('Only .zip files can be uploaded.'));
            $size = (int) @filesize($zip);
            $this->add('Format', 'The file is not too big', $size > 0 && $size <= config('core.plugin_max_mb') * 1048576, __(':size MB; the limit is :max MB.', ['size' => round($size / 1048576, 1), 'max' => config('core.plugin_max_mb')]));
            $z = new \ZipArchive;
            $zOpen = $isZip && $z->open($zip, \ZipArchive::RDONLY) === true;
            $opened = $zOpen && $z->numFiles > 0;
            $this->add('Format', 'The archive opens and is not damaged', $opened, $opened ? '' : __('The archive cannot be read.'));
            if (! $this->passed()) return $this->result(false);

            // 2. Archive safety (before anything is unpacked)
            $entries = []; $total = 0; $bad = []; $encrypted = false; $bomb = false;
            for ($i = 0; $i < $z->numFiles; $i++) {
                $st = $z->statIndex($i);
                $name = (string) $st['name'];
                if ($this->ignored($name)) continue;
                $total += $st['size'];
                if (($st['encryption_method'] ?? 0) !== 0) $encrypted = true;
                if ($st['size'] > 1048576 && $st['comp_size'] > 0 && $st['size'] / $st['comp_size'] > 100) $bomb = true;
                $z->getExternalAttributesIndex($i, $os, $attr);
                $link = $os === \ZipArchive::OPSYS_UNIX && (($attr >> 16) & 0170000) === 0120000;
                if ($link || ! $this->safeName($name)) $bad[] = $name;
                $entries[$i] = $name;
            }
            $this->add('Safety', 'Not too many files', count($entries) <= 1000, __(':n files; the limit is 1000.', ['n' => count($entries)]));
            $this->add('Safety', 'Not too big when unpacked', $total <= 50 * 1048576 && ! $bomb, $bomb ? __('A file grows far too much when unpacked (archive bomb).') : __(':size MB unpacked; the limit is 50 MB.', ['size' => round($total / 1048576, 1)]));
            $this->add('Safety', 'No password-protected files', ! $encrypted, $encrypted ? __('Encrypted files cannot be checked.') : '');
            $this->add('Safety', 'File names are safe', ! $bad, $bad ? __('Unsafe paths or links: :list', ['list' => $this->list($bad)]) : '');
            if (! $this->passed()) return $this->result(false);

            // 3. Structure and missing files
            $tops = array_unique(array_map(fn ($n) => explode('/', $n, 2)[0], $entries));
            $rootFiles = array_filter($entries, fn ($n) => ! str_contains(rtrim($n, '/'), '/') && ! str_ends_with($n, '/'));
            $one = count($tops) === 1 && ! $rootFiles;
            $this->add('Files', 'One plugin folder at the top of the archive', $one, $one ? '' : __('The archive must contain exactly one folder, for example Customers/, with all the files inside it.'));
            if (! $this->passed()) return $this->result(false);
            $folder = reset($tops);
            $goodFolder = (bool) preg_match('/^[A-Z][A-Za-z]{2,30}$/', $folder);
            $this->add('Files', 'The folder name is valid', $goodFolder, $goodFolder ? $folder : __(':name: letters only, starting with a capital (Customers).', ['name' => $folder]));
            if (! $this->passed()) return $this->result(false);

            File::ensureDirectoryExists($stage, 0750);
            foreach ($entries as $i => $name) {
                if (str_ends_with($name, '/')) { File::ensureDirectoryExists("$stage/$name", 0750); continue; }
                File::ensureDirectoryExists(dirname("$stage/$name"), 0750);
                $in = $z->getStream($name);
                $out = fopen("$stage/$name", 'wb');
                stream_copy_to_stream($in, $out, 5 * 1048576 + 1);
                fclose($in); fclose($out);
            }
            $z->close(); $zOpen = false;
            $dir = "$stage/$folder";

            $manifest = $this->checkManifest($dir, $folder);
            $this->checkRequiredFiles($dir, $manifest);
            $this->checkFileTypes($dir);
            if (! $this->passed()) return $this->result(false);

            // 4. Code safety
            $this->checkCode($dir, $folder, $manifest['name']);
            $this->checkConnections($dir, $manifest);

            // 5. Viruses and malware
            try {
                $found = $this->scanner->scan($zip);
                $this->add('Virus', 'No virus or malware found (ClamAV)', $found === null, $found ? __('Found: :name', ['name' => $found]) : '');
            } catch (\Throwable $e) {
                if ($this->inPlace) $this->checks[] = ['group' => 'Virus', 'label' => 'No virus or malware found (ClamAV)', 'ok' => null, 'detail' => __('There is no virus scanner here; the plugin is scanned when it is uploaded.')];
                else $this->add('Virus', 'No virus or malware found (ClamAV)', false, __('The virus scan could not be done: :error', ['error' => $e->getMessage()]));
            }

            // 6. Compatibility with this system
            $action = $this->checkCompatibility($manifest, $folder);

            if (! $this->passed()) return $this->result(false);
            file_put_contents("$stage/report.json", json_encode(['folder' => $folder, 'name' => $manifest['name'], 'version' => $manifest['version'], 'action' => $action, 'draft' => $this->draft(), 'at' => time()]));
            return $this->result(true, $manifest, $folder, $action, $token);
        } finally {
            if (! empty($zOpen)) $z->close();
            if (! $this->passed()) File::deleteDirectory($stage); // any issue: nothing is kept
        }
    }

    /** Every check a published plugin must pass, for a plugin folder that is being written. Nothing is installed. */
    public function inspectFolder(string $dir): array
    {
        $zip = tempnam(sys_get_temp_dir(), 'vxp');
        $z = new \ZipArchive; $z->open($zip, \ZipArchive::OVERWRITE);
        foreach (File::allFiles($dir, true) as $f) $z->addFile($f->getPathname(), basename($dir).'/'.$f->getRelativePathname());
        $z->close();
        $this->inPlace = true;
        try {
            $report = $this->inspect($zip, basename($dir).'.zip');
            if ($report['token']) File::deleteDirectory(self::stagingDir()."/{$report['token']}");
            return ['token' => null] + $report;
        } finally { $this->inPlace = false; @unlink($zip); }
    }

    private function draft(): bool { return in_array('later', array_column($this->checks, 'ok'), true); }

    /* ---------- checks ---------- */

    private function checkManifest(string $dir, string $folder): ?array
    {
        $j = is_file("$dir/module.json") ? json_decode((string) file_get_contents("$dir/module.json"), true) : null;
        $this->add('Files', 'module.json is present and readable', is_array($j), is_array($j) ? '' : __('module.json is missing or is not valid JSON.'));
        if (! is_array($j)) return null;
        $problems = [];
        $name = strtolower($folder);
        if (($j['name'] ?? null) !== $name) $problems[] = __('"name" must be ":name" (the folder name in lower case)', ['name' => $name]);
        foreach (['title', 'description', 'core', 'provider', 'icon'] as $k) if (! is_string($j[$k] ?? null) || ($k !== 'description' && trim($j[$k]) === '')) $problems[] = __('":field" is missing', ['field' => $k]);
        if (! preg_match('/^\d+\.\d+\.\d+$/', (string) ($j['version'] ?? ''))) $problems[] = __('"version" must look like 1.0.0');
        if (isset($j['requires']) && (! is_array($j['requires']) || array_is_list($j['requires']) && $j['requires'] !== [])) $problems[] = __('"requires" must be an object: {"plugin": ">=1.0"}');
        if (isset($j['conflicts']) && (! is_array($j['conflicts']) || ! array_is_list($j['conflicts']))) $problems[] = __('"conflicts" must be a list');
        if (isset($j['menu']['place']) && ! in_array($j['menu']['place'], ['top', 'users', 'tools', 'settings'], true)) $problems[] = __('"menu.place" must be top, users, tools or settings');
        if (isset($j['connections'])) foreach (\App\Sdk\Spec::problems($j['connections']) as $x) $problems[] = str_starts_with($x, '"') ? $x : __('":field" is missing or wrong (docs/SDK.md)', ['field' => $x]);
        if (is_string($j['icon'] ?? null) && ! is_file(resource_path('svg/'.basename($j['icon']).'.svg'))) $problems[] = __('icon ":icon" does not exist in the core', ['icon' => $j['icon']]);
        if (is_string($j['provider'] ?? null) && ! preg_match('/^Modules\\\\'.$folder.'\\\\([A-Z][A-Za-z0-9]*ServiceProvider)$/', $j['provider'], $pm)) $problems[] = __('"provider" must be Modules\\:folder\\…ServiceProvider', ['folder' => $folder]);
        elseif (isset($pm[1]) && ! is_file("$dir/{$pm[1]}.php")) $problems[] = __('the provider file :file is missing', ['file' => "{$pm[1]}.php"]);
        $this->add('Files', 'module.json is complete and correct', ! $problems, implode('; ', $problems));
        return $j + ['name' => $name];
    }

    private function checkRequiredFiles(string $dir, ?array $m): void
    {
        $missing = [];
        foreach (['routes.php', 'lang/ar.json', 'lang/it.json', 'CHANGELOG.md'] as $f) if (! is_file("$dir/$f")) $missing[] = $f;
        if (! glob("$dir/tests/*Test.php")) $missing[] = 'tests/…Test.php';
        $this->add('Files', 'routes.php is present', ! in_array('routes.php', $missing, true));
        $this->add('Files', 'No required file is missing', ! $missing, $missing ? __('Missing: :list', ['list' => implode(', ', $missing)]) : 'routes.php, lang/ar.json, lang/it.json, CHANGELOG.md, tests/');

        $ar = is_file("$dir/lang/ar.json") ? json_decode((string) file_get_contents("$dir/lang/ar.json"), true) : null;
        $it = is_file("$dir/lang/it.json") ? json_decode((string) file_get_contents("$dir/lang/it.json"), true) : null;
        $valid = is_array($ar) && is_array($it) && collect([...$ar, ...$it])->every(fn ($v) => is_string($v));
        $diff = $valid ? array_merge(array_diff_key($ar, $it), array_diff_key($it, $ar)) : [];
        $this->add('Files', 'Translations are complete (Arabic and Italian)', $valid && ! $diff, ! $valid ? __('lang/ar.json and lang/it.json must be JSON objects of texts.') : ($diff ? __('Not in both languages: :list', ['list' => $this->list(array_keys($diff))]) : ''));
        if ($valid) $this->checkTextsTranslated($dir, $m, $ar, $it);
    }

    /**
     * Every text the plugin shows (titles, menu links, search, dashboard cards, __() in code and pages)
     * must have Arabic and Italian, in the plugin's lang files or the core's.
     */
    private function checkTextsTranslated(string $dir, ?array $m, array $ar, array $it): void
    {
        $texts = array_filter([$m['title'] ?? '', $m['description'] ?? ''], fn ($t) => is_string($t) && trim($t) !== '');
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $f) {
            $rel = substr($f->getPathname(), strlen($dir) + 1);
            if (! str_ends_with($rel, '.php') || str_starts_with($rel, 'tests/') || str_starts_with($rel, 'database/')) continue;
            $code = (string) file_get_contents($f->getPathname());
            if (str_ends_with($rel, '.blade.php')) {
                try { $code = \Illuminate\Support\Facades\Blade::compileString($code); } catch (\Throwable) { continue; }
            }
            array_push($texts, ...$this->shownTexts($code));
        }
        $coreAr = json_decode((string) @file_get_contents(lang_path('ar.json')), true) ?: [];
        $coreIt = json_decode((string) @file_get_contents(lang_path('it.json')), true) ?: [];
        $has = fn (array $plugin, array $core, string $t) => trim((string) ($plugin[$t] ?? $core[$t] ?? '')) !== '';
        $missing = array_values(array_unique(array_filter($texts, fn ($t) => ! $has($ar, $coreAr, $t) || ! $has($it, $coreIt, $t))));
        $this->add('Files', 'Every text the plugin shows has Arabic and Italian', ! $missing,
            $missing ? __(':n texts have no translation: :list', ['n' => count($missing), 'list' => $this->list($missing)]) : __(':n texts checked.', ['n' => count(array_unique($texts))]));
    }

    /** Literal texts passed to __(), trans(), trans_choice(), ->menu() (label), ->search() (label), ->card() (title). */
    private function shownTexts(string $code): array
    {
        try { $tokens = token_get_all($code); } catch (\Throwable) { return []; }
        $calls = ['__' => 0, 'trans' => 0, 'trans_choice' => 0, 'menu' => 1, 'search' => 0, 'card' => 5];
        $tokens = array_values(array_filter($tokens, fn ($t) => ! is_array($t) || ! in_array($t[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)));
        $out = [];
        foreach ($tokens as $i => $t) {
            if (! is_array($t) || $t[0] !== T_STRING || ! isset($calls[$t[1]]) || ($tokens[$i + 1] ?? null) !== '(') continue;
            $prev = $tokens[$i - 1] ?? null;
            $method = is_array($prev) && in_array($prev[0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR], true);
            if (in_array($t[1], ['menu', 'search', 'card'], true) !== $method) continue; // helpers are functions, connection points are methods
            if (! $method && is_array($prev) && in_array($prev[0], [T_FUNCTION, T_DOUBLE_COLON, T_NEW], true)) continue;
            // walk the arguments at depth 1
            $depth = 0; $arg = 0; $parts = [];
            for ($j = $i + 1; $j < count($tokens); $j++) {
                $x = $tokens[$j]; $s = is_array($x) ? $x[1] : $x;
                if (in_array($s, ['(', '[', '{'], true) || (is_array($x) && in_array($x[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true))) { $depth++; if ($depth === 1) continue; }
                if (in_array($s, [')', ']', '}'], true)) { $depth--; if ($depth === 0) break; }
                if ($depth === 1 && $s === ',') { $arg++; continue; }
                if ($depth >= 1 && $arg === $calls[$t[1]]) $parts[] = $x;
            }
            if (count($parts) === 1 && is_array($parts[0]) && $parts[0][0] === T_CONSTANT_ENCAPSED_STRING) {
                $raw = $parts[0][1]; $q = $raw[0]; $body = substr($raw, 1, -1);
                $text = $q === "'" ? str_replace(["\\'", '\\\\'], ["'", '\\'], $body) : stripcslashes($body);
                if (trim($text) !== '') $out[] = $text;
            }
        }
        return $out;
    }

    private function checkFileTypes(string $dir): void
    {
        $bad = []; $big = []; $fake = []; $svg = [];
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        foreach (File::allFiles($dir, true) as $f) {
            $rel = $f->getRelativePathname();
            $ext = strtolower($f->getExtension());
            if ((str_starts_with($f->getFilename(), '.') && $f->getFilename() !== '.gitkeep') || ($f->getFilename() !== '.gitkeep' && ! in_array($ext, self::ALLOWED, true))) { $bad[] = $rel; continue; }
            if ($f->getSize() > 2 * 1048576) $big[] = $rel;
            $mime = $finfo->file($f->getPathname());
            $expect = ['png' => ['image/png'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'gif' => ['image/gif'], 'webp' => ['image/webp'], 'svg' => ['image/svg+xml', 'text/xml', 'application/xml', 'text/plain', 'text/html']][$ext] ?? null;
            if ($expect && ! in_array($mime, $expect, true)) $fake[] = $rel;
            elseif (! $expect && $f->getFilename() !== '.gitkeep' && ! str_starts_with((string) $mime, 'text/') && ! in_array($mime, ['application/json', 'application/x-empty', 'inode/x-empty', 'application/javascript'], true)) $fake[] = $rel;
            if ($ext === 'svg' && preg_match('/<script|\bon[a-z]+\s*=|javascript:|<foreignObject|xlink:href\s*=\s*["\']\s*(https?:|data:)/i', (string) file_get_contents($f->getPathname()))) $svg[] = $rel;
        }
        $this->add('Files', 'Only allowed file types', ! $bad, $bad ? __('Not allowed: :list', ['list' => $this->list($bad)]) : __('Allowed: :list', ['list' => implode(', ', self::ALLOWED)]));
        $this->add('Files', 'Each file is the type its name says', ! $fake, $fake ? __('Content does not match the name: :list', ['list' => $this->list($fake)]) : '');
        $this->add('Files', 'No file over 2 MB', ! $big, $big ? $this->list($big) : '');
        $this->add('Files', 'Images contain no scripts', ! $svg, $svg ? $this->list($svg) : '');
    }

    private function checkCode(string $dir, string $folder, string $name): void
    {
        $syntax = []; $calls = []; $globals = []; $ns = []; $hidden = []; $includes = []; $tables = []; $net = []; $external = [];
        foreach (File::allFiles($dir) as $f) {
            if (strtolower($f->getExtension()) !== 'php' && strtolower($f->getExtension()) !== 'js') continue;
            $rel = $f->getRelativePathname();
            $code = (string) file_get_contents($f->getPathname());
            $inTests = str_starts_with($rel, 'tests/');
            $forbidden = $inTests ? array_diff(self::FORBIDDEN, self::TESTS_MAY) : self::FORBIDDEN;

            foreach (explode("\n", $code) as $n => $line) if (strlen($line) > 2000) { $hidden[] = "$rel:".($n + 1); break; }
            if (preg_match('/(\\\\x[0-9a-f]{2}){8,}|(\\\\[0-7]{3}){8,}/i', $code)) $hidden[] = $rel;
            if (preg_match('/\bHttp::|Facades\\\\Http\b|GuzzleHttp|Illuminate\\\\Http\\\\Client|Symfony\\\\Component\\\\HttpClient/', $code)) $net[] = $rel;
            if (preg_match('/<script[^>]+src\s*=\s*["\']?\s*(https?:)?\/\//i', $code) || preg_match('/(import|fetch|XMLHttpRequest)\s*\(?\s*["\']https?:/i', $code)) $external[] = $rel;
            if (preg_match('/\bDB::(unprepared|statement)\s*\(/', $code)) $calls[] = "$rel: DB::unprepared/statement";
            if (preg_match_all('/Schema::(?:create|table|drop|dropIfExists|rename)\(\s*[\'"]([^\'"]+)[\'"]/', $code, $sm)) {
                foreach ($sm[1] as $t) if ($t !== $name && ! str_starts_with($t, $name.'_')) $tables[] = "$rel: $t";
            }
            if (strtolower($f->getExtension()) === 'js') continue;

            // Blade views are compiled to plain PHP first (nothing is run), then checked like any PHP file
            $blade = str_ends_with($rel, '.blade.php');
            if ($blade) {
                try { $code = \Illuminate\Support\Facades\Blade::compileString($code); }
                catch (\Throwable $e) { $syntax[] = "$rel: ".$e->getMessage(); continue; }
            }

            try { $tokens = token_get_all($code, TOKEN_PARSE); }
            catch (\ParseError $e) { $syntax[] = "$rel:".$e->getLine(); continue; }

            if (! $blade && preg_match('/^\s*(?:(?:final|abstract|readonly)\s+)*(?:class|interface|trait|enum)\s+\w+/m', $code)) {
                if (! preg_match('/^\s*namespace\s+([^;{\s]+)/m', $code, $nm) || ! ($nm[1] === "Modules\\$folder" || str_starts_with($nm[1], "Modules\\$folder\\"))) $ns[] = $rel;
            }
            $sig = array_values(array_filter($tokens, fn ($t) => ! is_array($t) || ! in_array($t[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)));
            foreach ($sig as $k => $t) {
                $line = is_array($t) ? $t[2] : null;
                if ($t === '`') { $calls[] = "$rel: `…`"; continue; }
                if (! is_array($t)) continue;
                if ($t[0] === T_EVAL || $t[0] === T_HALT_COMPILER) $calls[] = "$rel:$line ".strtolower($t[1]);
                if ($t[0] === T_VARIABLE && in_array($t[1], self::SUPERGLOBALS, true)) $globals[] = "$rel:$line {$t[1]}";
                if (in_array($t[0], [T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE], true)) {
                    $next = $sig[$k + 1] ?? null; $after = $sig[$k + 3] ?? null;
                    $ok = is_array($next) && $next[0] === T_DIR && is_array($after) && $after[0] === T_CONSTANT_ENCAPSED_STRING && ! str_contains($after[1], '..');
                    if (! $ok) $includes[] = "$rel:$line";
                }
                if (in_array($t[0], [T_STRING, T_NAME_FULLY_QUALIFIED], true) && in_array(strtolower(ltrim($t[1], '\\')), $forbidden, true)) {
                    $prev = $sig[$k - 1] ?? null; $next = $sig[$k + 1] ?? null;
                    $isMethodOrDecl = is_array($prev) && in_array($prev[0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW, T_CONST], true);
                    if ($next === '(' && ! $isMethodOrDecl) $calls[] = "$rel:$line ".ltrim($t[1], '\\').'()';
                }
                // a forbidden function named in a string can be called later through a variable
                if ($t[0] === T_CONSTANT_ENCAPSED_STRING && in_array(strtolower(trim($t[1], '\'"')), array_diff($forbidden, ['file', 'copy', 'link', 'mail', 'system', 'touch', 'env', 'extract', 'assert', 'rename', 'glob']), true)) $hidden[] = "$rel:$line {$t[1]}";
            }
        }
        $this->add('Code', 'PHP code has no syntax errors', ! $syntax, $syntax ? $this->list($syntax) : '');
        $this->add('Code', 'Classes are in the plugin\'s own namespace', ! $ns, $ns ? __('Must be in Modules\\:folder: :list', ['folder' => $folder, 'list' => $this->list($ns)]) : "Modules\\$folder");
        $this->add('Code', 'No system commands, code from text or direct file access', ! $calls, $calls ? $this->list($calls) : '');
        $this->add('Code', 'No direct use of request data or server variables', ! $globals, $globals ? $this->list($globals) : '');
        $this->add('Code', 'Only its own files are included', ! $includes, $includes ? $this->list($includes) : '');
        $this->add('Code', 'No hidden or scrambled code', ! $hidden, $hidden ? $this->list($hidden) : '');
        $this->add('Code', 'Contacts other servers only through the connection SDK', ! $net && ! $external, ($net || $external) ? $this->list([...$net, ...$external]) : '');
        $this->add('Code', 'Touches only its own tables', ! $tables, $tables ? __('Tables must be named :name or :name_…: :list', ['name' => $name, 'list' => $this->list($tables)]) : '');
    }

    /** A plugin uses only the connections in its own module.json, and never reads the stored secrets or keys. */
    private function checkConnections(string $dir, array $m): void
    {
        $bad = [];
        foreach (File::allFiles($dir) as $f) {
            if (strtolower($f->getExtension()) !== 'php') continue;
            $rel = $f->getRelativePathname();
            $code = preg_replace('#/\*.*?\*/#s', '', (string) file_get_contents($f->getPathname()));
            if (! str_starts_with($rel, 'tests/') && preg_match('/App\\\\+Sdk\\\\+(?:\{|Connection\b|ApiKey\b|Client\b|Guard\b|Spec\b|Call\b)|[\'"](?:connections|connection_calls|connection_events|api_keys)[\'"]|\bCrypt::|Facades\\\\+Crypt\b|\bdecrypt(?:String)?\s*\(/', $code, $x)) $bad[] = "$rel: {$x[0]}";
            if (preg_match('/Sdk\\\\+Connect\s+as\b/', $code)) $bad[] = "$rel: Connect as …";
            preg_match_all('/\bConnect::(?:to|ready)\s*\(\s*([^\s,)]*)/', $code, $all);
            foreach ($all[1] as $arg) if (! preg_match('/^([\'"])'.preg_quote($m['name'], '/').'\.([a-z0-9_]+)\1$/', $arg, $a) || ! isset($m['connections'][$a[2]])) $bad[] = "$rel: Connect::to($arg)";
        }
        $this->add('Code', 'Uses only its own connections', ! $bad, $bad ? $this->list($bad) : implode(', ', array_keys($m['connections'] ?? [])));
    }

    /** @return string install | update */
    private function checkCompatibility(array $m, string $folder): string
    {
        $existing = $this->inPlace ? null : $this->modules->get($m['name']);
        $bundled = $existing && ! $this->modules->uploaded($m['name']);
        $this->add('Compatibility', 'Does not replace a plugin that comes with the system', ! $bundled, $bundled ? __(':name comes with the system and cannot be replaced by an upload.', ['name' => $existing->title]) : '');
        $folderTaken = ! $existing && is_dir(Modules::uploadsDir()."/$folder") || is_dir(base_path("modules/$folder"));
        if (! $bundled && ! $this->inPlace) $this->add('Compatibility', 'The folder name is free', ! $folderTaken, $folderTaken ? __('A plugin folder named :folder already exists.', ['folder' => $folder]) : '');

        $core = config('core.version');
        $fits = Manifest::satisfies($core, (string) $m['core']);
        $this->add('Compatibility', 'Works with this core version', $fits, __('Needs core :need; this is core :have.', ['need' => $m['core'], 'have' => $core]));

        $req = [];
        foreach ((array) ($m['requires'] ?? []) as $r => $constraint) {
            $other = $this->modules->get((string) $r);
            $have = $this->modules->installedVersion((string) $r) ?? $other?->version;
            if (! $other) $req[] = __(':other is not available', ['other' => $r]);
            elseif (! Manifest::satisfies((string) $have, (string) $constraint)) $req[] = __(':other :need is needed; :have is available', ['other' => $other->title, 'need' => $constraint, 'have' => $have]);
        }
        $this->add('Compatibility', 'Plugins it needs are available', ! $req, $req ? implode('; ', $req) : (($m['requires'] ?? []) ? implode(', ', array_keys($m['requires'])) : __('It needs no other plugin.')));

        $clash = array_values(array_filter((array) ($m['conflicts'] ?? []), fn ($c) => is_string($c) && $this->modules->installed($c)));
        $against = array_values(array_filter(array_keys($this->modules->all()), fn ($o) => $this->modules->installed($o) && in_array($m['name'], $this->modules->get($o)->conflicts, true)));
        $this->add('Compatibility', 'No conflict with installed plugins', ! $clash && ! $against, ($clash || $against) ? __('Cannot be installed together with: :list', ['list' => implode(', ', [...$clash, ...$against])]) : '');

        $have = $this->modules->installedVersion($m['name']);
        if ($have !== null && ! $bundled && ! $this->inPlace) {
            $newer = version_compare($m['version'], $have, '>');
            $this->add('Compatibility', 'Newer than the installed version', $newer, __('Installed: :have; uploaded: :new.', ['have' => $have, 'new' => $m['version']]));
            return 'update';
        }
        return 'install';
    }

    /* ---------- helpers ---------- */

    private function add(string $group, string $label, bool $ok, string $detail = ''): void
    {
        $later = ! $ok && ! $this->strict && in_array($label, self::DRAFT_MAY, true);
        $this->checks[] = ['group' => $group, 'label' => $label, 'ok' => $later ? 'later' : $ok, 'detail' => $detail];
    }

    private function passed(): bool { return ! in_array(false, array_column($this->checks, 'ok'), true); }

    private function result(bool $ok, ?array $manifest = null, ?string $folder = null, ?string $action = null, ?string $token = null): array
    {
        // the groups that could not run are shown as "not checked"
        $done = array_unique(array_column($this->checks, 'group'));
        foreach (['Format', 'Safety', 'Files', 'Code', 'Virus', 'Compatibility'] as $g) if (! in_array($g, $done, true)) $this->checks[] = ['group' => $g, 'label' => 'Not checked: an earlier check failed', 'ok' => null, 'detail' => ''];
        return ['ok' => $ok, 'checks' => $this->checks, 'manifest' => $ok ? $manifest : null, 'folder' => $folder, 'action' => $action, 'token' => $token];
    }

    private function ignored(string $name): bool
    {
        foreach (self::IGNORED as $i) if (str_starts_with($name, $i) || basename($name) === $i) return true;
        return false;
    }

    private function safeName(string $n): bool
    {
        return $n !== '' && strlen($n) <= 255 && ! preg_match('#(^/|\\\\|^[A-Za-z]:|(^|/)\.\.(/|$)|[\x00-\x1F\x7F])#', $n);
    }

    private function list(array $items): string
    {
        $items = array_values(array_unique($items));
        return implode(', ', array_slice($items, 0, 8)).(count($items) > 8 ? ' '.__('and :n more', ['n' => count($items) - 8]) : '');
    }

    /** Staged uploads older than an hour are removed. */
    private function cleanOld(): void
    {
        foreach (glob(self::stagingDir().'/*', GLOB_ONLYDIR) ?: [] as $d) if (filemtime($d) < time() - 3600) File::deleteDirectory($d);
    }
}
