<?php

namespace Vintidia;

/** A pretend Vintidia for tests: records live in memory, nothing is sent. */
class Pretend implements Store
{
    public array $lists = []; private int $id = 0;
    /** Data of Vintidia itself: $v->give('projects', [['id' => 1, 'name' => 'Shop']]). */
    public function give(string $what, array $rows): void { foreach ($rows as $r) { $r += ['id' => ++$this->id]; $this->lists["/api/v1/$what"][$r['id']] = $r; } }
    public function ask(string $method, string $path, array $query = [], ?array $body = null): array
    {
        preg_match('#^(/api/(?:v1|plugin/data)/[a-z0-9_]+)(?:/(\d+))?$#', $path, $m) ?: throw new Problem("Bad path $path"); $l = &$this->lists[$m[1]]; $l ??= []; $id = (int) ($m[2] ?? 0);
        if ($id && ! isset($l[$id])) throw new Problem('Not found', 404);
        if ($method === 'GET' && $id) return ['data' => $l[$id]];
        if ($method === 'POST') { $n = ++$this->id; $l[$n] = ['id' => $n] + $body + ['created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]; return ['data' => $l[$n]]; }
        if ($method === 'PATCH') { $l[$id] = $body + $l[$id]; return ['data' => $l[$id]]; }
        if ($method === 'DELETE') { unset($l[$id]); return ['ok' => true]; }
        $rows = array_values(array_filter($l, function ($r) use ($query) { foreach ($query['where'] ?? [] as $k => $v) if ((string) ($r[$k] ?? '') !== (string) $v) return false; return true; }));
        $s = $query['sort'] ?? '-id'; $down = str_starts_with($s, '-'); $k = ltrim($s, '-'); usort($rows, fn ($a, $b) => ($down ? -1 : 1) * (($a[$k] ?? null) <=> ($b[$k] ?? null)));
        $size = $query['size'] ?? 50;
        return ['data' => array_slice($rows, (($query['page'] ?? 1) - 1) * $size, $size), 'total' => count($rows)];
    }
}

/** In tests/*.php: return ['it saves a booking' => function (Testing $t) { … }]; */
class Testing
{
    public int $count = 0; public string $lang = 'en';
    public function __construct(private App $app, public readonly Pretend $vintidia) {}

    /** Opens a page and gives its data: open('edit', ['id' => 5]). */
    public function open(string $page, array $query = []): array { return $this->app->answer(['kind' => 'page', 'page' => $page, 'query' => $query] + $this->who(), $this->vintidia); }
    /** A dashboard card: card('open'). */
    public function card(string $key): array { return $this->app->answer(['kind' => 'card', 'card' => $key] + $this->who(), $this->vintidia); }
    /** Presses a button or sends a form: send('new', 'save', ['customer' => 'Mona']). */
    public function send(string $page, string $action, array $input = [], array $query = []): array { return $this->app->answer(['kind' => 'action', 'page' => $page, 'action' => $action, 'input' => $input, 'query' => $query] + $this->who(), $this->vintidia); }
    /** Something happened in Vintidia: happens('project.created', ['id' => 1, 'name' => 'Shop']). */
    public function happens(string $event, array $data, string $id = 'test-1'): void { $this->app->answer(['kind' => 'event', 'event' => $event, 'id' => $id, 'data' => $data], $this->vintidia); }
    /** Your saved records. */
    public function records(string $list): array { return array_values($this->vintidia->lists["/api/plugin/data/$list"] ?? []); }
    public function same(mixed $want, mixed $have, string $what = ''): void { $this->count++; if ($want != $have) throw new \Exception(($what ? "$what: " : '').'expected '.json_encode($want, JSON_UNESCAPED_UNICODE).', got '.json_encode($have, JSON_UNESCAPED_UNICODE)); }
    public function sees(string $text, array $page): void { $this->count++; if (! str_contains((string) json_encode($page, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $text)) throw new \Exception("the page does not show \"$text\""); }
    private function who(): array { return ['user' => ['id' => 1, 'name' => 'Test'], 'lang' => $this->lang]; }

    public static function run(string $folder): int
    {
        require_once "$folder/app.php"; $app = App::last(); $bad = $n = $checks = 0;
        foreach (glob("$folder/tests/*.php") ?: [] as $f) foreach ((array) require $f as $name => $do) {
            $n++; $t = new self($app, new Pretend);
            try { $do($t); echo "  ok    $name\n"; } catch (\Throwable $e) { $bad++; echo "  FAIL  $name\n        {$e->getMessage()} (".basename($e->getFile()).':'.$e->getLine().")\n"; }
            $checks += $t->count;
        }
        echo $bad ? "$bad of $n failed.\n" : "OK: $n tests, $checks checks.\n";
        return $bad || ! $n ? 1 : 0;
    }
}
