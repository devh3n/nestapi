# NestAPI PHP Client

[![PHP Version](https://img.shields.io/badge/php-%5E8.4-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![License: MIT](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)

A dynamic PHP client for the [NestAPI](https://nestapi.ir) web services. Call any service by its route name without adding service-specific classes to your application. For the current service catalogue, API key instructions, parameter requirements, and response details, see the [NestAPI usage guide](https://nestapi.ir/api-usage).

## Contents

- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Quick start](#quick-start)
- [Authentication](#authentication)
- [Calling services](#calling-services)
- [Parameters and query encoding](#parameters-and-query-encoding)
- [Versions](#versions)
- [Responses](#responses)
- [Errors and exceptions](#errors-and-exceptions)
- [Configuration and custom HTTP clients](#configuration-and-custom-http-clients)
- [Troubleshooting](#troubleshooting)
- [Testing](#testing)
- [License](#license)

## Features

- Dynamic service routing from PHP method names or exact route strings.
- Named parameters or one associative array, encoded in the URL query string.
- Immutable API-version and API-key switching.
- A read-only response object with dot-path lookup and `ArrayAccess`.
- Typed API exceptions mapped from NestAPI's `error.code`.
- A default Guzzle HTTP client, with support for injected PSR-18 and PSR-17 implementations.

## Requirements

- PHP 8.4 or later
- Composer

Composer installs Guzzle and the PSR HTTP interfaces required by the library. PHPUnit is installed as a development dependency for running the test suite.

## Installation

Install the package in your Composer project:

```bash
composer require nestapi/nestapi
```

Then include Composer's autoloader in your PHP application:

```php
require __DIR__ . '/vendor/autoload.php';
```

## Quick start

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use NestApi\NestApi;

$api = new NestApi(apikey: 'YOUR_API_KEY');
$result = $api->bmi(age: 30, weight: 70, height: 175);

echo $result['bmi'];
echo $result->get('input.age');
```

An API key is optional to the client, but individual services may require one. If configured, the key is sent in the `Authorization: Bearer ...` header. See [Authentication](#authentication).

## Authentication

Pass the API key to the constructor. Avoid hard-coding real keys in source control; load them from your deployment environment instead:

```php
$apiKey = getenv('NESTAPI_KEY');
$api = new NestApi(apikey: is_string($apiKey) ? $apiKey : null);
```

The constructor accepts `null` (the default) and sends no authorization header when the key is null or an empty string. To create an authenticated copy of an existing client, use `withApiKey()`:

```php
$publicApi = new NestApi();
$authenticatedApi = $publicApi->withApiKey('YOUR_API_KEY');
```

`withApiKey()` returns a new client and rejects a blank key with `InvalidArgumentException`; the original client is unchanged. Authentication requirements depend on the selected service. Consult the [NestAPI usage guide](https://nestapi.ir/api-usage).

## Calling services

### Dynamic method names

Any non-public method call is treated as a service name. Each uppercase letter other than the first becomes a hyphen followed by its lowercase form:

| PHP method | Service route |
|---|---|
| `$api->chatAi()` | `chat-ai` |
| `$api->chatAI()` | `chat-a-i` |
| `$api->ipInfo()` | `ip-info` |
| `$api->searchShazam()` | `search-shazam` |

The default base URL is `https://api.nestapi.ir`; the API version and service route are part of the path. For example:

```php
$api->ipInfo(ip: '8.8.8.8');
// POST https://api.nestapi.ir/v1/ip-info?ip=8.8.8.8
```

Dynamic service calls use `POST`. Parameters are sent in the query string, not in a request body.

### Exact routes and HTTP methods

Use `call()` when you want to supply the route exactly as it appears in the API catalogue. It does not convert the route name and sends a `POST` request:

```php
$api->call('search-mobile', ['q' => 'nestapi']);
```

Use `request()` to choose the HTTP method explicitly. The method is converted to uppercase, but parameters are still sent in the query string for every method:

```php
$api->request('GET', 'ip-info', ['ip' => '8.8.8.8']);
$api->request('POST', 'search-mobile', ['q' => 'nestapi']);
```

Services named `call`, `request`, or `version` collide with the client's public methods. PHP method names are case-insensitive, so use `call()` to reach a service with one of those names:

```php
$api->call('version');
```

### Service names and availability

Service routes, parameter names, required API keys, and response data are defined by NestAPI and may vary by service or API version. This client deliberately does not keep a fixed service registry or validate service-specific parameters locally. Use the [NestAPI usage guide](https://nestapi.ir/api-usage) as the source of truth for currently available services and their schemas.

## Parameters and query encoding

Supply parameters using PHP named arguments or one associative array:

```php
$api->bmi(age: 30, weight: 70, height: 175);

$api->bmi([
    'age' => 30,
    'weight' => 70,
    'height' => 175,
]);
```

Parameters must have names. Positional arguments and mixing an array with named arguments throw `InvalidArgumentException` before a request is sent:

```php
$api->bmi(30, 70);                         // InvalidArgumentException
$api->bmi(['age' => 30], weight: 70);       // InvalidArgumentException
$api->call('bmi', [30, 70]);                // InvalidArgumentException
```

Values are encoded using RFC 3986 URL encoding:

| PHP value | Query-string behavior |
|---|---|
| String, integer, or float | Encoded as a named parameter |
| `true` / `false` | Sent as `true` / `false` |
| `null` | Omitted |
| List | Sent as repeated keys, such as `ids=1&ids=2` |
| Numeric top-level parameter key | Rejected; parameters must be named |

For example:

```php
$api->request('POST', 'some-service', [
    'enabled' => true,
    'tags' => ['php', 'api'],
    'optional' => null,
]);
// ...?enabled=true&tags=php&tags=api
```

Service-specific validation is performed by NestAPI. The client only checks that parameter keys are named; it does not know whether a service accepts a given parameter or value.

## Versions

The default API version is `1`; requests use a path of the form `/v1/{service}`. Set the initial version in the constructor or create an immutable copy with `withVersion()`:

```php
$api = new NestApi(apikey: 'YOUR_API_KEY', version: 2);
$v2Api = $api->withVersion(2);

// $api continues to use v2; $v2Api uses v2.
$api->instagramDownloader();
$v2Api->instagramDownloader();
```

`version()` is a deprecated alias for `withVersion()`. Version numbers must be positive integers; zero or a negative value throws `InvalidArgumentException`. The client does not automatically select a latest version. A version value returned in response metadata does not change the request version.

## Responses

Every successful response returns a `NestApi\Http\Response` with three read-only properties:

| Property | Value |
|---|---|
| `data` | Service result. It may be an array, list, string, number, boolean, or `null`. |
| `meta` | Service-defined metadata; `null` if the response omits it. |
| `source` | Source information as an array; an empty array if absent or not an object. |

Example:

```php
$result = $api->bmi(age: 30, weight: 70, height: 175);

$result->data;                 // Full service data
$result->meta;                 // Optional service metadata
$result->source['name'];       // For example, "NestAPI"
```

### Reading response data

`get()` reads a dot-separated path within `data`. Numeric path segments can address list entries:

```php
$result->get('bmi');
$result->get('input.age');
$result->get('items.0.id');
$result->get('missing', 'not available');
```

The default is returned only when a path does not exist or cannot be traversed through arrays. If the requested key exists and its value is `null`, `get()` returns `null` rather than the default.

`Response` also implements read-only `ArrayAccess`. It reads top-level keys from `data`:

```php
$result['bmi'];               // Same as the top-level data value
isset($result['bmi']);        // Whether the key exists and is not null
$result['missing'];           // null if absent
```

Array access does not traverse nested paths. Use `get()` for nested values. Attempting to assign or unset an array offset throws `LogicException`. The `data`, `meta`, and `source` properties are also read-only.

## Errors and exceptions

When a response contains `success: false`, the client throws an exception in the `NestApi\Exception` namespace. The API error message is preserved, but branch on `errorCode` rather than message text because messages may change.

| API `error.code` or condition | Exception |
|---|---|
| `BAD_REQUEST` | `BadRequestException` |
| `NOT_FOUND` | `ServiceOrResultNotFoundException` |
| `UNAUTHORIZED` | `UnauthorizedException` |
| `FORBIDDEN` | `ForbiddenException` |
| `PARAM_NOT_FOUND`, `INVALID_PARAM_VALUE` | `ValidationException` |
| `UPSTREAM_UNAVAILABLE` | `UpstreamUnavailableException` |
| `EMPTY_ANSWER` | `EmptyAnswerException` |
| `INTERNAL_ERROR`, or another error with HTTP status 500 or higher | `ServerException` |
| Any other API error | `ApiException` |

All API exceptions extend `ApiException`, which exposes:

- `errorCode`: the server's `error.code`, or an empty string if none was supplied.
- `status`: the HTTP status code.
- `details`: the server's optional error details, with a service-defined shape.

`TransportException` is not an `ApiException`. It is thrown when the HTTP client reports a network/transport failure, the response body is not valid JSON, or the JSON response does not contain a boolean `success` field. A valid JSON API error with `success: false` instead produces an `ApiException` subclass.

```php
use NestApi\Exception\ApiException;
use NestApi\Exception\TransportException;
use NestApi\Exception\ValidationException;

try {
    $result = $api->bmi(age: 500, weight: 70, height: 175);
} catch (ValidationException $e) {
    echo $e->errorCode;
    var_dump($e->status, $e->details);
} catch (ApiException $e) {
    // A different error was returned by the API.
} catch (TransportException $e) {
    // No usable API response arrived.
}
```

Catch `TransportException` separately if your application needs to handle all failures. Local input errors such as invalid versions or unnamed parameters are `InvalidArgumentException`s and occur before the HTTP request.

## Configuration and custom HTTP clients

The constructor accepts the following options:

| Option | Type | Default | Description |
|---|---|---|---|
| `apikey` | `?string` | `null` | Optional bearer token. |
| `version` | `int` | `1` | Positive API version. |
| `baseUrl` | `string` | `https://api.nestapi.ir` | API base URL. Trailing slashes are removed. |
| `timeout` | `float` | `30.0` | Positive timeout in seconds for the default Guzzle client only. |
| `client` | `?Psr\Http\Client\ClientInterface` | `null` | Custom PSR-18 HTTP client. |
| `requestFactory` | `?Psr\Http\Message\RequestFactoryInterface` | `null` | Custom PSR-17 request factory. |

Example:

```php
$api = new NestApi(
    apikey: 'YOUR_API_KEY',
    version: 1,
    baseUrl: 'https://api.nestapi.ir',
    timeout: 30,
    client: $psr18Client,
    requestFactory: $psr17Factory,
);
```

With no injected client or request factory, the library uses Guzzle for both. Its default HTTP client uses a 30-second timeout and enables TLS certificate verification. The `timeout` option applies only to this default client; configure timeouts on your own PSR-18 client. A timeout less than or equal to zero is rejected when the default client is created.

The client sends an `Accept: application/json` header. It adds `Authorization: Bearer ...` only when a non-empty API key is configured.

## Troubleshooting

### `cURL error 60`

PHP cannot find a CA certificate bundle. TLS verification is enabled for the default client; configure PHP to use a certificate bundle in `php.ini`:

```ini
curl.cainfo = "/path/to/cacert.pem"
```

Certificate bundles are available from [curl.se](https://curl.se/docs/caextract.html).

### `TransportException`

Check network connectivity and the API URL. This exception also indicates that the response body could not be decoded as JSON or did not contain a boolean `success` field. API errors with valid response JSON are reported as `ApiException` subclasses instead.

### Authentication and service validation errors

Confirm that the selected service requires the API key you are using, and that its parameter names and values match the [NestAPI usage guide](https://nestapi.ir/api-usage). The library forwards service parameters; NestAPI validates them.

## Testing

Install the development dependencies and run the PHPUnit suite from the repository root:

```bash
composer install
composer test
```

## License

Released under the [MIT License](LICENSE).
