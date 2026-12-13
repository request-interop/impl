<?php
declare(strict_types=1);

namespace RequestInterop\Impl;

class FakeStream
{
    /** @var string[] */
    private static array $failOps = [];

    /** @var string[] */
    private static array $throwOps = [];

    public static string $content = '';

    /**
     * Makes each operation fail with a warning, as a failing stream does.
     */
    public static function failOn(string ...$ops) : void
    {
        self::$failOps = $ops;
    }

    /**
     * Makes each operation throw, as a stand-in that throws does.
     */
    public static function throwOn(string ...$ops) : void
    {
        self::$throwOps = $ops;
    }

    public static function reset() : void
    {
        self::$failOps = [];
        self::$throwOps = [];
        self::$content = '';
    }

    /** @var resource|null */
    public $context;

    private int $position = 0;

    /** @param ?string $openedPath */
    public function stream_open(
        string $path,
        string $mode,
        int $options,
        ?string &$openedPath,
    ) : bool
    {
        return ! $this->fails('open');
    }

    public function stream_read(int $count) : false|string
    {
        if ($this->fails('read')) {
            return false;
        }

        $chunk = substr(self::$content, $this->position, $count);
        $this->position += strlen($chunk);
        return $chunk;
    }

    public function stream_write(string $data) : int
    {
        if ($this->fails('write')) {
            return 0;
        }

        return strlen($data);
    }

    public function stream_tell() : false|int
    {
        // PHP then takes -1 as the position, so ftell() returns false
        return $this->fails('tell') ? -1 : $this->position;
    }

    public function stream_seek(int $offset, int $whence = SEEK_SET) : bool
    {
        if ($this->fails('seek')) {
            return false;
        }

        $this->position = match ($whence) {
            SEEK_CUR => $this->position + $offset,
            SEEK_END => strlen(self::$content) + $offset,
            default => $offset,
        };

        return true;
    }

    public function stream_eof() : bool
    {
        // a failed read ends the stream, as a broken one does
        return in_array('read', self::$failOps, true)
            || $this->position >= strlen(self::$content);
    }

    /** @return array<mixed>|false */
    public function stream_stat() : false|array
    {
        $this->fails('stat');
        return false;
    }

    public function stream_close() : void
    {
    }

    private function fails(string $op) : bool
    {
        if (in_array($op, self::$throwOps, true)) {
            throw new \RuntimeException("{$op} threw");
        }

        if (! in_array($op, self::$failOps, true)) {
            return false;
        }

        trigger_error("{$op} failed", E_USER_WARNING);
        return true;
    }
}
