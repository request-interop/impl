<?php
declare(strict_types=1);

namespace RequestInterop\Impl;

use PHPUnit\Framework\Attributes\DataProvider;

class RequestBodyStreamTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @return array<array{int}>
     */
    public static function provideNegativeLength() : array
    {
        return [[-1], [-2]];
    }

    /**
     * @return array<array{string}>
     */
    public static function provideCloneReadFailure() : array
    {
        return [['read'], ['seek']];
    }

    /**
     * @return array<array{string}>
     */
    public static function provideCloneThrow() : array
    {
        return [['open'], ['write']];
    }

    protected function setUp() : void
    {
        if (! in_array('fake', stream_get_wrappers())) {
            stream_wrapper_register('fake', FakeStream::class);
        }

        FakeStream::reset();

        if (! in_array('partial', stream_get_wrappers())) {
            stream_wrapper_register('partial', FakePartialStream::class);
        }

        FakePartialStream::reset();
    }

    /**
     * Calls $call under an error handler that throws, as many frameworks
     * install.
     *
     * @template T
     * @param callable() : T $call
     * @return T
     */
    protected function withThrowingErrors(callable $call) : mixed
    {
        set_error_handler(
            function (int $errno, string $errstr) : never {
                throw new \ErrorException($errstr, 0, $errno);
            },
        );

        try {
            return $call();
        } finally {
            restore_error_handler();
        }
    }

    /**
     * Calls a function with the php:// wrapper unregistered, throwing any
     * warning or notice.
     *
     * @template T
     * @param callable() : T $call
     * @return T
     */
    protected function withoutPhpWrapper(callable $call) : mixed
    {
        stream_wrapper_unregister('php');

        try {
            return $this->withThrowingErrors($call);
        } finally {
            stream_wrapper_restore('php');
        }
    }

    /**
     * Calls a function with FakeStream in place of the php:// wrapper, as a
     * test setup may register, throwing any warning or notice.
     *
     * @template T
     * @param callable() : T $call
     * @return T
     */
    protected function withFakePhpWrapper(callable $call) : mixed
    {
        stream_wrapper_unregister('php');
        stream_wrapper_register('php', FakeStream::class);

        try {
            return $this->withThrowingErrors($call);
        } finally {
            stream_wrapper_restore('php');
        }
    }

    protected function newFakeStream(string $content) : FakeRequestBodyStream
    {
        FakeStream::$content = $content;
        $stream = new FakeRequestBodyStream('');
        $resource = fopen('fake://test', 'r+');
        assert(is_resource($resource));
        $stream->setResource($resource);
        return $stream;
    }

    protected function tearDown() : void
    {
        if (in_array('fake', stream_get_wrappers())) {
            stream_wrapper_unregister('fake');
        }

        if (in_array('partial', stream_get_wrappers())) {
            stream_wrapper_unregister('partial');
        }
    }

    public function test__toString() : void
    {
        $content = (string) file_get_contents(
            __DIR__ . DIRECTORY_SEPARATOR . 'raw-body.txt',
        );

        $requestBodyStream = new RequestBodyStream($content);
        $this->assertTrue($requestBodyStream->isOpen());
        $this->assertSame($content, (string) $requestBodyStream);
    }

    public function testSubString() : void
    {
        $content = (string) file_get_contents(
            __DIR__ . DIRECTORY_SEPARATOR . 'raw-body.txt',
        );

        $requestBodyStream = new RequestBodyStream($content);

        $expect = "ello";
        $actual = $requestBodyStream->subString(1, 4);
        $this->assertSame($expect, $actual);

        $expect = "orld";
        $actual = $requestBodyStream->subString(-6, 4);
        $this->assertSame($expect, $actual);
    }

    public function testNullContent() : void
    {
        $requestBodyStream = new RequestBodyStream();
        $this->assertTrue($requestBodyStream->isOpen());
        $this->assertSame('', (string) $requestBodyStream);
    }

    public function testSeekFailure() : void
    {
        $stream = new FakeRequestBodyStream('');
        $resource = fopen('fake://test', 'r+');
        assert(is_resource($resource));
        $stream->setResource($resource);
        FakeStream::failOn('seek');
        $this->expectException(RequestBodyStreamException::class);
        $this->expectExceptionMessage('Seek failed on request body');
        $stream->__toString();
    }

    public function testSeekFailureKeepsItsWarning() : void
    {
        $stream = $this->newFakeStream('hello');
        FakeStream::failOn('seek');

        try {
            $this->withThrowingErrors(fn () => (string) $stream);
            $this->fail('Expected a RequestBodyStreamException.');
        } catch (RequestBodyStreamException $e) {
            $this->assertSame(
                'Seek failed on request body; seek failed',
                $e->getMessage(),
            );
        }
    }

    public function testLoadFailureKeepsItsWarning() : void
    {
        $stream = $this->newFakeStream('hello');
        FakeStream::failOn('read');

        try {
            $this->withThrowingErrors(fn () => $stream->callLoad());
            $this->fail('Expected a RequestBodyStreamException.');
        } catch (RequestBodyStreamException $e) {
            $this->assertSame(
                'Read failed on request body; read failed',
                $e->getMessage(),
            );
        }
    }

    public function testReadFailureKeepsItsWarning() : void
    {
        $stream = $this->newFakeStream('hello');
        FakeStream::failOn('read');

        try {
            $this->withThrowingErrors(fn () => $stream->callRead(null));
            $this->fail('Expected a RequestBodyStreamException.');
        } catch (RequestBodyStreamException $e) {
            $this->assertSame(
                'Read failed on request body; read failed',
                $e->getMessage(),
            );
        }
    }

    public function testReadFailureGivesTheReadWarning() : void
    {
        $stream = $this->newFakeStream('hello');
        FakeStream::failOn('stat', 'read');

        try {
            $this->withThrowingErrors(fn () => $stream->callRead(null));
            $this->fail('Expected a RequestBodyStreamException.');
        } catch (RequestBodyStreamException $e) {
            $this->assertSame(
                'Read failed on request body; read failed',
                $e->getMessage(),
            );
        }
    }

    public function testReadDespiteStatWarning() : void
    {
        $stream = $this->newFakeStream('hello');
        FakeStream::failOn('stat');

        $actual = $this->withThrowingErrors(
            fn ()
                => [
                    (string) $stream,
                    $stream->subString(5),
                    $stream->subString(1, 2),
                ],
        );

        $this->assertSame(['hello', '', 'el'], $actual);
    }

    public function testFailedSubStringRestoresPointer() : void
    {
        $stream = new FakeRequestBodyStream('hello world');
        $stream->callSeek(3);

        try {
            $stream->subString(-100);
            $this->fail('Expected a RequestBodyStreamException.');
        } catch (RequestBodyStreamException $e) {
            $this->assertSame('Seek failed on request body.', $e->getMessage());
        }

        $this->assertSame(3, $stream->callTell());
        $this->assertSame('hello world', (string) $stream);
    }

    public function testSubStringReadsBodyBeforeFirstSeek() : void
    {
        $stream = new FakeRequestBodyStream('');
        $resource = fopen('partial://test', 'r+');
        assert(is_resource($resource));
        $stream->setResource($resource);

        $this->assertSame('world', $stream->subString(-5));
        $this->assertSame('hello world', (string) $stream);
        $this->assertSame('ello', $stream->subString(1, 4));
        $this->assertSame(0, $stream->callTell());
    }

    public function testClonedStreamDestroyedLeavesOriginalOpen() : void
    {
        $stream = new RequestBodyStream('hello world');
        $clone = clone $stream;
        unset($clone);

        $this->assertTrue($stream->isOpen());
        $this->assertSame('hello world', (string) $stream);
    }

    public function testOriginalStreamDestroyedLeavesCloneOpen() : void
    {
        $stream = new FakeRequestBodyStream('hello world');
        $stream->callSeek(6);
        $clone = clone $stream;
        unset($stream);

        $this->assertTrue($clone->isOpen());
        $this->assertSame(6, $clone->callTell());
        $this->assertSame('hello world', (string) $clone);
    }

    public function testClonedInputStreamReopensInput() : void
    {
        $stream = new RequestBodyStream();
        $clone = clone $stream;
        unset($stream);

        $this->assertTrue($clone->isOpen());
        $this->assertSame('php://input', $clone->metadata['uri'] ?? null);
    }

    public function testDestruct() : void
    {
        $stream = new RequestBodyStream('hello world');
        $stream->__destruct();
        $this->assertTrue($stream->isClosed());
    }

    #[DataProvider('provideNegativeLength')]
    public function testSubStringNegativeLength(int $length) : void
    {
        $stream = new RequestBodyStream('hello world');
        $this->expectException(RequestBodyStreamException::class);

        $this->expectExceptionMessage(
            "Call to subString() failed; length must be null or 0 or more, got {$length}.",
        );

        $stream->subString(0, $length);
    }

    public function testClosedResource() : void
    {
        $stream = new FakeRequestBodyStream('hello world');
        $resource = fopen('php://memory', 'w+b');
        assert(is_resource($resource));
        fclose($resource);
        $stream->setResource($resource);

        $this->assertTrue($stream->isClosed());

        try {
            (string) $stream;
            $this->fail('Expected a RequestBodyStreamException.');
        } catch (RequestBodyStreamException $e) {
            $this->assertSame(
                'Tell failed on request body; the resource is not open',
                $e->getMessage(),
            );
        }
    }

    public function testSeekAndReadOnClosedResource() : void
    {
        $stream = new FakeRequestBodyStream('hello world');
        $resource = fopen('php://memory', 'w+b');
        assert(is_resource($resource));
        fclose($resource);
        $stream->setResource($resource);

        try {
            $stream->callSeek(0);
            $this->fail('Expected a RequestBodyStreamException.');
        } catch (RequestBodyStreamException $e) {
            $this->assertStringStartsWith('Seek failed', $e->getMessage());
        }

        try {
            $stream->callRead(null);
            $this->fail('Expected a RequestBodyStreamException.');
        } catch (RequestBodyStreamException $e) {
            $this->assertStringStartsWith('Read failed', $e->getMessage());
        }
    }

    public function testStreamThatCannotOpenIsNotOpen() : void
    {
        $streams = $this->withoutPhpWrapper(
            fn () => [new RequestBodyStream(), new RequestBodyStream('body')],
        );

        foreach ($streams as $stream) {
            $this->assertFalse($stream->isOpen());
            $this->assertFalse($stream->isClosed());
            $this->assertSame([], $stream->metadata);

            try {
                (string) $stream;
                $this->fail('Expected a RequestBodyStreamException.');
            } catch (RequestBodyStreamException $e) {
                $this->assertSame(
                    'Tell failed on request body; the resource is not open',
                    $e->getMessage(),
                );
            }
        }

        // __destruct() runs here, and must not fail
        unset($streams, $stream);
    }

    public function testStreamThatCannotWriteIsNotOpen() : void
    {
        FakeStream::failOn('write');

        $stream = $this->withFakePhpWrapper(
            fn () => new RequestBodyStream('body'),
        );

        $this->assertFalse($stream->isOpen());
        $this->assertFalse($stream->isClosed());
    }

    public function testStreamThatCannotRewindIsNotOpen() : void
    {
        FakeStream::failOn('seek');

        $stream = $this->withFakePhpWrapper(
            fn () => new RequestBodyStream('body'),
        );

        $this->assertFalse($stream->isOpen());
        $this->assertFalse($stream->isClosed());
    }

    public function testCloneThatCannotWriteLeavesOriginalOpen() : void
    {
        $stream = new RequestBodyStream('body');
        FakeStream::failOn('write');
        $clone = $this->withFakePhpWrapper(fn () => clone $stream);
        $this->assertFalse($clone->isOpen());
        unset($clone);
        $this->assertTrue($stream->isOpen());
        $this->assertSame('body', (string) $stream);
    }

    public function testCloneThatCannotOpenLeavesOriginalOpen() : void
    {
        $stream = new RequestBodyStream('body');
        $clone = $this->withoutPhpWrapper(fn () => clone $stream);
        $this->assertFalse($clone->isOpen());
        unset($clone);
        $this->assertTrue($stream->isOpen());
        $this->assertSame('body', (string) $stream);
    }

    #[DataProvider('provideCloneReadFailure')]
    public function testCloneThatCannotReadLeavesOriginalOpen(string $op) : void
    {
        FakeStream::$content = 'body';

        $stream = $this->withFakePhpWrapper(
            fn () => new RequestBodyStream('body'),
        );

        FakeStream::failOn($op);

        try {
            $this->withThrowingErrors(fn () => clone $stream);
            $this->fail('Expected a RequestBodyStreamException.');
        } catch (RequestBodyStreamException $e) {
            $this->assertStringStartsWith(
                ucfirst($op) . ' failed',
                $e->getMessage(),
            );
        }

        FakeStream::failOn();
        $this->assertTrue($stream->isOpen());
        $this->assertSame('body', (string) $stream);
    }

    #[DataProvider('provideCloneThrow')]
    public function testCloneThatThrowsLeavesOriginalOpen(string $op) : void
    {
        $stream = new RequestBodyStream('body');
        FakeStream::throwOn($op);

        try {
            $this->withFakePhpWrapper(fn () => clone $stream);
            $this->fail('Expected a RuntimeException.');
        } catch (\RuntimeException $e) {
            $this->assertSame("{$op} threw", $e->getMessage());
        }

        // the exception's trace keeps the half-built clone alive
        unset($e);
        FakeStream::reset();
        $this->assertTrue($stream->isOpen());
        $this->assertSame('body', (string) $stream);
    }

    public function testCloneThatCannotTellLeavesOriginalOpen() : void
    {
        $stream = $this->newFakeStream('body');
        FakeStream::failOn('tell');
        $stream->callSeek(1);

        try {
            $this->withThrowingErrors(fn () => clone $stream);
            $this->fail('Expected a RequestBodyStreamException.');
        } catch (RequestBodyStreamException $e) {
            $this->assertSame('Tell failed on request body', $e->getMessage());
        }

        unset($e);
        FakeStream::failOn();
        $this->assertTrue($stream->isOpen());
        $stream->callSeek(0);
        $this->assertSame('body', (string) $stream);
    }

    public function testCannotCallCloneDirectly() : void
    {
        $stream = new RequestBodyStream('body');

        try {
            $this->withoutPhpWrapper(fn () => $stream->__clone());
            $this->fail('Expected a RequestBodyStreamException.');
        } catch (RequestBodyStreamException $e) {
            $this->assertSame(
                'Cannot call __clone() directly on a request body stream.',
                $e->getMessage(),
            );
        }

        $this->assertSame('body', (string) $stream);
        $clone = clone $stream;
        $this->expectException(RequestBodyStreamException::class);
        $clone->__clone();
    }

    public function testCannotReinitializeStreamThatCannotOpen() : void
    {
        $stream = $this->withoutPhpWrapper(fn () => new RequestBodyStream());

        try {
            $stream->__construct('CHANGED');
            $this->fail('Expected a RequestBodyStreamException.');
        } catch (RequestBodyStreamException $e) {
            $this->assertSame(
                'Cannot re-initialize a request body stream.',
                $e->getMessage(),
            );
        }

        $this->assertFalse($stream->isOpen());
    }

    public function testCannotReinitializeCloneThatCannotOpen() : void
    {
        $stream = new RequestBodyStream('body');
        $clone = $this->withoutPhpWrapper(fn () => clone $stream);

        try {
            $clone->__construct('CHANGED');
            $this->fail('Expected a RequestBodyStreamException.');
        } catch (RequestBodyStreamException $e) {
            $this->assertSame(
                'Cannot re-initialize a request body stream.',
                $e->getMessage(),
            );
        }

        $this->assertFalse($clone->isOpen());
        $this->assertSame('body', (string) $stream);
    }

    public function testSerialize() : void
    {
        $this->expectException(RequestBodyStreamException::class);
        $this->expectExceptionMessage('Cannot serialize');
        serialize(new RequestBodyStream('hello'));
    }

    public function testUnserialize() : void
    {
        $this->expectException(RequestBodyStreamException::class);
        $this->expectExceptionMessage('Cannot unserialize');

        unserialize(
            'O:'
                . strlen(RequestBodyStream::class)
                . ':"'
                . RequestBodyStream::class
                . '":0:{}',
        );
    }

    public function testDestructAfterUnserializeWithoutUnserializer() : void
    {
        $payload = 'C:'
            . strlen(RequestBodyStream::class)
            . ':"'
            . RequestBodyStream::class
            . '":0:{}';

        // warns that the class has no unserializer
        $stream = @unserialize($payload);
        $this->assertInstanceOf(RequestBodyStream::class, $stream);
        $stream->__destruct();
    }

    public function testCannotReinitializeMemoryStream() : void
    {
        $stream = new RequestBodyStream('before');

        try {
            $stream->__construct('CHANGED');
            $this->fail('Expected a RequestBodyStreamException.');
        } catch (RequestBodyStreamException $e) {
            $this->assertSame(
                'Cannot re-initialize a request body stream.',
                $e->getMessage(),
            );
        }

        $this->assertSame('before', (string) $stream);
    }

    public function testCannotReinitializeInputStream() : void
    {
        $stream = new RequestBodyStream();

        try {
            $stream->__construct('CHANGED');
            $this->fail('Expected a RequestBodyStreamException.');
        } catch (RequestBodyStreamException $e) {
            $this->assertSame(
                'Cannot re-initialize a request body stream.',
                $e->getMessage(),
            );
        }

        $this->assertSame('php://input', $stream->metadata['uri'] ?? null);
        $this->assertSame('', (string) $stream);
    }

    public function testCannotReinitializeMemoryStreamWithInput() : void
    {
        $stream = new RequestBodyStream('before');

        $this->expectException(RequestBodyStreamException::class);
        $stream->__construct();
    }

    public function testCannotCreateDynamicProperty() : void
    {
        $stream = new RequestBodyStream('before');

        try {
            /** @phpstan-ignore property.notFound (intentionally undeclared) */
            $stream->extra = 1;
            $this->fail('Expected a RequestBodyStreamException.');
        } catch (RequestBodyStreamException $e) {
            $this->assertSame(
                'Cannot create dynamic property '
                    . RequestBodyStream::class
                    . '::$extra.',
                $e->getMessage(),
            );
        }

        $this->assertSame('before', (string) $stream);
    }

    public function testCannotAppendToDynamicProperty() : void
    {
        $stream = new RequestBodyStream('before');

        $this->expectException(RequestBodyStreamException::class);

        /** @phpstan-ignore property.notFound, offsetAccess.nonOffsetAccessible (intentionally undeclared) */
        $stream->extra[] = 1;
    }

    public function testCannotReadDynamicProperty() : void
    {
        $stream = new RequestBodyStream('before');

        try {
            /** @phpstan-ignore property.notFound, expr.resultUnused (intentionally undeclared) */
            $stream->extra;
            $this->fail('Expected a RequestBodyStreamException.');

            /** @phpstan-ignore catch.neverThrown (the throw is in __get()) */
        } catch (RequestBodyStreamException $e) {
            $this->assertSame(
                'Cannot read undefined property '
                    . RequestBodyStream::class
                    . '::$extra.',
                $e->getMessage(),
            );
        }
    }

    public function testUndefinedPropertyIsNotSet() : void
    {
        $stream = new RequestBodyStream('before');

        $this->assertFalse(isset($stream->extra));
    }

    public function testUndefinedPropertyIsEmpty() : void
    {
        $stream = new RequestBodyStream('before');

        $this->assertTrue(empty($stream->extra));
    }

    public function testUndefinedPropertyFallsBack() : void
    {
        $stream = new RequestBodyStream('before');

        $this->assertSame('fallback', $stream->extra ?? 'fallback');
    }

    public function testUndefinedPropertyElementIsNotSet() : void
    {
        $stream = new RequestBodyStream('before');

        /** @phpstan-ignore offsetAccess.nonOffsetAccessible (intentionally undeclared) */
        $this->assertFalse(isset($stream->extra['x']));

        /** @phpstan-ignore offsetAccess.nonOffsetAccessible (intentionally undeclared) */
        $this->assertSame('fallback', $stream->extra['x'] ?? 'fallback');
    }

    public function testUndefinedPropertyCanBeUnset() : void
    {
        $stream = new RequestBodyStream('before');

        unset($stream->extra);
        $this->assertSame('before', (string) $stream);
    }

    public function testProtectedPropertyIsNotSetFromOutside() : void
    {
        $stream = new RequestBodyStream('before');

        /** @phpstan-ignore property.protected (intentionally inaccessible) */
        $this->assertFalse(isset($stream->resource));
        $this->assertSame('before', (string) $stream);
    }
}
