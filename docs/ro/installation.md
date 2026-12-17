[🇬🇧 English](../en/installation.md) | 🇷🇴 Română

# Instalare și configurare

> Documentația oficială a API-ului Oblio: [oblio.eu/api](https://www.oblio.eu/api)

**Cuprins**

- [Variabile de mediu](#variabile-de-mediu)
- [Drivere](#drivere)
  - [Driver propriu](#driver-propriu)
- [CIF implicit](#cif-implicit)
- [Reîncercări și limite de rată](#reîncercări-și-limite-de-rată)

```bash
composer require directsoft/laravel-oblio
php artisan vendor:publish --tag="oblio-config"   # opțional, creează config/oblio.php
```

## Variabile de mediu

```dotenv
OBLIO_DRIVER=oblio                 # oblio | log | null | un driver propriu
OBLIO_BASE_URI=https://www.oblio.eu/api   # implicit, rar se schimbă
OBLIO_CLIENT_ID=you@example.com    # e-mailul cu care te autentifici în Oblio
OBLIO_CLIENT_SECRET=xxxxxxxx       # Oblio > Setari > Date Cont (se schimbă la resetarea parolei)
OBLIO_CIF=RO12345678               # firma implicită pentru orice apel fără CIF explicit
OBLIO_TIMEOUT=30                   # secunde
OBLIO_RETRY_TIMES=3                # numărul total de încercări la 429 / erori de conexiune
OBLIO_RETRY_SLEEP_MS=1000
OBLIO_HTTP_USER_AGENT=             # opțional
```

## Drivere

Oblio nu are mediu sandbox: orice apel cu credențiale reale emite facturi reale, trimite e-Facturi la ANAF și modifică stocul real. Driverele permit fiecărui mediu să aleagă cât din toate acestea se întâmplă, fără nicio modificare în codul aplicației. În producție se folosește `oblio`. În staging și local se folosește `log`, care arată exact payload-urile, fără să emită documente. În CI și teste se folosește `null`, care nu are nevoie de credențiale sau de rețea. Driverul se alege din `OBLIO_DRIVER`, deci același cod rulează peste tot și se schimbă doar `.env`. Pentru aserțiuni în teste, folosește [`Oblio::fake()`](errors-and-testing.md#obliofake).

| Driver | Comportament |
|---|---|
| `oblio` | Apelează API-ul real. |
| `log` | Nu trimite nimic. Scrie fiecare apel în loggerul implicit și maschează datele personale (detalii client, e-mailuri, telefoane, IBAN-uri, chei API). Cheile mascate sunt listate în `oblio.log.redact` și `oblio.log.redact_groups`. Util pentru staging. |
| `null` | Nu trimite nimic și returnează răspunsuri goale. |

```php
Oblio::driver('log')->series();   // folosește un anumit driver o singură dată
```

Toate driverele sunt aceeași clasă `OblioDriver` și diferă doar prin transport (`HttpTransport`, `LogTransport` sau `NullTransport`). Validarea datelor (credențiale, câmpuri obligatorii) funcționează identic peste tot. Singurele diferențe: `log` și `null` nu trimit nimic și acceptă lipsa CIF-ului.

### Driver propriu

`OblioManager` este un `Manager` Laravel, deci poți înregistra drivere proprii cu `extend()`. Callback-ul primește containerul și întoarce un `OblioDriverInterface`, de obicei un `OblioDriver` cu un transport propriu (`Oblio\Oblio\Transport\Transport`: `authorize()`, `send()`, `download()`):

```php
use Illuminate\Contracts\Config\Repository;
use Oblio\Oblio\Drivers\OblioDriver;
use Oblio\Oblio\OblioManager;
use Oblio\Oblio\Transport\HttpTransport;

// AppServiceProvider::boot()
$this->app->make(OblioManager::class)->extend('audit', function ($app) {
    return new OblioDriver(new AuditTransport($app->make(HttpTransport::class)), $app->make(Repository::class));
});
```

Îl alegi cu `OBLIO_DRIVER=audit` sau o singură dată cu `Oblio::driver('audit')`. Un driver propriu nu primește singur tokenuri automate: învelește-l cu [`withTokenProvider()`](authentication.md#furnizor-de-token-propriu-withtokenprovider), folosind `$manager->tokenProvider($driver, $clientId, $clientSecret)`.

Metodele care există doar în clasa driverului tău sunt transmise de facade și de `OblioInterface` către driverul curent, deci `Oblio::metodaMea()` funcționează fără să treci prin `Oblio::driver()`.

## CIF implicit

Orice metodă care are nevoie de o firmă acceptă `?string $cif` ca ultim argument. Dacă lipsește, se folosește `config('oblio.cif')`. Dacă niciunul nu e setat, se aruncă `Oblio\Oblio\Exceptions\OblioCifMissingException` înainte de a trimite vreo cerere.

```php
use Oblio\Oblio\Exceptions\OblioCifMissingException;

try {
    Oblio::series();
} catch (OblioCifMissingException $e) {
    // setează OBLIO_CIF sau transmite CIF-ul: Oblio::series('RO12345678')
}
```

Driverul `null` nu o aruncă niciodată: fără CIF trimite unul gol.

```php
Oblio::series();             // OBLIO_CIF
Oblio::series('RO99999999'); // altă firmă din același cont
```

## Reîncercări și limite de rată

Oblio permite 30 de cereri la 100 de secunde pentru crearea documentelor și 30 de cereri la 10 secunde pentru restul. Pachetul reîncearcă la HTTP 429 și la erori de conexiune, de `retry.times` ori în total.

Citirile, editarea documentelor și cancel/restore se reîncearcă întotdeauna. Cererile care nu trebuie executate de două ori (crearea documentelor, încasarea, ștergerea, trimiterea e-Factura, modificarea webhook-urilor) se reîncearcă **doar dacă payload-ul are `idempotencyKey`**, astfel încât o reîncercare să nu poată crea o factură duplicat sau înregistra o încasare de două ori. Setează `OBLIO_RETRY_TIMES=1` pentru a dezactiva reîncercările.
