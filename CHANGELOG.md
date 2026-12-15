# Change Log

## 1.2.0

Update to interface 1.2.0, and fix bugs found in review.

- Requires interface `^1.2`, and uri-interop/impl and upload-interop/impl
  `^1.1`; ext-filter is no longer needed.
- A missing `REQUEST_METHOD` gives `GET` instead of throwing.
- `X-HTTP-Method-Override` applies only to a `POST`, and cannot make it `GET`,
  `HEAD`, `CONNECT`, or `TRACE`.
- An empty `CONTENT_TYPE` or `CONTENT_LENGTH` gives no header, and
  `authorization` falls back to `REDIRECT_HTTP_AUTHORIZATION`, then
  `apache_request_headers()`.
- A form or multipart body sent with a method other than `POST` is parsed.
- An XML body keeps its CDATA text, and falls back to `$_POST` without
  SimpleXML.
- An invalid Host header gives way to `SERVER_ADDR` or `SERVER_NAME`, and one
  without a port gives a null port instead of `SERVER_PORT`.
- The URI path drops any fragment and an absolute-form target's authority; an
  empty `QUERY_STRING` gives the target's query.
- The superglobals are copied by value, without shared references or arrays
  nested deeper than the types allow; `$server`, `$query`, and `$cookies` hold
  only strings.
- An upload factory failure throws a `RequestException`.
- ReadonlyRequest refuses uploads that are not readonly, and
  MutableRequestFactory gives each request its own URI.
- RequestBodyStream clones get their own handle, and `subString()` reads the
  whole body first.
- RequestBodyStream throws when closed, serialized, constructed twice, cloned
  by a direct `__clone()` call, or given a dynamic property, and is not open
  when its `php://` stream fails.

## 1.0.0

Stable release.

## 1.0.0-alpha1

Initial release.

