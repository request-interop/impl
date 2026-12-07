<?php
declare(strict_types=1);

namespace RequestInterop\Impl;

/**
 * Calls a function with PHP warnings and notices silenced.
 */
trait SilencedCall
{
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
     * Returns the end of an exception message: the silenced message, if
     * any, or a period.
     */
    protected function reason(?string $error) : string
    {
        return $error === null ? '.' : "; {$error}";
    }
}
