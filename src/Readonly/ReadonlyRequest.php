<?php
declare(strict_types=1);

namespace RequestInterop\Impl\Readonly;

use ReflectionClass;
use ReflectionProperty;
use RequestInterop\Impl\RequestBodyStream;
use RequestInterop\Impl\RequestException;
use RequestInterop\Interface\RequestStruct;
use RequestInterop\Interface\RequestTypeAliases;
use UploadInterop\Interface\UploadStruct;
use UploadInterop\Interface\UploadTypeAliases;
use UriInterop\Impl\ImmutableUri;

/**
 * @phpstan-import-type request_body_array from RequestTypeAliases
 * @phpstan-import-type request_cookies_array from RequestTypeAliases
 * @phpstan-import-type request_headers_array from RequestTypeAliases
 * @phpstan-import-type request_method_string from RequestTypeAliases
 * @phpstan-import-type request_query_array from RequestTypeAliases
 * @phpstan-import-type request_server_array from RequestTypeAliases
 * @phpstan-import-type upload_structs_array from UploadTypeAliases
 */
readonly class ReadonlyRequest implements RequestStruct
{
    /** @var request_body_array */
    public array $body;

    /** @var request_cookies_array */
    public array $cookies;

    /** @var request_headers_array */
    public array $headers;

    public RequestBodyStream $bodyStream;

    /** @var request_method_string */
    public string $method;

    /** @var request_query_array */
    public array $query;

    /** @var request_server_array */
    public array $server;

    /** @var upload_structs_array */
    public array $uploads;

    public ImmutableUri $uri;

    /**
     * @param request_body_array $body
     * @param request_cookies_array $cookies
     * @param request_headers_array $headers
     * @param request_method_string $method
     * @param request_query_array $query
     * @param request_server_array $server
     * @param upload_structs_array $uploads
     */
    public function __construct(
        array $body,
        array $cookies,
        array $headers,
        RequestBodyStream $bodyStream,
        string $method,
        array $query,
        array $server,
        array $uploads,
        ImmutableUri $uri,
    ) {
        $this->body = $this->immutable($body);
        $this->cookies = $this->immutable($cookies);
        $this->headers = $this->immutable($headers);
        $this->bodyStream = $bodyStream;
        $this->method = $method;
        $this->query = $this->immutable($query);
        $this->server = $this->immutable($server);
        $this->uploads = $this->immutableUploads($uploads);
        $this->uri = $uri;
    }

    /**
     * Rebuilds an array by value, so that a reference element does not stay
     * shared with the original. An array nested deeper than the type aliases
     * allow is dropped.
     *
     * @template T of array
     * @param T $orig
     * @return T
     */
    protected function immutable(array $orig, int $depth = 17) : mixed
    {
        $copy = [];

        foreach ($orig as $key => $value) {
            if (is_null($value) || is_scalar($value)) {
                $copy[$key] = $value;
                continue;
            }

            if (is_array($value)) {
                if ($depth > 1) {
                    $copy[$key] = $this->immutable($value, $depth - 1);
                }

                continue;
            }

            throw new RequestException(
                'Immutable values must be null, scalar, or array.',
            );
        }

        /** @var T */
        return $copy;
    }

    /**
     * As immutable(), but for an array of UploadStruct instances whose
     * properties are readonly.
     *
     * @template T of array
     * @param T $orig
     * @return T
     */
    protected function immutableUploads(array $orig, int $depth = 17) : mixed
    {
        $copy = [];

        foreach ($orig as $key => $value) {
            if ($value instanceof UploadStruct && $this->isReadonlyUpload($value)) {
                $copy[$key] = $value;
                continue;
            }

            if (is_array($value)) {
                if ($depth > 1) {
                    $copy[$key] = $this->immutableUploads($value, $depth - 1);
                }

                continue;
            }

            throw new RequestException(
                'Immutable uploads must be readonly UploadStruct or array.',
            );
        }

        /** @var T */
        return $copy;
    }

    /**
     * Tells if each UploadStruct property of an upload is readonly.
     */
    protected function isReadonlyUpload(UploadStruct $upload) : bool
    {
        $properties = (new ReflectionClass(UploadStruct::class))->getProperties();

        foreach ($properties as $property) {
            $name = $property->getName();

            if (! (new ReflectionProperty($upload, $name))->isReadOnly()) {
                return false;
            }
        }

        return true;
    }
}
