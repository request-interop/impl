# Request-Interop Implementation

There are two reference implementations: one is readonly, and cannot be modified after construction; the other is mutable.

## Readonly

```php
use RequestInterop\Impl\Readonly\ReadonlyRequest;
use RequestInterop\Impl\Readonly\ReadonlyRequestFactory;

$factory = new ReadonlyRequestFactory();
$request = $factory->newRequest();
assert($request instanceof ReadonlyRequest);
```


## Mutable

```php
use RequestInterop\Impl\Mutable\MutableRequest;
use RequestInterop\Impl\Mutable\MutableRequestFactory;

$factory = new MutableRequestFactory();
$request = $factory->newRequest();
assert($request instanceof MutableRequest);
```

## Request Method

The `$method` comes from `REQUEST_METHOD`, or is `GET` if that is missing or
empty. On a `POST`, an `X-HTTP-Method-Override` header whose value is a valid
method token (e.g. `PATCH`) replaces it; any other value leaves the `POST`.
