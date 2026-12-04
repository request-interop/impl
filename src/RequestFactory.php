<?php
declare(strict_types=1);

namespace RequestInterop\Impl;

use RequestInterop\Interface\RequestStruct;
use RequestInterop\Interface\RequestStructFactory;
use RequestInterop\Interface\RequestTypeAliases;
use Throwable;
use UploadInterop\Impl\UploadFactory;
use UploadInterop\Interface\UploadStructFactory;
use UploadInterop\Interface\UploadTypeAliases;
use UriInterop\Interface\UriStruct;

/**
 * @phpstan-import-type request_cookies_array from RequestTypeAliases
 * @phpstan-import-type request_headers_array from RequestTypeAliases
 * @phpstan-import-type request_body_array from RequestTypeAliases
 * @phpstan-import-type request_method_string from RequestTypeAliases
 * @phpstan-import-type request_query_array from RequestTypeAliases
 * @phpstan-import-type request_server_array from RequestTypeAliases
 * @phpstan-import-type upload_files_array from UploadTypeAliases
 * @phpstan-import-type upload_structs_array from UploadTypeAliases
 */
abstract class RequestFactory implements RequestStructFactory
{
    /** @var request_body_array */
    protected array $body;

    /** @var request_headers_array */
    protected array $headers;

    /** @var request_method_string */
    protected string $method;

    /** @var upload_structs_array */
    protected array $uploads;

    protected UriStruct $uri;

    public function __construct(
        protected RequestGlobals $globals = new RequestGlobals(),
        protected RequestBodyStream $bodyStream = new RequestBodyStream(),
        protected UploadStructFactory $uploadFactory = new UploadFactory(),
    ) {
        $this->headers = $this->getHeaders();
        $this->method = $this->getMethod();
        $this->body = $this->getBody();
        $this->uploads = $this->getUploads();
        $this->uri = $this->getUri();
    }

    abstract public function newRequest() : RequestStruct;

    abstract protected function getUri() : UriStruct;

    /**
     * @return request_body_array
     */
    protected function getBody() : array
    {
        return match ($this->getBodyType()) {
            'application/json' => $this->getBodyTypeJson(),
            'application/xml' => $this->getBodyTypeXml(),
            'text/xml' => $this->getBodyTypeXml(),
            'application/x-www-form-urlencoded' => $this->getBodyTypeForm(),
            default => $this->globals->_POST,
        };
    }

    protected function getBodyType() : ?string
    {
        $type = null;

        if (! isset($this->headers['content-type'])) {
            return $type;
        }

        // cut at ';', ',' or ' ' as PHP does; HTTP allows a tab before ';'
        $value = ltrim((string) $this->headers['content-type'], " \t");
        $part = substr($value, 0, strcspn($value, ";, \t"));
        $regex = '/^[!#$%&\'*+.^_`|~0-9A-Za-z-]+\/[!#$%&\'*+.^_`|~0-9A-Za-z-]+$/';

        if (preg_match($regex, $part) === 1) {
            $type = strtolower($part);
        }

        return $type;
    }

    /**
     * @return request_body_array
     */
    protected function getBodyTypeForm() : array
    {
        // PHP fills $_POST only when the method is exactly POST
        if (
            $this->globals->_POST !== []
            || ($this->globals->_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
        ) {
            return $this->globals->_POST;
        }

        // parse_str() warns past max_input_vars
        [$body] = $this->silencedCall(
            function () : array {
                parse_str((string) $this->bodyStream, $body);

                return $body;
            },
        );

        /** @var request_body_array */
        return $body;
    }

    /**
     * @return request_body_array
     */
    protected function getBodyTypeJson() : array
    {
        // THROW ON ERROR?

        /** @var ?request_body_array $body */
        $body = json_decode(
            (string) $this->bodyStream,
            true,
            512,
            JSON_BIGINT_AS_STRING,
        );

        return is_array($body) ? $body : [];
    }

    /**
     * @return request_body_array
     */
    protected function getBodyTypeXml() : array
    {
        // SimpleXML is an optional extension
        if (! function_exists('simplexml_load_string')) {
            return $this->globals->_POST;
        }

        // read first, so that a failed read leaves libxml's mode as it was
        $content = (string) $this->bodyStream;
        $oldInternalErrors = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $xml = simplexml_load_string($content, options: LIBXML_NOCDATA);

        libxml_clear_errors();
        libxml_use_internal_errors($oldInternalErrors);
        $json = (string) json_encode($xml);

        /** @var ?request_body_array $body */
        $body = json_decode($json, true, 512, JSON_BIGINT_AS_STRING);
        return is_array($body) ? $body : [];
    }

    /**
     * @return request_headers_array
     */
    protected function getHeaders() : array
    {
        $headers = [];

        // headers prefixed with HTTP_*
        foreach ($this->globals->_SERVER as $key => $val) {
            if (is_string($key) && substr($key, 0, 5) === 'HTTP_') {
                $key = substr($key, 5);
                $key = str_replace('_', '-', strtolower($key));
                $headers[$key] = (string) $val;
            }
        }

        // RFC 3875 headers not prefixed with HTTP_*
        if (($this->globals->_SERVER['CONTENT_LENGTH'] ?? '') !== '') {
            $headers['content-length'] = (string) $this->globals
                ->_SERVER['CONTENT_LENGTH'];
        }

        if (($this->globals->_SERVER['CONTENT_TYPE'] ?? '') !== '') {
            $headers['content-type'] = (string) $this->globals
                ->_SERVER['CONTENT_TYPE'];
        }

        // an .htaccess rewrite under PHP-FPM can leave Authorization only here
        if (
            ! isset($headers['authorization'])
            && ($this->globals->_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '') !== ''
        ) {
            $headers['authorization'] = (string) $this->globals
                ->_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }

        // Apache with mod_php leaves Authorization out of $_SERVER
        if (! isset($headers['authorization'])) {
            foreach ($this->getApacheRequestHeaders() as $key => $val) {
                if (
                    is_string($key)
                    && strtolower($key) === 'authorization'
                    && is_string($val)
                ) {
                    $headers['authorization'] = $val;
                }
            }
        }

        return $headers;
    }

    /**
     * Calls a function with PHP warnings and notices silenced, so that no
     * error handler turns one into an exception. Returns the call's result
     * and the first message silenced.
     *
     * @template T
     * @param callable() : T $call
     * @return array{T, ?string}
     */
    protected function silencedCall(callable $call) : array
    {
        $error = null;

        set_error_handler(
            function (
                int $errno,
                string $errstr,
            ) use (&$error) : bool {
                $error ??= $errstr;

                return true;
            },
        );

        try {
            return [$call(), $error];
        } finally {
            restore_error_handler();
        }
    }

    /**
     * @return array<array-key, mixed>
     */
    protected function getApacheRequestHeaders() : array
    {
        return function_exists('apache_request_headers')
            ? apache_request_headers()
            : [];
    }

    /**
     * @return request_method_string
     */
    protected function getMethod() : string
    {
        $method = strtoupper(
            trim($this->globals->_SERVER['REQUEST_METHOD'] ?? ''),
        );

        if ($method === '') {
            $method = 'GET';
        }

        $override = strtoupper(
            trim($this->headers['x-http-method-override'] ?? ''),
        );

        // as in Symfony, an override to GET, HEAD, CONNECT, or TRACE is ignored
        if (
            $method === 'POST'
            && preg_match('/^[!#$%&\'*+.^_`|~0-9A-Za-z-]+$/D', $override) === 1
            && ! in_array($override, ['GET', 'HEAD', 'CONNECT', 'TRACE'], true)
        ) {
            $method = $override;
        }

        return $method;
    }

    /**
     * @return upload_structs_array
     */
    protected function getUploads()
    {
        try {
            return $this->uploadFactory
                ->newUploadsFromFiles($this->globals->_FILES);
        } catch (Throwable $e) {
            throw new RequestException(
                "Could not parse uploads: {$e->getMessage()}",
                previous: $e,
            );
        }
    }

    /**
     * @return array{scheme:non-empty-string}
     */
    protected function getUriScheme() : array
    {
        $server = $this->globals->_SERVER + ['HTTPS' => ''];

        // as FILTER_VALIDATE_BOOL reads it; ext-filter is optional
        $isHttps = in_array(
            strtolower(trim($server['HTTPS'], " \t\n\r\v")),
            ['1', 'true', 'on', 'yes'],
            true,
        );

        return $isHttps ? ['scheme' => 'https'] : ['scheme' => 'http'];
    }

    /**
     * @return array{host:string, port:?int}
     */
    protected function getUriHostAndPort() : array
    {
        $server = $this->globals->_SERVER
            + [
                'HTTP_HOST' => null,
                'SERVER_ADDR' => null,
                'SERVER_NAME' => null,
                'SERVER_PORT' => null,
            ];

        // a host header with a bad host or port is not used
        if (
            is_string($server['HTTP_HOST'])
            && preg_match(
                '~^(?<host>\[[^\]]*]|[^:]*)(:(?<port>[0-9]*))?$~D',
                $server['HTTP_HOST'],
                $matches,
                PREG_UNMATCHED_AS_NULL,
            )
            && $this->isHost($matches['host'])
            && (int) $matches['port'] <= 65535
        ) {
            return [
                'host' => $matches['host'],
                'port' => ($matches['port'] ?? '') === ''
                    ? null
                    : (int) $matches['port'],
            ];
        }

        $port = $this->getServerPort($server['SERVER_PORT']);

        foreach ([$server['SERVER_ADDR'], $server['SERVER_NAME']] as $host) {
            if (! is_string($host)) {
                continue;
            }

            if ($this->isIpv6($host)) {
                return ['host' => "[{$host}]", 'port' => $port];
            }

            if ($this->isHost($host)) {
                return ['host' => $host, 'port' => $port];
            }
        }

        throw new RequestException('Could not determine host and port.');
    }

    /**
     * Is it a reg-name without a comma, or a bracketed IPv6 address?
     */
    protected function isHost(string $host) : bool
    {
        if (str_starts_with($host, '[')) {
            $ip = substr($host, 1, -1);

            return str_ends_with($host, ']') && $this->isIpv6($ip);
        }

        $regex = '/^(?:[A-Za-z0-9._~!$&\'()*+;=-]|%[0-9A-Fa-f]{2})+$/D';

        return preg_match($regex, $host) === 1;
    }

    /**
     * Is it an IPv6 address, as FILTER_VALIDATE_IP reads it? ext-filter is
     * optional.
     */
    protected function isIpv6(string $ip) : bool
    {
        // inet_pton() can take a zone ID, a long hextet, or a leading 0
        if (
            preg_match('/^[0-9A-Fa-f:.]+$/D', $ip) !== 1
            || preg_match(
                    '/[0-9A-Fa-f]{5}|(?<![0-9A-Fa-f])0[0-9]+(?=\.)|\.0[0-9]/',
                    $ip,
                )
                === 1
        ) {
            return false;
        }

        $packed = inet_pton($ip);

        return is_string($packed) && strlen($packed) === 16;
    }

    protected function getServerPort(?string $port) : ?int
    {
        if ($port === null || preg_match('/^[0-9]+$/D', $port) !== 1) {
            return null;
        }

        return (int) $port <= 65535 ? (int) $port : null;
    }

    protected function removeFragment(string $target) : string
    {
        // a request target has no fragment, so a # ends it
        return explode('#', $target, 2)[0];
    }

    /**
     * @return array{path:string, query:?string}
     */
    protected function splitTarget(string $target) : array
    {
        // an absolute-form request target carries a scheme and authority
        $target = (string) preg_replace(
            '~^[A-Za-z][A-Za-z0-9+.-]*://[^/?#]*~',
            '',
            $target,
        );

        $parts = explode('?', $target, 2);

        return [
            // an asterisk-form or authority-form request target has no path
            'path' => str_starts_with($parts[0], '/') ? $parts[0] : '',
            'query' => $parts[1] ?? null,
        ];
    }

    /**
     * @return array{path:string, query:?string}
     */
    protected function getUriPathAndQuery() : array
    {
        $server = $this->globals->_SERVER
            + [
                'IIS_WasUrlRewritten' => '',
                'PHP_SELF' => '',
                'QUERY_STRING' => null,
                'UNENCODED_URL' => '',
            ];

        if (
            $server['IIS_WasUrlRewritten'] === '1'
            && $server['UNENCODED_URL'] !== ''
        ) {
            return $this->splitTarget(
                $this->removeFragment((string) $server['UNENCODED_URL']),
            );
        }

        if (isset($server['REQUEST_URI'])) {
            $parts = $this->splitTarget(
                $this->removeFragment($server['REQUEST_URI']),
            );

            $query = $server['QUERY_STRING'] ?? '';

            return [
                'path' => $parts['path'],
                'query' => $query === '' ? $parts['query'] : $query,
            ];
        }

        $self = (string) $server['PHP_SELF'];

        return [
            // a path with no leading slash would run into the host
            'path' => str_starts_with($self, '/') ? $self : '',
            'query' => $server['QUERY_STRING'] === ''
                ? null
                : $server['QUERY_STRING'],
        ];
    }
}
