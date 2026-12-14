<?php

namespace App\Apps;

/**
 * Turns a plugin's answer into a page that this system draws itself. Only the parts listed here exist:
 * anything else is left out, every text is plain text, and links go only to the plugin's own pages.
 */
class Page
{
    public const FIELDS = ['text', 'textarea', 'number', 'email', 'phone', 'date', 'time', 'select', 'checkbox', 'hidden'];

    public static function clean(array $r, ConnectedPlugin $a): array
    {
        return ['title' => self::s($r['title'] ?? $a->name, 80), 'text' => self::s($r['text'] ?? '', 300), 'buttons' => self::buttons($r['buttons'] ?? [], $a),
            'blocks' => collect(is_array($r['blocks'] ?? null) ? array_slice($r['blocks'], 0, 30) : [])->map(fn ($b) => is_array($b) ? self::block($b, $a) : null)->filter()->values()->all()];
    }

    private static function block(array $b, ConnectedPlugin $a): ?array
    {
        $type = $b['type'] ?? '';
        return match ($type) {
            'text', 'heading' => ['type' => $type, 'text' => self::s($b['text'] ?? '', 5000)],
            'notice' => ['type' => 'notice', 'text' => self::s($b['text'] ?? '', 500), 'kind' => in_array($b['kind'] ?? '', ['info', 'success', 'warning', 'danger'], true) ? $b['kind'] : 'info'],
            'stats' => ['type' => 'stats', 'items' => self::list($b['items'] ?? [], 8, fn ($x) => ['label' => self::s($x['label'] ?? '', 60), 'value' => self::s($x['value'] ?? '', 40), 'note' => self::s($x['note'] ?? '', 80)])],
            'details' => ['type' => 'details', 'items' => self::list($b['items'] ?? [], 40, fn ($x) => ['label' => self::s($x['label'] ?? '', 80), 'value' => self::s($x['value'] ?? '', 2000)])],
            'buttons' => ['type' => 'buttons', 'items' => self::buttons($b['items'] ?? [], $a)],
            'table' => self::table($b, $a),
            'form' => self::form($b, $a),
            default => null,
        };
    }

    private static function table(array $b, ConnectedPlugin $a): array
    {
        $cols = self::list($b['columns'] ?? [], 10, fn ($c) => ['key' => self::s($c['key'] ?? '', 40), 'label' => self::s($c['label'] ?? '', 60)]);
        return ['type' => 'table', 'columns' => $cols, 'empty' => ['title' => self::s($b['empty']['title'] ?? __('Nothing here yet'), 100), 'text' => self::s($b['empty']['text'] ?? '', 200)],
            'rows' => self::list($b['rows'] ?? [], 200, fn ($r) => ['to' => self::link($r['to'] ?? null, $a), 'cells' => array_map(fn ($c) => self::s(is_array($r['cells'] ?? null) ? ($r['cells'][$c['key']] ?? '') : '', 300), $cols)])];
    }

    private static function form(array $b, ConnectedPlugin $a): ?array
    {
        if (! self::key($b['action'] ?? null)) return null;
        return ['type' => 'form', 'action' => $b['action'], 'submit' => self::s($b['submit'] ?? __('Save'), 40), 'fields' => self::list($b['fields'] ?? [], 40, function ($f) {
            if (! preg_match('/^[a-z][a-z0-9_]{0,39}$/', (string) ($f['name'] ?? '')) || str_starts_with($f['name'], '_')) return null;
            $kind = in_array($f['kind'] ?? 'text', self::FIELDS, true) ? ($f['kind'] ?? 'text') : 'text';
            return ['name' => $f['name'], 'kind' => $kind, 'label' => self::s($f['label'] ?? $f['name'], 80), 'value' => self::s($f['value'] ?? '', 5000), 'help' => self::s($f['help'] ?? '', 200), 'required' => (bool) ($f['required'] ?? false),
                'options' => collect(is_array($f['options'] ?? null) ? array_slice($f['options'], 0, 300, true) : [])->mapWithKeys(fn ($l, $v) => [self::s($v, 100) => self::s($l, 100)])->all()];
        })];
    }

    private static function buttons(mixed $all, ConnectedPlugin $a): array
    {
        return self::list($all, 6, function ($b) use ($a) {
            $to = self::link($b['to'] ?? null, $a); $action = self::key($b['action'] ?? null) ? $b['action'] : null;
            if (! $to && ! $action) return null;
            return ['label' => self::s($b['label'] ?? '', 40), 'to' => $action ? null : $to, 'action' => $action, 'kind' => in_array($b['kind'] ?? '', ['primary', 'danger'], true) ? $b['kind'] : '', 'ask' => self::s($b['ask'] ?? '', 200),
                'with' => collect(is_array($b['with'] ?? null) ? array_slice($b['with'], 0, 10, true) : [])->filter(fn ($v, $k) => preg_match('/^[a-z][a-z0-9_]{0,39}$/', (string) $k) && is_scalar($v))->map(fn ($v) => self::s($v, 500))->all()];
        });
    }

    /** "edit?id=5" → "/apps/bookings/edit?id=5"; anything that is not one of the plugin's own pages → null. */
    public static function link(mixed $to, ConnectedPlugin $a): ?string
    {
        if (! is_string($to) || ! preg_match('/^([a-z][a-z0-9-]{0,39})(\?[A-Za-z0-9_=&%.+-]{1,300})?$/', $to)) return null;
        return "/apps/{$a->handle}/$to";
    }

    public static function key(mixed $k): bool { return is_string($k) && preg_match('/^[a-z][a-z0-9-]{0,39}$/', $k) === 1; }

    private static function list(mixed $all, int $max, \Closure $f): array { return is_array($all) ? array_values(array_filter(array_map(fn ($x) => is_array($x) ? $f($x) : null, array_slice(array_values($all), 0, $max)))) : []; }

    private static function s(mixed $v, int $max): string { return is_bool($v) ? ($v ? '1' : '') : ConnectedPlugin::text($v, $max); }
}
