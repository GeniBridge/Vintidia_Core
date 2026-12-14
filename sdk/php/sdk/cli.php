<?php
/** php vintidia dev | check | test. Every question runs app.php again, so a saved file counts at once. */

namespace Vintidia;

require_once __DIR__.'/sdk.php';
require_once __DIR__.'/testing.php';

$folder = dirname(__DIR__);
$say = fn (string $s) => print($s.PHP_EOL);
$stop = function (string $s) use ($say) { $say($s); exit(1); };

/** vintidia.json, checked as far as this computer can. @return array{0: array, 1: string[]} */
$plan = function () use ($folder): array {
    $j = json_decode((string) @file_get_contents("$folder/vintidia.json"), true);
    if (! is_array($j)) return [[], ['vintidia.json is missing or is not valid JSON: '.json_last_error_msg()]];
    $bad = [];
    if (empty($j['name'])) $bad[] = 'vintidia.json: "name" is missing';
    $keys = array_column((array) ($j['pages'] ?? []), 'key');
    if (! in_array('home', $keys, true)) $bad[] = 'vintidia.json: a page with the key "home" is missing';
    return [$j, $bad];
};

/** Loads app.php in this process. */
$load = function () use ($folder): App {
    require_once "$folder/app.php";
    return App::last() ?? throw new Problem('app.php does not create an App.');
};

$do = $argv[1] ?? '';

// used by "dev": one question comes in, one answer goes out
if ($do === '_answer') {
    $q = json_decode((string) stream_get_contents(STDIN), true) ?: [];
    ob_start();
    try { $a = $load()->answer($q, new System(Env::get($folder, 'VINTIDIA_URL'), Env::get($folder, 'VINTIDIA_SECRET'))); }
    catch (\Throwable $e) { $a = ['error' => $e->getMessage().' ('.basename($e->getFile()).':'.$e->getLine().')']; }
    $printed = trim((string) ob_get_clean());
    if ($printed !== '') fwrite(STDERR, "  printed: $printed".PHP_EOL);
    echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($do === 'check') {
    [$j, $bad] = $plan();
    try {
        $n = $load()->names();
        foreach (array_column((array) ($j['pages'] ?? []), 'key') as $k) if (! in_array($k, $n['pages'], true)) $bad[] = "app.php: the page \"$k\" from vintidia.json is missing";
        foreach (array_column((array) ($j['cards'] ?? []), 'key') as $k) if (! in_array($k, $n['cards'], true)) $bad[] = "app.php: the card \"$k\" from vintidia.json is missing";
        foreach ($n['cards'] as $k) if (! in_array($k, array_column((array) ($j['cards'] ?? []), 'key'), true)) $bad[] = "vintidia.json: add the card \"$k\" to \"cards\"";
        foreach ((array) ($j['events'] ?? []) as $k) if (! in_array($k, $n['events'], true)) $bad[] = "app.php: nothing listens to the event \"$k\" from vintidia.json";
        foreach ($n['events'] as $k) if (! in_array($k, (array) ($j['events'] ?? []), true)) $bad[] = "vintidia.json: add \"$k\" to \"events\"";
    } catch (\Throwable $e) { $bad[] = 'app.php: '.$e->getMessage().' (line '.$e->getLine().')'; }
    if (is_file("$folder/.gitignore") && ! preg_match('/^\.env$/m', (string) file_get_contents("$folder/.gitignore"))) $bad[] = '.gitignore: add .env, so your secret is never shared';
    foreach ($bad as $b) $say("  FIX  $b");
    $say($bad ? count($bad).' to fix.' : 'Everything is in order.');
    exit($bad ? 1 : 0);
}

if ($do === 'test') { define('VINTIDIA_TEST', true); exit(Testing::run($folder)); }

if ($do !== 'dev') { $say("Use:\n  php vintidia dev     connect to your test system\n  php vintidia check   look for mistakes\n  php vintidia test    run the tests"); exit($do === '' ? 0 : 1); }

/* ---------- dev ---------- */
$url = Env::get($folder, 'VINTIDIA_URL'); $secret = Env::get($folder, 'VINTIDIA_SECRET');
if ($url === '' || $secret === '') $stop('Put the three lines from Vintidia (Tools → Connected plugins) into the file .env first.');
$system = new System($url, $secret);
$hello = function () use ($plan, $system, $say, $url): ?array {
    [$j, $bad] = $plan();
    if ($bad) { foreach ($bad as $b) $say("  FIX  $b"); return null; }
    try {
        $h = $system->ask('POST', '/api/plugin/hello', [], $j);
        if ($h['waiting']) $say('  Waiting for approval: '.implode(', ', $h['waiting']).PHP_EOL."  Approve here: {$h['approve']}");
        return $h;
    } catch (Problem $e) { foreach ($e->details['problems'] ?? [$e->getMessage()] as $b) $say("  FIX  $b"); return null; }
};
$say('Connecting to '.$url.' …');
$h = $hello();
if ($h) $say("Connected. Open: {$h['open']}".PHP_EOL.'Save a file and reload the page to see the change. Stop with Ctrl+C.');
else $say('Fix this and save; I try again.');
if (function_exists('pcntl_async_signals')) { pcntl_async_signals(true); $end = function () use ($system, $say) { try { $system->ask('POST', '/api/plugin/bye', [], []); } catch (\Throwable) {} $say(PHP_EOL.'Stopped.'); exit(0); }; pcntl_signal(SIGINT, $end); pcntl_signal(SIGTERM, $end); }
$file = "$folder/vintidia.json"; $seen = @filemtime($file); $down = false;
while (true) {
    clearstatcache();
    if (@filemtime($file) !== $seen) { $seen = @filemtime($file); $say('vintidia.json changed.'); $h = $hello(); if ($h) $say('  Updated.'); }
    if (! $h) { sleep(1); continue; }
    try { $m = $system->ask('GET', '/api/plugin/pull', ['wait' => 4], null, 15); if ($down) { $down = false; $say('Connected again.'); } }
    catch (Problem $e) { if (in_array($e->status, [401, 403], true)) $stop($e->getMessage()); if (! $down) { $down = true; $say($e->getMessage().' I keep trying.'); } sleep(2); continue; }
    if (! $m['id']) continue;
    $q = $m['question']; $start = microtime(true);
    $p = proc_open([PHP_BINARY, $_SERVER['SCRIPT_FILENAME'], '_answer'], [['pipe', 'r'], ['pipe', 'w'], STDERR], $io, $folder);
    fwrite($io[0], json_encode($q)); fclose($io[0]); $out = (string) stream_get_contents($io[1]); fclose($io[1]); proc_close($p);
    $a = json_decode($out, true);
    if (! is_array($a)) { $a = ['error' => 'app.php stopped: '.mb_substr(trim(strip_tags($out)) ?: 'no answer', 0, 250)]; $out = (string) json_encode($a, JSON_INVALID_UTF8_SUBSTITUTE); }
    try { $system->ask('POST', "/api/plugin/reply/{$m['id']}", [], $a === [] ? ['done' => true] : $a); } catch (Problem $e) { if ($e->status !== 410) $say('  '.$e->getMessage()); }
    $what = $q['kind'] === 'event' ? "event {$q['event']}" : ($q['kind'] === 'card' ? "card {$q['card']}" : ($q['kind'] === 'action' ? "{$q['page']} → {$q['action']}" : $q['page']));
    $say(date('H:i:s')."  $what  ".round((microtime(true) - $start) * 1000).' ms'.(isset($a['error']) ? PHP_EOL.'          ERROR  '.$a['error'] : ''));
}
