<?php
declare(strict_types=1);

namespace RequestInterop\Impl;

use StreamInterop\Interface\StringableStream;
use Throwable;

class RequestBodyStream implements StringableStream
{
    use SilencedCall;

    /**
     * How much of the body to read at a time.
     */
    protected const int INPUT_CHUNK = 65536;

    /**
     * @inheritdoc
     */
    public array $metadata {
        get {
            return $this->isOpen() ? stream_get_meta_data($this->resource) : [];
        }
    }

    /**
     * @var resource
     */
    protected mixed $resource;

    /**
     * Has the whole body been read once, so that any seek can succeed?
     */
    protected bool $isLoaded = false;

    /**
     * Has the constructor run, whether or not the resource opened?
     */
    protected bool $isInitialized = false;

    /**
     * The ID of the object that the constructor or __clone() last ran for.
     */
    protected ?int $objectId = null;

    public function __construct(?string $content = null)
    {
        if ($this->isInitialized) {
            throw new RequestBodyStreamException(
                'Cannot re-initialize a request body stream.',
            );
        }

        $this->isInitialized = true;
        $this->objectId = spl_object_id($this);

        $uri = $content === null ? 'php://input' : 'php://memory';
        $mode = $content === null ? 'rb' : 'wb+';

        // a replaced or unregistered php:// wrapper leaves the stream not open
        [$resource] = $this->silencedCall(fn () => fopen($uri, $mode));

        if (! is_resource($resource)) {
            return;
        }

        if ($content !== null) {
            $written = $this->silencedCall(fn () => fwrite($resource, $content))[0];
            $rewound = $this->silencedCall(fn () => rewind($resource))[0];

            // a stand-in that cannot write or rewind leaves the stream not open
            if ($written !== strlen($content) || $rewound !== true) {
                fclose($resource);
                return;
            }
        }

        $this->resource = $resource;
    }

    public function __get(string $name) : never
    {
        throw new RequestBodyStreamException(
            'Cannot read undefined property ' . static::class . "::\${$name}.",
        );
    }

    public function __set(string $name, mixed $value) : never
    {
        throw new RequestBodyStreamException(
            'Cannot create dynamic property ' . static::class . "::\${$name}.",
        );
    }

    // without this, ?? and a nested isset() call __get()
    public function __isset(string $name) : bool
    {
        return false;
    }

    /**
     * Gives the clone its own handle, so that destroying one does not close
     * the resource of the other.
     */
    public function __clone()
    {
        // unlike clone, a direct __clone() call runs on the original
        if ($this->objectId === spl_object_id($this)) {
            throw new RequestBodyStreamException(
                'Cannot call __clone() directly on a request body stream.',
            );
        }

        $this->objectId = spl_object_id($this);

        if (! $this->isOpen()) {
            return;
        }

        $content = null;
        $uri = 'php://input';
        $mode = 'rb';

        // a clone that throws here is destroyed, closing a shared resource
        try {
            $position = $this->tell();

            if (($this->metadata['uri'] ?? '') !== 'php://input') {
                $content = $this->subString(0);
                $uri = 'php://memory';
                $mode = 'wb+';
            }

            [$resource] = $this->silencedCall(fn () => fopen($uri, $mode));

            if (is_resource($resource) && $content !== null) {
                $written = $this->silencedCall(
                    fn () => fwrite($resource, $content),
                )[0];

                if ($written !== strlen($content)) {
                    fclose($resource);
                    $resource = null;
                }
            }
        } catch (Throwable $e) {
            /** @phpstan-ignore unset.possiblyHookedProperty (a clone must not share the original's resource) */
            unset($this->resource);
            throw $e;
        }

        // a clone that cannot open its own resource must not share this one
        if (! is_resource($resource)) {
            /** @phpstan-ignore unset.possiblyHookedProperty (a clone must not share the original's resource) */
            unset($this->resource);
            return;
        }

        $this->resource = $resource;
        $this->isLoaded = false;
        $this->seek($position);
    }

    /**
     * PHP would serialize the resource as the integer 0.
     *
     * @return array<string, mixed>
     */
    public function __serialize() : array
    {
        throw new RequestBodyStreamException(
            'Cannot serialize a stream that encapsulates a resource.',
        );
    }

    /**
     * @param array<array-key, mixed> $data
     */
    public function __unserialize(array $data) : void
    {
        throw new RequestBodyStreamException(
            'Cannot unserialize a stream that encapsulates a resource.',
        );
    }

    public function __destruct()
    {
        // unserialize() of a C: payload skips __unserialize() and the constructor
        if (isset($this->resource) && ! $this->isClosed()) {
            fclose($this->resource);
        }
    }

    /**
     * @inheritdoc
     */
    public function __toString() : string
    {
        return $this->subString(0);
    }

    /**
     * @inheritdoc
     */
    public function isClosed() : bool
    {
        return isset($this->resource)
            && strtolower(get_resource_type($this->resource)) === 'unknown';
    }

    /**
     * @inheritdoc
     */
    public function isOpen() : bool
    {
        return isset($this->resource)
            && strtolower(get_resource_type($this->resource)) === 'stream';
    }

    /**
     * @inheritdoc
     * @param ?int $length
     */
    public function subString(int $offset, ?int $length = null) : string
    {
        if ($length !== null && $length < 0) {
            throw new RequestBodyStreamException(
                "Call to subString() failed; length must be null or 0 or more, got {$length}.",
            );
        }

        $initial = $this->tell();

        try {
            $this->load();

            if ($offset < 0) {
                $this->seek($offset, SEEK_END);
            } else {
                $this->seek($offset);
            }

            $string = $this->read($length);
        } finally {
            $this->seek($initial);
        }

        return $string;
    }

    /**
     * Reads the whole body once; a seek on php://input past what was read
     * leaves nothing to read.
     */
    protected function load() : void
    {
        if ($this->isLoaded) {
            return;
        }

        do {
            [
                $chunk,
                $error,
            ] = $this->silencedCall(
                fn () => fread($this->resource, self::INPUT_CHUNK),
            );

            if ($chunk === false) {
                throw new RequestBodyStreamException(
                    'Read failed on request body' . $this->reason($error),
                );
            }
        } while ($chunk !== '' && ! feof($this->resource));

        $this->isLoaded = true;
    }

    protected function assertIsOpen(string $operation) : void
    {
        if (! $this->isOpen()) {
            throw new RequestBodyStreamException(
                "{$operation} failed on request body; the resource is not open",
            );
        }
    }

    protected function tell() : int
    {
        $this->assertIsOpen('Tell');
        $position = ftell($this->resource);

        if ($position === false) {
            throw new RequestBodyStreamException("Tell failed on request body");
        }

        return $position;
    }

    protected function seek(int $offset, int $whence = SEEK_SET) : void
    {
        $this->assertIsOpen('Seek');

        [
            $result,
            $error,
        ] = $this->silencedCall(fn () => fseek($this->resource, $offset, $whence));

        if ($result === -1) {
            throw new RequestBodyStreamException(
                'Seek failed on request body' . $this->reason($error),
            );
        }
    }

    protected function read(?int $length) : string
    {
        $this->assertIsOpen('Read');

        [
            $string,
            $error,
        ] = $this->silencedCall(
            fn () => stream_get_contents($this->resource, $length),
        );

        // stream_get_contents() warns on a userland wrapper it cannot stat
        if ($string === '' && $error !== null) {
            [
                $probe,
                $probeError,
            ] = $this->silencedCall(fn () => fread($this->resource, 1));

            $string = $probe === '' && $probeError === null ? '' : false;
            $error = $probeError ?? $error;
        }

        if ($string === false) {
            throw new RequestBodyStreamException(
                'Read failed on request body' . $this->reason($error),
            );
        }

        return $string;
    }
}
