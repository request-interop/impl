<?php
declare(strict_types=1);

namespace RequestInterop\Impl;

/**
 * Seeks only within what has been read, as php://input does for a PUT.
 */
class FakePartialStream
{
    public static string $content = 'hello world';

    public static function reset() : void
    {
        self::$content = 'hello world';
    }

    /** @var resource|null */
    public $context;

    private int $position = 0;

    private int $loaded = 0;

    /** @param ?string $openedPath */
    public function stream_open(
        string $path,
        string $mode,
        int $options,
        ?string &$openedPath,
    ) : bool
    {
        return true;
    }

    public function stream_read(int $count) : string
    {
        $chunk = substr(self::$content, $this->position, $count);
        $this->position += strlen($chunk);
        $this->loaded = max($this->loaded, $this->position);
        return $chunk;
    }

    public function stream_tell() : int
    {
        return $this->position;
    }

    public function stream_seek(int $offset, int $whence = SEEK_SET) : bool
    {
        $size = strlen(self::$content);

        if ($whence === SEEK_END && $this->loaded < $size) {
            return false;
        }

        $target = match ($whence) {
            SEEK_END => $size + $offset,
            SEEK_CUR => $this->position + $offset,
            default => $offset,
        };

        if ($target < 0 || $target > $this->loaded) {
            return false;
        }

        $this->position = $target;
        return true;
    }

    public function stream_eof() : bool
    {
        return $this->position >= strlen(self::$content);
    }

    /** @return array<string, int> */
    public function stream_stat() : array
    {
        return ['size' => strlen(self::$content)];
    }
}
