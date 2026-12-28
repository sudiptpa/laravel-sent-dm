# Organization profile scoping and multi-tenant connections

## Organization profile scoping

An organization API key manages several child profiles. Scope any call to run as one of them by chaining `profile()` before it:

```php
Sent::contacts()->profile('child-profile-id')->get();
Sent::templates()->profile('child-profile-id')->find('tpl_123');
Sent::channels()->profile('child-profile-id')->addWhatsapp([...]);
```

This sends the `x-profile-id` header Sent.dm uses to scope a call to one child profile. `SenderProfiles` ignores it, because that is where an organization manages its own profiles and the API rejects the header on that route. Child-profile scoping requires an organization API key.

An organization can select one of its profiles. The organization's own UUID leaves scope
unchanged, and a profile API key cannot select another account.

`profile()` is chainable and returns a new instance, so it composes with pagination and search the same way `page()` and `search()` do:

```php
Sent::contacts()->profile('child-profile-id')->search('555-0142')->get();
```

## Multi-tenant connections

This is for separate Sent.dm accounts, each with its own API key. If you instead have one
organization account with several child profiles under it, use
[organization profile scoping](#organization-profile-scoping) above, that uses one API
key with `profile()`, not a config entry per tenant.

Define one connection per Sent.dm API key in `config/sent.php`:

```php
'connections' => [
    'default' => [
        'api_key' => env('SENT_API_KEY'),
    ],
    'acme' => [
        'api_key' => env('SENT_ACME_API_KEY'),
    ],
    'globex' => [
        'api_key' => env('SENT_GLOBEX_API_KEY'),
    ],
],
```

Switch at runtime:

```php
// send via the default connection
Sent::to('+61412345678')->template('otp')->send();

// send via a named connection
Sent::connection('acme')->to('+61412345678')->template('otp')->send();

// bulk via a named connection
Sent::connection('acme')->bulk($numbers)->template('promo')->dispatch();
```

Resolve the connection from the current tenant and pass it explicitly. For queued
work, keep the connection name with the job so it does not depend on request state.

```php
$connection = $request->user()?->tenant?->slug ?? config('sent.default');
Sent::connection($connection)->to($user->phone)->template('otp')->send();
```

In an app where most sends use the current tenant, put that lookup behind your own
small helper or middleware and still pass the resolved connection into `Sent::connection()`:

```php
// app/Http/Middleware/ResolveSentConnection.php
class ResolveSentConnection
{
    public function handle(Request $request, Closure $next): mixed
    {
        $tenant = $request->user()?->tenant;

        app()->instance(
            'sent.connection',
            $tenant?->slug ?? config('sent.default'),
        );

        return $next($request);
    }
}

$connection = app('sent.connection', config('sent.default'));

Sent::connection($connection)
    ->to($user->phone)
    ->template('otp')
    ->send();
```

If each tenant, brand, client, seller, or location needs separate STOP/START
records for the same phone number, use [tenant-aware opt-outs](opt-out.md#tenant-aware-opt-outs)
with your multi-tenant sends.

If you need to override how the SDK client is built, register a completely custom driver instead:

```php
// app/Providers/AppServiceProvider.php
use Sujip\SentDm\SentManager;

app(SentManager::class)->extend('custom', function () {
    return new \Sujip\SentDm\Sent(
        client: new \SentDm\Client(apiKey: config('services.sent.custom_key')),
    );
});
```
