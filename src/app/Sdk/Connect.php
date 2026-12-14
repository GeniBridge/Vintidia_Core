<?php

namespace App\Sdk;

use App\Modules\Modules;

/**
 * How a plugin talks to another system:
 *
 *     $reply = Connect::to('delivery.shipping')->post('/orders', ['name' => 'Mona']);
 *
 * The name is "<plugin>.<connection>" from the plugin's own module.json, always written out in full.
 */
final class Connect
{
    public static function to(string $name): Client
    {
        [$plugin, $key] = explode('.', $name, 2) + [1 => ''];
        $spec = Spec::find($plugin, $key);
        if (! $spec || ! app(Modules::class)->enabled($plugin)) throw new ApiException('The connection :name does not exist.', ['name' => $name]);
        $c = Connection::for($spec);
        if (! $c->enabled || ! $c->complete($spec)) throw new ApiException('The connection :name is not set up. A Super admin can do it in Tools → Connections.', ['name' => __($spec->title)]);
        return new Client($spec, $c);
    }

    /** True when the connection is set up and switched on. */
    public static function ready(string $name): bool
    {
        [$plugin, $key] = explode('.', $name, 2) + [1 => ''];
        $spec = Spec::find($plugin, $key);
        if (! $spec || ! app(Modules::class)->enabled($plugin)) return false;
        $c = Connection::for($spec);
        return $c->enabled && $c->complete($spec);
    }
}
