🇬🇧 English | [🇷🇴 Română](../ro/authentication.md)

# Authentication

> Official Oblio API reference: [oblio.eu/api](https://www.oblio.eu/api)

Oblio uses OAuth 2 client credentials. A token is valid for `expires_in` seconds (3600). There is no refresh token: a new one is requested when it expires.

## Automatic tokens (recommended)

Set the credentials in `.env`:

```dotenv
OBLIO_CLIENT_ID=me@firma.ro        # the e-mail you log in with
OBLIO_CLIENT_SECRET=...            # Oblio > Setari > Date Cont
```

That is all. On the first call the package requests a token, caches it, and reuses it until shortly before it expires:

```php
use Oblio\Oblio\Facades\Oblio;

Oblio::series();      // POST authorize/token, then GET nomenclature/series
Oblio::vatRates();    // reuses the cached token
```

- Tokens are cached in the Laravel cache, per client id. The cache key holds a SHA-256 hash of the e-mail, never the e-mail itself.
- When the cache store supports locks (redis, database, memcached, file, array), concurrent processes wait for a single token request.
- A token rejected with **401** is discarded, a new one is requested, and the call is retried **once**. A second 401 throws `OblioException`.

```php
// config/oblio.php
'token' => [
    'cache_store' => env('OBLIO_TOKEN_CACHE_STORE'),  // null = default store
    'leeway' => env('OBLIO_TOKEN_LEEWAY', 60),        // renew this many seconds before expiry
],
```

Forget a cached token, for example after changing the secret:

```php
Oblio::forgetToken();                  // the configured account
Oblio::forgetToken('other@firma.ro');  // another account
```

## Multiple accounts: `withCredentials()`

`withCredentials()` returns a **new** driver with its own automatic token, cached separately for each client id. The shared instance is not changed, so it is safe in queues, Octane and multi-tenant applications.

```php
$oblio = Oblio::withCredentials($tenant->oblio_email, $tenant->oblio_secret);

$oblio->createInvoice($invoice);
$oblio->series($tenant->cif);
```

## Custom token storage

Bind your own `Oblio\Oblio\Auth\TokenStore` to keep tokens somewhere other than the cache:

```php
use Oblio\Oblio\Auth\TokenStore;
use Oblio\Oblio\Data\Responses\AccessToken;

class DatabaseTokenStore implements TokenStore
{
    public function get(string $key): ?AccessToken
    {
        $row = DB::table('oblio_tokens')->where('key', $key)->first();

        return $row ? AccessToken::fromArray(json_decode($row->token, true)) : null;
    }

    public function put(string $key, AccessToken $token): void
    {
        DB::table('oblio_tokens')->updateOrInsert(['key' => $key], ['token' => json_encode($token->raw)]);
    }

    public function forget(string $key): void
    {
        DB::table('oblio_tokens')->where('key', $key)->delete();
    }
}

// AppServiceProvider::register()
$this->app->singleton(TokenStore::class, DatabaseTokenStore::class);
```

Expired tokens returned by `get()` are ignored and renewed.

To stop concurrent workers from all requesting a new token at once, implement `Oblio\Oblio\Auth\LocksTokens` too. The default `CacheTokenStore` does this with a cache lock, when the cache store supports locks:

```php
use Oblio\Oblio\Auth\LocksTokens;

class DatabaseTokenStore implements LocksTokens, TokenStore
{
    // ...

    public function withLock(string $key, Closure $callback): mixed
    {
        return Cache::lock($key.':lock', 10)->block(5, $callback);
    }
}
```

After a 401, the token is refreshed under the same lock. If another process has already stored a different valid token, that token is reused.

## Manual tokens

You can still manage tokens yourself. An explicit token always wins over the automatic one.

```php
$token = Oblio::authorize();                          // always a new token, never cached
$token = Oblio::authorize('me@firma.ro', 'secret');   // explicit credentials

$token->access_token;   // "67d6f8817c28d698bdae35728c7a30b02a75bd4d"
$token->expiresAt();    // unix timestamp
$token->isExpired();    // true when it expires within 60 seconds

Oblio::withToken($token)->series();   // new instance (string or AccessToken)
```

`authorize()` returns `Oblio\Oblio\Data\Responses\AccessToken`. A missing client id throws `OblioClientIdMissingException` and a missing secret throws `OblioClientSecretMissingException` (both extend `UnexpectedValueException`). A client id that is not an e-mail throws `UnexpectedValueException`. All of these happen before any request, on every driver. Wrong credentials throw `OblioException` with `isUnauthorized() === true`.

`withToken()` always returns a new instance and never changes the shared one, so it is safe in queues and long-running servers such as Octane. There is no setter for the token on the shared instance. An empty token throws `Oblio\Oblio\Exceptions\OblioEmptyTokenException` (extends `InvalidArgumentException`).

## Without credentials or token

With no token set and no `OBLIO_CLIENT_ID` / `OBLIO_CLIENT_SECRET`, any API call throws:

```
UnexpectedValueException: Bearer token is missing. ...
```

## Testing

`Oblio::fake()` needs no token. Token requests made with `authorize()` are recorded, without the secret:

```php
$fake = Oblio::fake();

// ...

$fake->assertAuthorized('me@firma.ro');
```
