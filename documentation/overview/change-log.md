# Duktig PHP Microservice - Development documentation

## Change Log

Each release of **Duktig PHP Framework** contains detailed explanation about changes.  

Changes in this file will be described new to old, for instance, you will see on top of this list every latest changes. 

### Version 1.2.2

**Fixed request header lookup in the `Request` library**

Header names are now matched in any letter case. For example, `$request->headers('X-Real-IP')` returns the value of a header sent as `X-Real-Ip`.

**Security fix: command injection in `Lib\HTTP\Client::sendRequestAsync()`**

The method builds a shell command for the `curl` binary. Its values were not escaped, so a URL, method, header, data or file path containing a quote could run commands on the server. All these values are now escaped with `escapeshellarg()`.

Data is now sent with `--data-raw`, so data starting with `@` is sent as text instead of making curl read a local file.

**Fixed file uploads in `Lib\HTTP\Client::sendRequestAsync()`**

Requests with files failed, because `curl` does not accept a data option together with files. With files, the request is now sent as `multipart/form-data`:

- `$data` must be an array or a URL encoded string. Its values are sent as form fields. JSON data with files throws an `InvalidArgumentException`.
- A `Content-Type` given in `$headers` is ignored, so that `curl` can set it.

**Fixed PHP deprecations**

PHP deprecation warnings are turned into exceptions by the error handler, so the following were fixed:

- `Lib\HTTP\Client`: removed the call to `curl_close()`, deprecated in PHP 8.5.
- `Lib\DataGenerator`: replaced `lcg_value()`, deprecated in PHP 8.4, with `Random\Randomizer::getFloat()`. This requires PHP 8.3 or newer.
- `System\HTTP\Request`: the optional parameters of `paths()` and `files()` are now explicitly nullable.

**Minimum PHP version is now 8.3.38**

`composer.json` requires `php >=8.3.38`. PHP 7.4 is no longer supported.

**Why:** on December 17, 2026, PHP published security releases that fix 15 vulnerabilities with CVE identifiers. The fixed versions are:

| PHP branch | Fixed version |
|------------|---------------|
| 8.2        | 8.2.37        |
| 8.3        | 8.3.38        |
| 8.4        | 8.4.29        |
| 8.5        | 8.5.14        |
| 8.6        | 8.6.1         |

Fixes that matter most for this framework:

- **MySQL (mysqlnd):** string escaping bypass with the `gb18030` charset, which can lead to SQL injection (CVE-2026-151070).
- **MySQL (mysqlnd):** memory over-reads in server packets (CVE-2026-151083).
- **PHP-FPM:** cross-site scripting in the sample status page (CVE-2026-150387).
- **Shell escaping:** bypass with legacy charsets, which can lead to command injection (CVE-2026-128988).
- **OPcache / JIT:** crashes and memory corruption (CVE-2026-150690, CVE-2026-150691).

The full list is in the [PHP 8 ChangeLog](https://www.php.net/ChangeLog-8.php).

**What you need to do:** install the fixed version of your PHP branch or newer, and restart PHP. Changing `composer.json` does not update PHP itself. Note that `>=8.3.38` does not reject unpatched versions of later branches, such as 8.5.13, so check your version with `php -v`. 

**Docker images updated**

- `php-fpm`: from `php:7.4-fpm` to `php:8.5.14-fpm`.
- `php-cli-cron`: from `ubuntu:latest` to `php:8.5.14-cli`, with the same PHP extensions as `php-fpm`.

Rebuild the images to apply this: `docker compose build --pull`.

The documentation now states the new PHP and PHPUnit versions.

### Version 1.2.1

**Fixed the `Request` Library form data handling**

From Now, the Request library handles requests as `multipart/form-data`.

**Fixed the method `floatRange()` in `Valid` library**

In some cases, string numbers didn't validate well.
From now, it will validate float numbers received as string. 

### Version 1.2.0

**New Validation rules in `Validation` library**

---


`uid` - New rule option requires to contain only UID value.

Example: 03b1f406-aa16-47b5-9d86-40c2adc9dc67


```php
<?php

// Validate if string is uid
$validation = Validator::validateJson(
  $request->rawInput(),
  [
    'uid1' => 'uid',
    'uid2' => 'uid:!required'
  ]
);
```

**New Validation methods in `Valid` library**

---

```php
<?php

// Validates is a value is UID
$value = '03b1f406-aa16-47b5-9d86-40c2adc9dc67';

if(Valid::uid($value)) {
  // code here
}

// Validates if a value is any type of phone number
$value = '+37495565003';

if(Valid::phoneNumberAny($value) {
  // code here
}

```

**Simple correction in the HTTP Request library.**

From now, it allows to set default value as an array in the `input()` method.

```php
// Previously this allowed only scalar values to set as default.
$parms = $request->input('params', []); 
```


### Version 1.1.0

**New Validation rules in Validation library**


---


`ids` - New rule option in `array` rule, requires array to contain only id numbers. 


```php
<?php

// Validate if array contains only Ids
$validation = Validator::validateJson(
  $request->rawInput(),
  [
    # Array containing ids with specified length, min, max
    'ids_array1' => 'array:::ids',
    'ids_array2' => 'array:1:5:ids',
    'ids_array2' => 'array:1:5:ids:!required'
  ]
);
```


---


`unique` - New rule option in `array` rule, requires array to contain only unique values. 


```php
<?php
// Validate if array contains only Unique values
$validation = Validator::validateJson(
  $request->rawInput(),
  [
    # Array containing ids, unique values with specified length, min, max
    'unique_array1' => 'array:::unique',
    'ids_unique_array2' => 'array:1:5:ids:unique',
    'ids_unique_array2' => 'array:1:5:ids:unique:!required'
  ]
);
```


---


`!empty` - sub-rule to disallow empty values


Value should be specified or not set in request/data structure array. 

```php
<?php

// Validate if array contains only Ids
$validation = Validator::validateJson(
  $request->rawInput(),
  [
    # URL not required
    'url2' => 'url:!required:!empty',
  ]
);
```


---


`latitude`, `longitude` - validate Latitude and Longitude values


```php
<?php

$validation = Validator::validateJson(
  $request->rawInput(),
  [
    'lat' => 'latitude',
    'lng' => 'longitude'
  ]
);
```


---


`date_time_iso` - validate Date Time ISO: 8601


```php
<?php

$validation = Validator::validateJson(
  $request->rawInput(),
  [
    'date_time' => 'date_time_iso'
  ]
);
```

`phone` - validate a phone number with E.164 format

```php
<?php

$validation = Validator::validateJson(
  $request->rawInput(),
  [
    'phone' => 'phone'
  ]
);
```

*File: kernel/lib/Validator.php*


**New Validation methods in `Valid` library to validate for Latitude/Longitude, Date Time ISO: 8601 and Phone number with E.164 format**

```php
<?php

if(Valid::latitude($value)) {
  // code here
}

if(Valid::longitude($value)) {
  // code here
}

if(Valid::dateTimeIso($value)) {
  // code here
}


if(Valid::phoneNumberE164($value)) {
  // code here
}

```

*File: kernel/lib/Valid.php*



**New Database library to support PostgreSQL Server functionality**


This library will provide the functionality to perform operations with PostgreSQL Database.

See [PostgreSQL](../kernel/libraries/db/postgresql.md)

*File: kernel/lib/db/PostgreSQL.php*


**New System library `Env` allows to define environment variables from `.env.` file and System (Docker).** 

>NOTE: The system will load all environment variables from file `.env` located in project root dir by **automatically** 

```php
<?php

// This will be loaded by system in bootstrap. Default .env file located in project dir
\System\Env::load();

// Load custom environment file
$myCustomEnv = \System\Env::load('.my_env');

// Get item value from loaded environment variables
// the second argument of the method is default to return
$customValue = \System\Env::get('PROJECT_STATUS', 'development');
```

**New way to load environment variables to Configuration files**

The system will automatically load to parse the content of `/.env` file and set environment variables inside project.

In case if a variable with the same name exists in the System/Docker container, the last will be used.

>NOTE: A Docker container environment variables always will replace values defined in environment file if exists. 

From now, with `Env::get('item');` you can use environment variables in your code, including main application configuration file. 

