# Duktig PHP Microservice - Development documentation

## Application Libraries

**Table of Contents**

1. [What Are Libraries](#what-are-libraries)
2. [Namespace and Directory Map](#namespace-and-directory-map)
3. [Kernel Libraries Reference](#kernel-libraries-reference)
4. [Creating an Application Library from Scratch](#creating-an-application-library-from-scratch)
5. [Extending a Kernel Library](#extending-a-kernel-library)
6. [Using Libraries](#using-libraries)
7. [Common Patterns](#common-patterns)

---

## What Are Libraries

Libraries are reusable utility classes that encapsulate logic which does not belong to controllers, middleware, or models. They have no framework-imposed interface — a library is a plain PHP class that can be used anywhere in the application.

The framework ships with a set of **kernel libraries** (`Lib\*`) that provide common functionality: data validation, caching, JWT handling, HTTP clients, data generation, and more. Application developers build **application libraries** (`App\Lib\*`) on top of these, either by creating standalone classes or by extending kernel ones.

---

## Namespace and Directory Map

Two namespaces are available for library code, configured via PSR-4 autoloading in `/src/composer.json`:

| Namespace | Directory | Purpose |
|---|---|---|
| `Lib\` | `/src/kernel/lib/` | Framework-provided kernel libraries |
| `App\Lib\` | `/src/app/Lib/` | Application-specific libraries |

```json
"autoload": {
    "psr-4": {
        "App\\":    "app\\",
        "System\\": "kernel\\system\\classes\\",
        "Lib\\":    "kernel\\lib\\"
    }
}
```

Both namespaces are available everywhere — in controllers, middleware, models, workers, and other libraries.

**Application library directory structure:**

```
src/app/Lib/
├── Auth.php                             # Permission checking utility
├── Accounts/
│   └── Account/
│       └── Auth.php                     # JWT auth — extends \Lib\Auth\Jwt
└── Development/
    └── Examples/
        ├── ExampleLibClass.php          # Standalone example library
        └── ExampleExtendedValidClass.php  # Extends \Lib\Valid
```

---

## Kernel Libraries Reference

These are the ready-to-use libraries provided by the framework. They are used directly or extended by application libraries.

### Authentication

| Class | Description |
|---|---|
| `Lib\Auth\Jwt` | JWT encode, decode, and signature verification. Supports HS256/512 and RS256/512. Designed to be extended. |
| `Lib\Auth\Password` | Password hashing (`encrypt`) and verification (`verify`) using PHP's `PASSWORD_DEFAULT`. |
| `Lib\Auth\Storage` | Stores and manages token lifecycle data in Redis. |

### Caching

| Class | Description |
|---|---|
| `Lib\Cache\Redis` | Redis client wrapper. Supports string and JSON (array) values, TTL expiry, and delete. Requires instantiation with a config array. |

### Database

| Class | Description |
|---|---|
| `Lib\Db\MySQLi` | MySQL/MariaDB driver. Base class for all MySQL models. |
| `Lib\Db\MySQLiUtility` | Extends `MySQLi`. Admin utilities: list tables, get CREATE TABLE syntax. |
| `Lib\Db\PostgreSQL` | PostgreSQL driver. Base class for all PostgreSQL models. |
| `Lib\Db\PostgreSqlUtility` | Extends `PostgreSQL`. Admin utilities: database size inspection. |

### Data & Validation

| Class | Description |
|---|---|
| `Lib\Valid` | Individual field validation: `alpha`, `alphaNumeric`, `email`, `id`, `creditCard`, etc. Designed to be extended. |
| `Lib\Validator` | Rule-string engine for validating structured request payloads (e.g., `'required\|email'`, `'password:6:256'`). |
| `Lib\Data` | String utilities: wildcard matching, slug/URL generation. |
| `Lib\DataGenerator` | Random data generation: UUIDs, passwords, emails, names, dates, IP addresses, lat/lng, etc. |
| `Lib\Date` | Date/time utilities: elapsed time string, time-ago, date range intersection. |

### HTTP

| Class | Description |
|---|---|
| `Lib\HTTP\Client` | CURL-based HTTP client. Sends GET/POST/PUT/DELETE requests with headers and file uploads. |
| `Lib\HTTP\ClientInfo` | Reads client IP (proxy-aware) and User-Agent from server variables. |

### Events

| Class | Description |
|---|---|
| `Lib\Events\Event` | Event data structure. Build an event, attach data, and publish it to a Redis channel. |
| `Lib\Events\IntermediateEvents` | Redis Pub/Sub transport layer. Extended by application event handlers. |

### Other

| Class | Description |
|---|---|
| `Lib\Benchmarking` | Performance checkpoints: record named timestamps and memory snapshots, report durations. |
| `Lib\LocationByIP` | Looks up a country from an IP address using a configured external service. |

---

## Creating an Application Library from Scratch

A standalone application library is a plain PHP class with no required parent or interface.

### Step 1: Create the file

Place the file under `/src/app/Lib/{Domain}/{Subdomain}/`.

```php
<?php
/**
 * Pricing calculator
 *
 * Handles discount and tax calculations for order totals.
 *
 * @author Your Name <your@email.com>
 * @license see License.md
 * @version 1.0.0
 */
namespace App\Lib\Orders;

/**
 * Class Pricing
 *
 * @package App\Lib\Orders
 */
class Pricing {

    private float $taxRate;

    public function __construct(float $taxRate = 0.20) {
        $this->taxRate = $taxRate;
    }

    public function applyDiscount(float $total, float $discountPercent): float {
        return $total * (1 - ($discountPercent / 100));
    }

    public function addTax(float $total): float {
        return $total * (1 + $this->taxRate);
    }

    public static function formatCurrency(float $amount, string $symbol = '$'): string {
        return $symbol . number_format($amount, 2);
    }
}
```

### Step 2: Use it in a controller, middleware, or model

```php
use App\Lib\Orders\Pricing;

$pricing = new Pricing(0.15);
$discounted = $pricing->applyDiscount(100.00, 10);
$final = $pricing->addTax($discounted);

$response->sendJson([
    'total' => Pricing::formatCurrency($final)
], 200);
```

No registration or configuration is needed — the PSR-4 autoloader resolves the class automatically.

---

## Extending a Kernel Library

Application libraries can extend any kernel library to inherit its functionality and add domain-specific methods.

### Example 1: Extending `\Lib\Valid`

The `ExampleExtendedValidClass` in `/src/app/Lib/Development/Examples/` demonstrates this pattern:

```php
<?php
/**
 * Extended validation class example
 *
 * Adds custom validation methods on top of the kernel Valid class.
 *
 * @author Your Name <your@email.com>
 * @license see License.md
 * @version 1.0.0
 */
namespace App\Lib\Development\Examples;

/**
 * Class ExampleExtendedValidClass
 *
 * @package App\Lib\Development\Examples
 */
class ExampleExtendedValidClass extends \Lib\Valid {

    /**
     * Check if $a is greater than $b
     */
    public function numGreaterThen(int $a, int $b): bool {
        return $a > $b;
    }

    /**
     * Check if $a is less than $b
     */
    public static function numLessThan(int $a, int $b): bool {
        return $a < $b;
    }

    // All methods from \Lib\Valid are inherited:
    // ExampleExtendedValidClass::email($value)
    // ExampleExtendedValidClass::alpha($value)
    // ExampleExtendedValidClass::creditCard($value)
    // etc.
}
```

**Using the extended class:**

```php
use App\Lib\Development\Examples\ExampleExtendedValidClass;

$validator = new ExampleExtendedValidClass();

// Custom method
$isGreater = $validator->numGreaterThen(10, 5);    // true

// Inherited kernel method
$isValidEmail = ExampleExtendedValidClass::email('user@example.com');  // true
```

---

### Example 2: Extending `\Lib\Auth\Jwt`

The real-world `Auth` library in `/src/app/Lib/Accounts/Account/Auth.php` extends the kernel JWT class to add account-specific token generation and Redis storage:

```php
<?php
/**
 * Account authorization library
 *
 * Generates and stores JWT access and refresh tokens.
 *
 * @author Your Name <your@email.com>
 * @license see License.md
 * @version 1.0.0
 */
namespace App\Lib\Accounts\Account;

use System\Config;
use Lib\Auth\Storage;
use Lib\Auth\Password;
use Lib\HTTP\ClientInfo;

/**
 * Class Auth
 *
 * @package App\Lib\Accounts\Account
 */
class Auth extends \Lib\Auth\Jwt {

    /**
     * Generate access and refresh tokens, store in Redis, and return to caller.
     */
    public static function Authorize(array $account, $request): array {

        $config = Config::get()['JWT'];
        $deviceId = md5($request->headers('User-Agent') . ClientInfo::ipAddress());

        $accessToken  = static::AccessToken($account, $deviceId);
        $refreshToken = static::RefreshToken($account, $deviceId);

        // Store token metadata in Redis
        Storage::setAuthData($account, $deviceId, $accessToken, $refreshToken, $config);

        return [
            'access_token'  => $accessToken,
            'expires_in'    => static::AccessTokenExpiresIn(),
            'refresh_token' => $refreshToken
        ];
    }

    /**
     * Generate a signed access token (calls parent \Lib\Auth\Jwt::encode())
     */
    public static function AccessToken(array $account, string $deviceId): string {
        $config = Config::get()['JWT'];

        $payload = [
            'iss'    => $config['iss'],
            'aud'    => $config['aud'],
            'sub'    => $config['sub'],
            'jti'    => $config['jti'],
            'exp'    => strtotime($config['exp']),
            'userId' => $account['userId'],
            'roleId' => $account['roleId'],
        ];

        // Calls the inherited encode() from \Lib\Auth\Jwt
        return parent::encode($payload, $config['secretKey']);
    }

    /**
     * Return access token expiration timestamp
     */
    public static function AccessTokenExpiresIn(): int {
        return strtotime(Config::get()['JWT']['exp']);
    }
}
```

**Using in a controller:**

```php
use App\Lib\Accounts\Account\Auth;

$tokens = Auth::Authorize($accountData, $request);

$response->sendJson([
    'access_token'  => $tokens['access_token'],
    'expires_in'    => $tokens['expires_in'],
    'refresh_token' => $tokens['refresh_token']
], 200);
```

---

## Using Libraries

### Static methods (no instantiation needed)

Most kernel utility libraries expose only static methods:

```php
use Lib\DataGenerator;
use Lib\Data;
use Lib\Date;
use Lib\Valid;
use Lib\Validator;
use Lib\HTTP\ClientInfo;
use Lib\Auth\Password;

$uuid      = DataGenerator::createUUID();
$slug      = Data::formatIdStr('My Article Title');
$elapsed   = Date::timeElapsedString('2024-01-01 00:00:00');
$isEmail   = Valid::email('user@example.com');
$clientIp  = ClientInfo::ipAddress();
$hash      = Password::encrypt('my-secret');
```

### Instantiated libraries (require a config array)

Libraries that manage connections must be instantiated:

```php
use Lib\Cache\Redis as CacheClient;
use System\Config;

$cache = new CacheClient(Config::get()['Redis']['SystemCaching']);
$cache->setArray('my_key', ['foo' => 'bar'], 300);
$data  = $cache->getArray('my_key');
$cache->del('my_key');
```

```php
use Lib\HTTP\Client as HttpClient;

$response = HttpClient::sendRequest(
    'https://api.example.com/data',
    'POST',
    ['key' => 'value'],
    ['Authorization' => 'Bearer ' . $token]
);
```

### Validation in controllers

```php
use Lib\Validator;

$errors = Validator::validateJson(
    $request->rawInput(),
    [
        'email'    => 'required|email',
        'password' => 'required|password:8:256',
        'age'      => 'required|int_range:18:120'
    ]
);

if (!empty($errors)) {
    $response->sendJson(['errors' => $errors], 422);
    return false;
}
```

### Permission checking with `App\Lib\Auth`

```php
use App\Lib\Auth;

// Returns false and auto-sends a 403 response if permission is missing
if (!Auth::CheckPermission($middlewareData, 'admin_panel', $response)) {
    return false;
}
```

---

## Common Patterns

### Library with configuration dependency

When a library needs values from `app.php`, read them in the constructor or in each method using `Config::get()`:

```php
namespace App\Lib\Notifications;

use System\Config;
use Lib\HTTP\Client as HttpClient;

class Mailer {

    private array $config;

    public function __construct() {
        $this->config = Config::get()['Mailer'];
    }

    public function send(string $to, string $subject, string $body): bool {
        $response = HttpClient::sendRequest(
            $this->config['apiUrl'],
            'POST',
            compact('to', 'subject', 'body'),
            ['Authorization' => 'Bearer ' . $this->config['apiKey']]
        );

        return $response['status'] === 200;
    }
}
```

Add the config block to `/src/app/config/app.php`:

```php
'Mailer' => [
    'apiUrl' => Env::get('MAILER_URL'),
    'apiKey' => Env::get('MAILER_KEY')
]
```

### Combining multiple kernel libraries

Application libraries commonly compose several kernel libraries:

```php
namespace App\Lib\Security;

use Lib\Auth\Jwt;
use Lib\Auth\Storage;
use Lib\Cache\Redis as CacheClient;
use Lib\HTTP\ClientInfo;
use System\Config;

class TokenManager extends Jwt {

    public static function revoke(string $userId): void {
        $config = Config::get();

        $cache = new CacheClient($config['Redis']['SystemCaching']);
        $cache->del('token:' . $userId);

        Storage::revokeAllForUser($userId);
    }

    public static function getClientFingerprint(): string {
        return md5(ClientInfo::ipAddress() . ClientInfo::userAgent());
    }
}
```

### Benchmarking library performance

```php
use Lib\Benchmarking;

Benchmarking::checkPoint('start');

$data = $myLib->expensiveOperation();

Benchmarking::checkPoint('after_lib');

$results = Benchmarking::getResults();
// $results contains duration and memory delta per checkpoint
```

---

## Related Documentation

- [Controllers](./controllers.md) — Where libraries are most commonly instantiated and called
- [Middleware](./middleware.md) — Libraries used for pre-request checks and data injection
- [Models](./models.md) — Database driver libraries that models extend
