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

## Exceptions

Constructing either factory throws a `RequestException` when no host can be
found, as under the CLI: `$_SERVER` has no usable `Host` header,
`SERVER_ADDR`, or `SERVER_NAME`. It also throws one when the upload factory
cannot parse `$_FILES`, with the upload factory's exception as the previous
one, and a `RequestBodyStreamException` when it cannot read a JSON, XML, or
form body.

When an upload factory given to `ReadonlyRequestFactory` returns an upload
that is not an `UploadStruct` with readonly properties, `newRequest()` throws
a `RequestException`.

## Request Method

The `$method` comes from `REQUEST_METHOD`, trimmed and in upper case, or is
`GET` if that is missing or empty. On a `POST`, an `X-HTTP-Method-Override`
header, trimmed and in upper case, replaces it when its value is a valid method
token (e.g. `PATCH`) other than `GET`, `HEAD`, `CONNECT`, or `TRACE`; any other
value leaves the `POST`.

## Request Body

The `$body` comes from `$_POST`. For a `Content-Type` of `application/json`,
`application/xml`, or `text/xml`, it is the decoded body instead. For
`application/x-www-form-urlencoded`, it is the parsed body when `$_POST` is
empty and the method in `$_SERVER` is not exactly `POST`, since PHP fills
`$_POST` only for that method. A `POST` keeps `$_POST`, even when PHP left it
empty for a body over `post_max_size`.

For a `multipart/form-data` body sent with a method other than exactly `POST`,
`RequestGlobals` takes `$_POST` and `$_FILES` from `request_parse_body()`,
unless either already holds values. As for a multipart `POST`, `$bodyStream` is
then empty, and a factory given its own body stream still takes `$body` and
`$uploads` from `php://input`. Two cases differ from a `POST`:

- Past `max_input_vars`, `max_file_uploads`, or `max_multipart_body_parts`,
  `request_parse_body()` throws after reading the body, so `$body`, `$uploads`,
  and `$bodyStream` are all empty; a `POST` keeps the fields and files within
  the limit.
- After code has read `php://input`, or has called `request_parse_body()`
  without keeping what it returned, `request_parse_body()` returns empty arrays.
  So a second `RequestGlobals` in the same request gets none; a second factory
  can share the first one's, as in
  `new ReadonlyRequestFactory(globals: $globals)`.

An XML body is decoded with SimpleXML, and its array has the shape that
`json_encode()` gives a SimpleXML element. CDATA text is kept, but an element
with a namespace prefix is left out, and an element that has text can lose its
attributes; for example, `<a><b x="1">t</b><c y="2"/></a>` gives
`['b' => 't', 'c' => ['@attributes' => ['y' => '2']]]`. Without the SimpleXML
extension, an XML body gives `$_POST`.

## Request Headers

The `$headers` come from the `HTTP_*`, `CONTENT_TYPE`, and `CONTENT_LENGTH`
values in `$_SERVER`. When `$_SERVER` has no `HTTP_AUTHORIZATION`, the
`authorization` header comes from `REDIRECT_HTTP_AUTHORIZATION`, which an
`.htaccess` rewrite under PHP-FPM can leave instead, or else from
`apache_request_headers()`, since under Apache with `mod_php` `$_SERVER` has no
`HTTP_AUTHORIZATION` by default.
