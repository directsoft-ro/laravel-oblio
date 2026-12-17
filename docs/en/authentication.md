🇬🇧 English | [🇷🇴 Română](../ro/authentication.md)

# Authentication

> Official Oblio API reference: [oblio.eu/api](https://www.oblio.eu/api)

**Contents**

- [Automatic tokens (recommended)](#automatic-tokens-recommended)
  - [Why the token is cached](#why-the-token-is-cached)
- [Multiple accounts: `withCredentials()`](#multiple-accounts-withcredentials)
- [Custom token storage](#custom-token-storage)
- [Custom token provider: `withTokenProvider()`](#custom-token-provider-withtokenprovider)
- [Manual tokens](#manual-tokens)
- [Without credentials or token](#without-credentials-or-token)
- [Testing](#testing)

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

### Why the token is cached

A token is valid for one hour. Without a cache, every API call would be preceded by a `POST authorize/token`, doubling the requests and the latency, for a token that was still valid.

- **Performance:** one authorization round-trip per hour, not one per call.
- **Fewer requests to Oblio:** token requests do not eat into the API rate limits.
- **One token for the whole application:** the cache is shared by HTTP requests, queue workers, commands and, with a shared store (redis, database), every server.
- **No expiry errors:** the token is renewed `leeway` seconds before it expires, and an unexpected 401 is handled automatically.
- **No thundering herd:** locks make sure that, on expiry, only one process requests the new token and the rest reuse it.
- **Separation of concerns:** your code does not deal with tokens, the secret lives only in `.env`, and the cache key does not expose the e-mail.

This is the recommended OAuth 2 practice for client credentials: reuse the token until it expires instead of requesting a new one on every call.

### When to use it

- The application works with **a single Oblio account**: an online shop, an internal ERP or CRM, an app for your own company.
- You issue documents from queue jobs, scheduled commands or webhooks.
- You have no special requirements about where the token is kept.

It is the default and fits most projects.

- Tokens are cached in the Laravel cache, per client id. The cache key holds a SHA-256 hash of the e-mail, never the e-mail itself.
- When the cache store supports locks (redis, database, memcached, file, array), concurrent processes wait for a single token request. The lock lasts as long as the slowest token request can take (`timeout` × `retry.times` plus the pauses between attempts, at least 10 seconds), so it does not expire while the token is being requested.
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

### When to use it

- **SaaS / multi-tenant applications**, where each customer issues invoices on their own Oblio account.
- **Accounting firms** managing several companies, each with a different Oblio account.
- **Groups of companies** with several legal entities, each with a separate account.
- Credentials are stored **in the database** (encrypted, e.g. with the `encrypted` cast), not in `.env`.
- **Queue jobs** that receive the tenant as a parameter: each job builds its own driver without affecting other jobs in the same worker.

If the application uses a single account, stick with [automatic tokens](#automatic-tokens-recommended).

In queue workers, the package forgets the drivers it has resolved before every job (on the worker's `Looping` event), so each job starts from a fresh driver built from the current configuration and nothing leaks from one job to the next.

Do not switch accounts by changing `oblio.client_id` / `oblio.client_secret` with `config()->set()`. The default driver reads them only once, when it is first resolved, so in the same HTTP request (or Octane worker) later calls keep using the first account. The CIF is read on every call, so `oblio.cif` changes do apply. For another account, use `withCredentials()`.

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

### When to use it

- You have no cache **shared between servers** (e.g. the `file` store on several instances) and want every server to use the same token from the database.
- The cache is cleared often (`cache:clear` on deploy, Redis evictions) and you do not want to lose tokens with it.
- You have **security or audit** requirements: encrypted tokens kept in a dedicated table, a vault or a secret manager.
- You want to **share the token with other applications** or services (even in another language) that use the same Oblio account.

If the Laravel cache is enough, you do not need your own `TokenStore`.

## Custom token provider: `withTokenProvider()`

A `TokenProvider` decides how a driver gets its token: it reads it from a `TokenStore`, and when it is missing or expired, it calls a closure that returns a new `AccessToken`, under a lock when the store supports one. `withCredentials()` is built on it. `withTokenProvider()` returns a **new** instance with your provider; the shared one is not changed.

```php
use Illuminate\Support\Facades\Http;
use Oblio\Oblio\Auth\TokenProvider;
use Oblio\Oblio\Auth\TokenStore;
use Oblio\Oblio\Data\Responses\AccessToken;

$provider = new TokenProvider(
    store: app(TokenStore::class),
    key: TokenProvider::key('me@firma.ro'),     // cache key, the e-mail is hashed
    authorize: fn (): AccessToken => AccessToken::fromArray(
        Http::get('https://tokens.internal/oblio')->throw()->json(),
    ),
    leeway: 60,                                 // renew 60 seconds before expiry
);

$oblio = Oblio::withTokenProvider($provider);
$oblio->series();
```

`Oblio::withTokenProvider(null)` returns an instance without automatic tokens. An explicit token set with [`withToken()`](#manual-tokens) still wins over the provider.

### When to use it

- Tokens are issued by **another service** (a central token broker, a secret manager) and the application must never see the Oblio secret.
- You need a **different cache key** or leeway for a group of calls than the default ones.
- You build drivers yourself (for example a [custom driver](installation.md#custom-driver)) and want them to get automatic tokens: `app(OblioManager::class)->tokenProvider($driver, $clientId, $clientSecret)` builds the same provider the `oblio` driver uses.

For a second Oblio account, [`withCredentials()`](#multiple-accounts-withcredentials) is simpler.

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

### When to use it

- The token is obtained and managed by **another system** (a gateway, a central auth service) and your application only receives the string.
- You **validate credentials** when a user saves them in a settings form: `authorize()` throws `OblioException` when they are wrong.
- **One-off scripts**, debugging or connection checks, when you want a fresh token, never from the cache.
- You want **full control** over the token's lifecycle (where it is kept, when it expires, what is logged).

For everyday use, prefer [automatic tokens](#automatic-tokens-recommended): you do not have to handle expiry and the retry after a 401 yourself.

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
