[🇬🇧 English](../en/authentication.md) | 🇷🇴 Română

# Autentificare

> Documentația oficială a API-ului Oblio: [oblio.eu/api](https://www.oblio.eu/api)

**Cuprins**

- [Tokenuri automate (recomandat)](#tokenuri-automate-recomandat)
  - [De ce păstrăm tokenul în cache](#de-ce-păstrăm-tokenul-în-cache)
- [Mai multe conturi: `withCredentials()`](#mai-multe-conturi-withcredentials)
- [Stocare personalizată a tokenului](#stocare-personalizată-a-tokenului)
- [Furnizor de token propriu: `withTokenProvider()`](#furnizor-de-token-propriu-withtokenprovider)
- [Tokenuri manuale](#tokenuri-manuale)
- [Fără credențiale sau token](#fără-credențiale-sau-token)
- [Testare](#testare)

Oblio folosește OAuth 2 client credentials. Un token este valabil `expires_in` secunde (3600). Nu există refresh token: la expirare se cere unul nou.

## Tokenuri automate (recomandat)

Setează credențialele în `.env`:

```dotenv
OBLIO_CLIENT_ID=me@firma.ro        # e-mailul cu care te autentifici
OBLIO_CLIENT_SECRET=...            # Oblio > Setari > Date Cont
```

Atât. La primul apel, pachetul cere un token, îl pune în cache și îl refolosește până cu puțin înainte să expire:

```php
use Oblio\Oblio\Facades\Oblio;

Oblio::series();      // POST authorize/token, apoi GET nomenclature/series
Oblio::vatRates();    // refolosește tokenul din cache
```

### De ce păstrăm tokenul în cache

Un token este valabil o oră. Fără cache, fiecare apel API ar fi precedat de un `POST authorize/token`, adică dublul cererilor și al latenței, pentru un token care era încă valid.

- **Performanță:** un singur round-trip pentru autorizare pe oră, nu unul la fiecare apel.
- **Mai puține cereri către Oblio:** nu consumi inutil limitele de rată ale API-ului cu cereri de token.
- **Un token pentru toată aplicația:** cache-ul este comun pentru requesturi HTTP, workeri de coadă, comenzi și, cu un store partajat (redis, database), pentru toate serverele.
- **Fără erori la expirare:** tokenul se reînnoiește cu `leeway` secunde înainte să expire, iar un 401 neașteptat este tratat automat.
- **Fără „thundering herd”:** lock-urile fac ca, la expirare, un singur proces să ceară tokenul nou, iar restul să-l refolosească.
- **Separarea responsabilităților:** codul tău nu se ocupă de tokenuri, secretul stă doar în `.env`, iar cheia de cache nu expune e-mailul.

Este practica recomandată de OAuth 2 pentru client credentials: tokenul se refolosește până la expirare, nu se cere unul nou la fiecare apel.

### Când folosești această abordare

- Aplicația lucrează cu **un singur cont Oblio**: magazin online, ERP sau CRM intern, aplicație pentru propria firmă.
- Emiți documente din joburi de coadă, comenzi programate sau webhook-uri.
- Nu ai cerințe speciale despre unde se păstrează tokenul.

Este varianta implicită și potrivită pentru majoritatea proiectelor.

- Tokenurile sunt păstrate în cache-ul Laravel, separat pentru fiecare client id. Cheia de cache conține un hash SHA-256 al e-mailului, niciodată e-mailul în sine.
- Când store-ul de cache suportă lock-uri (redis, database, memcached, file, array), procesele concurente așteaptă o singură cerere de token. Lock-ul durează cât poate dura cea mai lentă cerere de token (`timeout` × `retry.times` plus pauzele dintre încercări, minimum 10 secunde), așa că nu expiră în timp ce tokenul este cerut.
- Un token respins cu **401** este eliminat, se cere unul nou și apelul se reîncearcă **o singură dată**. Un al doilea 401 aruncă `OblioException`.

```php
// config/oblio.php
'token' => [
    'cache_store' => env('OBLIO_TOKEN_CACHE_STORE'),  // null = store-ul implicit
    'leeway' => env('OBLIO_TOKEN_LEEWAY', 60),        // reînnoiește cu atâtea secunde înainte de expirare
],
```

Șterge un token din cache, de exemplu după schimbarea secretului:

```php
Oblio::forgetToken();                  // contul configurat
Oblio::forgetToken('other@firma.ro');  // alt cont
```

## Mai multe conturi: `withCredentials()`

`withCredentials()` returnează un driver **nou**, cu propriul token automat, păstrat în cache separat pentru fiecare client id. Instanța partajată nu se modifică, deci e sigur în cozi, Octane și aplicații multi-tenant.

```php
$oblio = Oblio::withCredentials($tenant->oblio_email, $tenant->oblio_secret);

$oblio->createInvoice($invoice);
$oblio->series($tenant->cif);
```

### Când folosești această abordare

- **Aplicații SaaS / multi-tenant**, în care fiecare client își emite facturile pe propriul cont Oblio.
- **Firme de contabilitate** care gestionează mai multe firme, fiecare cu alt cont Oblio.
- **Grupuri de firme** cu mai multe persoane juridice, fiecare cu cont separat.
- Credențialele sunt păstrate **în baza de date** (criptate, de ex. cu cast-ul `encrypted`), nu în `.env`.
- **Joburi de coadă** care primesc tenantul ca parametru: fiecare job își creează driverul, fără să afecteze alte joburi din același worker.

Dacă aplicația folosește un singur cont, rămâi la [tokenurile automate](#tokenuri-automate-recomandat).

În workerii de coadă, pachetul uită driverele deja create înainte de fiecare job (la evenimentul `Looping` al workerului), astfel încât fiecare job pornește cu un driver nou, construit din configurația curentă, și nimic nu trece de la un job la altul.

Nu schimba contul modificând `oblio.client_id` / `oblio.client_secret` cu `config()->set()`. Driverul implicit le citește o singură dată, când este creat, așa că în aceeași cerere HTTP (sau în același worker Octane) apelurile următoare folosesc tot primul cont. CIF-ul se citește la fiecare apel, deci modificările lui `oblio.cif` se aplică. Pentru alt cont, folosește `withCredentials()`.

## Stocare personalizată a tokenului

Leagă propria implementare `Oblio\Oblio\Auth\TokenStore` ca să păstrezi tokenurile în altă parte decât în cache:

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

Tokenurile expirate returnate de `get()` sunt ignorate și reînnoite.

Ca să eviți ca mai mulți workeri să ceară simultan un token nou, implementează și `Oblio\Oblio\Auth\LocksTokens`. `CacheTokenStore` implicit face asta cu un lock de cache, când store-ul suportă lock-uri:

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

După un 401, tokenul se reîmprospătează sub același lock. Dacă alt proces a salvat deja un alt token valid, acela este refolosit.

### Când folosești această abordare

- Nu ai un cache **partajat între servere** (de ex. store `file` pe mai multe instanțe) și vrei ca toate serverele să folosească același token din baza de date.
- Cache-ul este golit des (`cache:clear` la deploy, evicții Redis) și nu vrei să pierzi tokenurile odată cu el.
- Ai cerințe de **securitate sau audit**: tokenuri criptate, păstrate într-un tabel dedicat, într-un vault sau secret manager.
- Vrei să **partajezi tokenul cu alte aplicații** sau servicii (chiar scrise în alt limbaj) care folosesc același cont Oblio.

Dacă cache-ul Laravel îți ajunge, nu ai nevoie de un `TokenStore` propriu.

## Furnizor de token propriu: `withTokenProvider()`

Un `TokenProvider` decide de unde își ia driverul tokenul: îl citește dintr-un `TokenStore`, iar când lipsește sau a expirat, apelează un closure care întoarce un `AccessToken` nou, sub lock când store-ul permite. `withCredentials()` este construit pe el. `withTokenProvider()` întoarce o instanță **nouă** cu furnizorul tău; instanța partajată nu se schimbă.

```php
use Illuminate\Support\Facades\Http;
use Oblio\Oblio\Auth\TokenProvider;
use Oblio\Oblio\Auth\TokenStore;
use Oblio\Oblio\Data\Responses\AccessToken;

$provider = new TokenProvider(
    store: app(TokenStore::class),
    key: TokenProvider::key('me@firma.ro'),     // cheia din cache, e-mailul este hash-uit
    authorize: fn (): AccessToken => AccessToken::fromArray(
        Http::get('https://tokens.internal/oblio')->throw()->json(),
    ),
    leeway: 60,                                 // reînnoiește cu 60 de secunde înainte de expirare
);

$oblio = Oblio::withTokenProvider($provider);
$oblio->series();
```

`Oblio::withTokenProvider(null)` întoarce o instanță fără tokenuri automate. Un token explicit setat cu [`withToken()`](#tokenuri-manuale) are în continuare prioritate față de furnizor.

### Când folosești această abordare

- Tokenurile sunt emise de **alt serviciu** (un broker central de tokenuri, un secret manager), iar aplicația nu trebuie să vadă niciodată secretul Oblio.
- Ai nevoie de o **altă cheie de cache** sau de alt leeway pentru un grup de apeluri decât cele implicite.
- Construiești singur drivere (de exemplu un [driver propriu](installation.md#driver-propriu)) și vrei să primească tokenuri automate: `app(OblioManager::class)->tokenProvider($driver, $clientId, $clientSecret)` construiește același furnizor pe care îl folosește driverul `oblio`.

Pentru un al doilea cont Oblio, [`withCredentials()`](#mai-multe-conturi-withcredentials) este mai simplu.

## Tokenuri manuale

Poți gestiona tokenurile și singur. Un token explicit are întotdeauna prioritate față de cel automat.

```php
$token = Oblio::authorize();                          // mereu un token nou, niciodată din cache
$token = Oblio::authorize('me@firma.ro', 'secret');   // credențiale explicite

$token->access_token;   // "67d6f8817c28d698bdae35728c7a30b02a75bd4d"
$token->expiresAt();    // timestamp unix
$token->isExpired();    // true dacă expiră în mai puțin de 60 de secunde

Oblio::withToken($token)->series();   // instanță nouă (string sau AccessToken)
```

`authorize()` returnează `Oblio\Oblio\Data\Responses\AccessToken`. Lipsa client id-ului aruncă `OblioClientIdMissingException`, iar lipsa secretului aruncă `OblioClientSecretMissingException` (ambele extind `UnexpectedValueException`). Un client id care nu e e-mail aruncă `UnexpectedValueException`. Toate apar înainte de orice cerere, pe orice driver. Credențialele greșite aruncă `OblioException` cu `isUnauthorized() === true`.

`withToken()` returnează întotdeauna o instanță nouă și nu modifică niciodată instanța partajată, deci e sigur în cozi și pe servere care rulează mult timp, cum e Octane. Nu există setter pentru token pe instanța partajată. Un token gol aruncă `Oblio\Oblio\Exceptions\OblioEmptyTokenException` (extinde `InvalidArgumentException`).

### Când folosești această abordare

- Tokenul este obținut și gestionat de **alt sistem** (un gateway, un serviciu central de autentificare) și aplicația ta primește doar stringul.
- **Validezi credențialele** când un utilizator le salvează într-un formular de setări: `authorize()` aruncă `OblioException` dacă sunt greșite.
- **Scripturi punctuale**, debugging sau testarea conexiunii, când vrei sigur un token nou, fără cache.
- Vrei **control complet** asupra ciclului de viață al tokenului (unde se păstrează, când expiră, ce se loghează).

Pentru uz obișnuit, preferă [tokenurile automate](#tokenuri-automate-recomandat): nu trebuie să gestionezi singur expirarea și reîncercarea după 401.

## Fără credențiale sau token

Fără token setat și fără `OBLIO_CLIENT_ID` / `OBLIO_CLIENT_SECRET`, orice apel API aruncă:

```
UnexpectedValueException: Bearer token is missing. ...
```

## Testare

`Oblio::fake()` nu are nevoie de token. Cererile de token făcute cu `authorize()` sunt înregistrate, fără secret:

```php
$fake = Oblio::fake();

// ...

$fake->assertAuthorized('me@firma.ro');
```
