<?php

namespace App\Http\Controllers;

use App\Modules\Modules;
use App\Sdk\Call;
use App\Sdk\Connection;
use App\Sdk\Event;
use App\Sdk\Spec;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Receives events from other systems: POST /hooks/<plugin>/<connection>. Nothing reaches the plugin before the signature is checked. */
class HookController extends Controller
{
    public function __invoke(Request $r, Modules $modules, string $plugin, string $key)
    {
        $start = microtime(true);
        $spec = $modules->enabled($plugin) ? Spec::find($plugin, $key) : null;
        $c = $spec?->webhook ? Connection::for($spec) : null;
        $do = collect($modules->of('webhooks', $plugin))->firstWhere('key', $key)['do'] ?? null;
        if (! $c?->enabled || ! $c->webhook_secret || ! $do) return response()->json(['error' => 'not_found'], 404);

        $body = $r->getContent();
        $done = function (int $status, string $word, string $error = '') use ($plugin, $key, $start) {
            Call::add($plugin, $key, 'in', 'POST', "/hooks/$plugin/$key", $status, (int) ((microtime(true) - $start) * 1000), $error);
            return response()->json([$status < 400 ? 'status' : 'error' => $word], $status);
        };
        if (strlen($body) > 1048576) return $done(413, 'too_big', 'HTTP 413');
        $w = $spec->webhook;
        $sent = (string) $r->header($w['header']);
        $good = $w['type'] === 'token' ? $c->webhook_secret
            : $w['prefix'].($w['format'] === 'hex' ? hash_hmac($w['algo'], $body, $c->webhook_secret) : base64_encode(hash_hmac($w['algo'], $body, $c->webhook_secret, true)));
        if (! hash_equals($good, $w['type'] === 'hmac' && $w['format'] === 'hex' ? $w['prefix'].strtolower(substr($sent, strlen($w['prefix']))) : $sent)
            || ! str_starts_with($sent, $w['type'] === 'hmac' ? $w['prefix'] : '')) return $done(401, 'bad_signature', 'Wrong signature');

        // an event with an id is handled once, also when the other system sends it again
        $id = $w['id_header'] ? (string) $r->header($w['id_header']) : '';
        $row = null;
        if ($id !== '') {
            $row = ['plugin' => $plugin, 'key' => $key, 'event_id' => hash('sha256', $id)];
            try {
                DB::table('connection_events')->insert($row + ['status' => 'working', 'created_at' => now(), 'updated_at' => now()]);
            } catch (UniqueConstraintViolationException) {
                if (DB::table('connection_events')->where($row)->where('status', 'done')->exists()) return $done(200, 'already_done');
                // failed before, or stopped half way more than 2 minutes ago: one request may try again
                $mine = DB::table('connection_events')->where($row)->where(fn ($q) => $q->where('status', 'failed')->orWhere('updated_at', '<', now()->subMinutes(2)))->update(['status' => 'working', 'updated_at' => now()]);
                if (! $mine) return $done(409, 'in_progress');
            }
        }
        try {
            // what the plugin saved and "done" are stored together, or not at all
            DB::transaction(function () use ($do, $id, $body, $r, $row) {
                $do(new Event($id !== '' ? $id : null, $body, $r->headers->all()));
                if ($row) DB::table('connection_events')->where($row)->update(['status' => 'done', 'updated_at' => now()]);
            });
        } catch (\Throwable $e) {
            report($e);
            if ($row) DB::table('connection_events')->where($row)->update(['status' => 'failed', 'updated_at' => now()]);
            return $done(500, 'failed', 'The plugin could not handle the event.');
        }
        return $done(200, 'ok');
    }
}
