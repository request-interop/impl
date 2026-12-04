<?php
declare(strict_types=1);

namespace RequestInterop\Impl;

use RequestInterop\Interface\RequestTypeAliases;
use UploadInterop\Interface\UploadTypeAliases;

/**
 * @phpstan-import-type request_cookies_array from RequestTypeAliases
 * @phpstan-import-type request_body_array from RequestTypeAliases
 * @phpstan-import-type request_query_array from RequestTypeAliases
 * @phpstan-import-type request_server_array from RequestTypeAliases
 * @phpstan-import-type upload_files_array from UploadTypeAliases
 */
readonly class RequestGlobals
{
    /** @var request_cookies_array */
    public array $_COOKIE;

    /** @var request_query_array */
    public array $_GET;

    /** @var upload_files_array */
    public array $_FILES;

    /** @var request_body_array */
    public array $_POST;

    /** @var request_server_array */
    public array $_SERVER;

    public function __construct()
    {
        /** @var request_cookies_array $cookie */
        $cookie = $this->copyStrings($_COOKIE);
        $this->_COOKIE = $cookie;

        /** @var request_query_array $get */
        $get = $this->copyStrings($_GET);
        $this->_GET = $get;

        /** @var upload_files_array $files */
        $files = $this->copy($_FILES, 18);
        $this->_FILES = $files;

        /** @var request_body_array $post */
        $post = $this->copy($_POST);
        $this->_POST = $post;

        $this->_SERVER = $this->copyServer($_SERVER);
    }

    /**
     * Rebuilds an array by value, so that a reference or an object in the
     * original does not stay shared with the copy; any value that is not null,
     * scalar, or array is dropped. An array nested deeper than the aliases
     * allow is dropped too; `$_FILES` allows one more level, for a group array.
     *
     * @param array<array-key, mixed> $array
     * @return array<array-key, mixed>
     */
    protected function copy(array $array, int $depth = 17) : array
    {
        $copy = [];

        foreach ($array as $key => $val) {
            if (is_null($val) || is_scalar($val)) {
                $copy[$key] = $val;
            } elseif (is_array($val) && $depth > 1) {
                $copy[$key] = $this->copy($val, $depth - 1);
            }
        }

        return $copy;
    }

    /**
     * Casts each scalar value to a string, and drops any other (such as `argv`).
     *
     * @param array<array-key, mixed> $server
     * @return request_server_array
     */
    protected function copyServer(array $server) : array
    {
        $copy = [];

        foreach ($server as $key => $val) {
            if (is_scalar($val)) {
                $copy[$key] = $this->castToString($val);
            }
        }

        return $copy;
    }

    /**
     * As copy(), but casts each scalar value to a string and drops a null, as
     * the aliases for `$_GET` and `$_COOKIE` allow only strings and arrays.
     *
     * @param array<array-key, mixed> $array
     * @return array<array-key, mixed>
     */
    protected function copyStrings(array $array, int $depth = 17) : array
    {
        $copy = [];

        foreach ($array as $key => $val) {
            if (is_scalar($val)) {
                $copy[$key] = $this->castToString($val);
            } elseif (is_array($val) && $depth > 1) {
                $copy[$key] = $this->copyStrings($val, $depth - 1);
            }
        }

        return $copy;
    }

    protected function castToString(bool|int|float|string $value) : string
    {
        if (is_bool($value)) {
            $value = (int) $value;
        }

        // (string) rounds to the precision ini; var_export() round-trips
        return is_float($value) ? var_export($value, true) : (string) $value;
    }
}
