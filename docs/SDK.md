# Connection SDK and Developer mode

> For plugins of **our own team**, which run inside the Core. Outside developers use the SDK in `sdk/php`: [APPS.md](APPS.md).

Version 1, Core 1.1.0, 14 December 2026. Status: built and tested. Working example: [`examples/Rates`](../examples/Rates).

A plugin may talk to other systems only through this SDK. The upload check refuses any other way.

| Direction | Use it when | In the plugin |
|---|---|---|
| **Out** | The plugin asks or tells another system something (delivery, payment, accounting) | `Connect::to('delivery.shipping')->post('/orders', […])` |
| **In, by event** | The other system reports something (webhook) | `$this->webhook('shipping', function (Event $e) { … })` |
| **In, by key** | The other system reads or changes plugin data | `$this->api(__DIR__.'/api.php')` |

## 1. Describe the connection

In `module.json`. No secrets here: the Super admin enters them in **Tools → Connections**.

```json
"connections": {
  "shipping": {
    "title": "Delivery company",
    "url": "https://api.example.com/v1",
    "test_url": "https://test.example.com/v1",
    "auth": "bearer",
    "check": "/me",
    "webhook": { "type": "hmac", "header": "X-Signature", "prefix": "sha256=", "id_header": "X-Event-Id" }
  }
}
```

| Field | Meaning |
|---|---|
| `title` | Name the person sees |
| `url`, `test_url` | Live and test address; https only. Not needed for a connection that only receives events |
| `url_editable` | `true`: each customer enters their own address (for example their own online store) |
| `auth` | `none`, `bearer` (token), `header` (key in the header named by `header`, default `X-Api-Key`), `basic` (user and password), `oauth2` (client credentials; also give `token_url`, and `test_token_url` with a `test_url`) |
| `check` | A path that only reads something. Used by the **Test the connection** button |
| `webhook.type` | `hmac`: the body is signed with the secret. `token`: the secret itself is sent in the header |
| `webhook.header`, `prefix`, `algo`, `format` | Where the signature is, what stands before it, `sha256` or `sha512`, `hex` or `base64` |
| `webhook.id_header` | The event's own number. With it, an event is handled once, even if it is sent again |

Signatures made in another way are not supported yet: for example a time stamp signed together with the body, or only some fields signed. Some payment companies do this. Such a format is added to the Core when the first plugin needs it.

## 2. Call the other system

```php
use App\Sdk\ApiException;
use App\Sdk\Connect;

try {
    $reply = Connect::to('delivery.shipping')->once("order-{$order->id}")->post('/orders', ['name' => $order->customer]);
} catch (ApiException $e) {          // not set up, switched off or no answer
    return back()->withErrors(['shipping' => $e->getMessage()]);
}
if (! $reply->ok()) { … }            // the other system said no: $reply->status, $reply->json('message')
$order->update(['tracking' => $reply->json('tracking.number')]);
```

| Call | Does |
|---|---|
| `get(path, query)`, `post`, `put`, `patch`, `delete` | The path starts with `/`; give values as data, never inside the path with `?` |
| `form()` | Sends a form instead of JSON |
| `headers([…])` | Extra headers. The sign-in headers cannot be changed |
| `once('order-55')` | Names the action (`Idempotency-Key`). Use it for orders and payments when the other system supports it |
| `Connect::ready('delivery.shipping')` | Is it set up and on? Use it to hide a button |

Write the name in full as text, `'<plugin>.<connection>'`. A variable is refused, so the check can see which connection is used.

**What the SDK does for you:** adds the sign-in details, waits at most 10 seconds for each try, tries reading up to 3 times, never repeats writing unless `once()` is used, keeps a log without content, and stops calls to addresses inside our own network.

## 3. Receive events

```php
$this->webhook('shipping', function (Event $e) {
    Order::where('tracking', $e->json('tracking'))->update(['status' => $e->json('status')]);
});
```

- The address is `https://<system>/hooks/<plugin>/<connection>`. The page of the connection shows it, with the secret.
- The function runs only after the signature is correct. What it saves is kept completely or not at all.
- If it throws an error, the other system gets code 500 and can send the event again.
- Without `id_header`, the same event may arrive twice: write the function so that this does no harm.
- Keep it short. Do not call another system from inside it.

## 4. Offer data to other systems

```php
// api.php — becomes /api/v1/orders
Route::get('orders', [OrderApiController::class, 'index'])->middleware('scope:delivery.view');
```

- The other system sends `Authorization: Bearer vk_…`. Keys are made in **Tools → Connections → New key** and shown once.
- A key may do only what was ticked. An address that names no permission is always closed.
- 120 requests a minute for each key. Answers are JSON; errors look like `{"error": "not_allowed"}`.
- Example: `GET /api/v1/projects` in the Projects plugin.

## 5. Developer mode

For writing and testing plugins. Never on a system with real customers. It can only be switched on in the `.env` file, and every page then shows a yellow line.

```
CORE_DEV_MODE=true
CORE_DEV_PLUGINS_PATH=/plugins     # optional: a folder with plugins being written
```

| Tool | What it does |
|---|---|
| **Draft upload** | A .zip may miss translations, tests or a new version number; the missing points are marked "before publishing". Safety, code and virus checks still stop it |
| **Plugin folder** | Plugins are used straight from the folder: save a file, reload the page. The upload checks do not run, so use it only on your own computer |
| **Practice connection** | Answers come from the plugin's `practice.json`. Nothing is sent, no account is needed |
| **Practice event** | Sends a signed event to the plugin from the connection page |
| **Run all checks** | The full publishing check, without installing |
| **Apply changes** | Runs new database changes without a new version number |
| **Start again** | Deletes the plugin's data and installs it again. Backup first; connection settings are kept |
| **Last errors** | Message, file and line of the last 20 errors |

`practice.json`:

```json
{
  "shipping": {
    "answers": { "POST /orders": { "status": 201, "body": { "tracking": { "number": "T-1" } } }, "GET /orders/*": { "body": { "state": "on the way" } } },
    "events": { "Delivered": { "tracking": "T-1", "status": "delivered" } }
  }
}
```

### On your own computer (Vintidia team only)

Outside developers never receive this kit or the Core code (founder, 14 December 2026); they use a test system that we run. Needs Docker and a copy of Vintidia Core.

```sh
./docker/dev/start.sh            # http://localhost:8080
cd docker/dev                    # plugins/ holds your plugins; Rates is there as an example
docker compose exec -u www-data core php artisan module:make Delivery
docker compose exec -u www-data core php artisan module:check delivery
docker compose exec -u www-data core vendor/bin/phpunit --do-not-cache-result /plugins/Delivery/tests
```

### From draft to published

1. Write it in Developer mode, with practice answers.
2. Try the other system's test address (mode **Test**).
3. **Run all checks** until it says *Ready to publish*.
4. Send the .zip. The team reviews it and uploads it to a normal system, where every check must pass.

## 6. Safety

| Risk | Protection |
|---|---|
| Stolen secrets | Encrypted in the database, never shown again, not in the log, not readable by plugins (checked at upload) |
| A plugin reaching our own network | https and port 443 only, public addresses only, tied to the checked IP, no redirects |
| False events | Signature required; a wrong one never reaches the plugin |
| Stolen API key | Limited permissions, end date, removable, only its hash is stored, 20 wrong tries a minute per visitor |
| Practice answers on a real system | Practice mode stops working when Developer mode is off |

The upload checks are static and cannot catch everything, and a plugin still runs inside the application. Review every plugin before publishing it.
