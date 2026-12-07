<?php
declare(strict_types=1);

namespace RequestInterop\Impl;

class FakeRequestBodyStream extends RequestBodyStream
{
    /** @param resource $resource */
    public function setResource(mixed $resource) : void
    {
        $this->resource = $resource;
    }

    public function callTell() : int
    {
        return $this->tell();
    }

    public function callSeek(int $offset) : void
    {
        $this->seek($offset);
    }

    public function callLoad() : void
    {
        $this->load();
    }

    public function callRead(?int $length) : string
    {
        return $this->read($length);
    }
}
