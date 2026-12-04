<?php
declare(strict_types=1);

namespace RequestInterop\Impl\Readonly;

use ArrayObject;
use PHPUnit\Framework\Attributes\DataProvider;
use RequestInterop\Impl\RequestBodyStream;
use RequestInterop\Impl\RequestException;
use UploadInterop\Impl\Upload;
use UriInterop\Impl\ImmutableUri;

#[\PHPUnit\Framework\Attributes\BackupGlobals(true)]
class ReadonlyRequestTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function provideProperty() : array
    {
        return [
            'body' => ['body'],
            'cookies' => ['cookies'],
            'headers' => ['headers'],
            'query' => ['query'],
            'server' => ['server'],
        ];
    }

    /**
     * @param array<string, mixed> $args
     */
    protected function newRequest(array $args) : ReadonlyRequest
    {
        $args += [
            'body' => [],
            'cookies' => [],
            'headers' => [],
            'bodyStream' => new RequestBodyStream(''),
            'method' => 'GET',
            'query' => [],
            'server' => [],
            'uploads' => [],
            'uri' => new ImmutableUri(),
        ];

        /** @phpstan-ignore argument.type (the arguments are named defaults and overrides) */
        return new ReadonlyRequest(...$args);
    }

    #[DataProvider('provideProperty')]
    public function testReferenceElementIsNotShared(string $property) : void
    {
        $value = 'before';
        $request = $this->newRequest([$property => ['k' => &$value]]);
        $value = 'CHANGED';

        $this->assertSame(['k' => 'before'], $request->$property);
    }

    #[DataProvider('provideProperty')]
    public function testNestedReferenceElementIsNotShared(string $property) : void
    {
        $value = 'before';
        $request = $this->newRequest([$property => ['a' => ['k' => &$value]]]);
        $value = 'CHANGED';

        $this->assertSame(['a' => ['k' => 'before']], $request->$property);
    }

    public function testUploadsReferenceElementIsNotShared() : void
    {
        $before = new Upload('/tmp/a', 0, 'a', null, null, null);
        $upload = $before;
        $request = $this->newRequest(['uploads' => ['f' => [&$upload]]]);
        $upload = new Upload('/tmp/b', 0, 'b', null, null, null);

        $this->assertSame($before, current($request->uploads['f']));
    }

    public function testNullAndScalarValuesAreKept() : void
    {
        $body = ['a' => null, 'b' => 1, 'c' => 1.5, 'd' => 'e', 'f' => true];

        $this->assertSame($body, $this->newRequest(['body' => $body])->body);
    }

    #[DataProvider('provideProperty')]
    public function testObjectIsRefused(string $property) : void
    {
        $this->expectException(RequestException::class);
        $this->expectExceptionMessage('Immutable values');
        $this->newRequest([$property => ['o' => new ArrayObject()]]);
    }

    public function testNestedObjectIsRefused() : void
    {
        $this->expectException(RequestException::class);
        $this->expectExceptionMessage('Immutable values');
        $this->newRequest(['body' => ['a' => ['o' => new ArrayObject()]]]);
    }

    public function testUploadWithWritablePropertiesIsRefused() : void
    {
        $mutable = new MutableUpload('/tmp/a', 0, 'a', null, null, null);

        $this->expectException(RequestException::class);
        $this->newRequest(['uploads' => ['f' => ['g' => $mutable]]]);
    }

    public function testUploadOfAnotherReadonlyClassIsKept() : void
    {
        $upload = new class ('/tmp/a', 0, 'a', null, null, null) extends Upload {
            public function extra() : string
            {
                return 'kept';
            }
        };

        $request = $this->newRequest(['uploads' => ['f' => $upload]]);

        $this->assertSame($upload, $request->uploads['f']);
    }

    public function testUploadsObjectOtherThanUploadStructIsRefused() : void
    {
        $this->expectException(RequestException::class);
        $this->expectExceptionMessage('Immutable uploads');
        $this->newRequest(['uploads' => ['f' => new ArrayObject()]]);
    }

    public function testUploadsScalarIsRefused() : void
    {
        $this->expectException(RequestException::class);
        $this->expectExceptionMessage('Immutable uploads');
        $this->newRequest(['uploads' => ['f' => 'x']]);
    }

    public function testPropertiesKeepTheirOrder() : void
    {
        $expect = [
            'body',
            'cookies',
            'headers',
            'bodyStream',
            'method',
            'query',
            'server',
            'uploads',
            'uri',
        ];

        $this->assertSame(
            $expect,
            array_keys(get_object_vars($this->newRequest([]))),
        );
    }

    #[DataProvider('provideProperty')]
    public function testSelfReferenceIsNotShared(string $property) : void
    {
        $array = ['a' => 'before'];
        $array['self'] = &$array;

        $request = $this->newRequest([$property => $array]);
        $array['a'] = 'CHANGED';

        $node = $request->$property;
        $depth = 0;

        while (is_array($node)) {
            $this->assertSame('before', $node['a']);
            $node = $node['self'] ?? null;
            $depth ++;
        }

        $this->assertSame(17, $depth);
    }

    #[DataProvider('provideProperty')]
    public function testArraysAreKeptToTheAliasDepth(string $property) : void
    {
        // the array itself is the first level, and 17 levels are allowed
        $array = $this->nest(17, 'x');

        $this->assertSame(
            $array,
            $this->newRequest([$property => $array])->$property,
        );

        $array = ['n' => $array];
        $expect = $this->nest(17, null);

        $this->assertSame(
            $expect,
            $this->newRequest([$property => $array])->$property,
        );
    }

    public function testUploadsAreKeptToTheAliasDepth() : void
    {
        $upload = new Upload('/tmp/a', 0, 'a', null, null, null);

        $uploads = $this->nest(17, $upload);

        $this->assertSame(
            $uploads,
            $this->newRequest(['uploads' => $uploads])->uploads,
        );

        $uploads = ['n' => $uploads];
        $expect = $this->nest(17, null);

        $this->assertSame(
            $expect,
            $this->newRequest(['uploads' => $uploads])->uploads,
        );
    }

    /**
     * Returns $levels nested arrays, with $leaf at the bottom; a null $leaf
     * leaves the bottom array empty.
     *
     * @return array<array-key, mixed>
     */
    protected function nest(int $levels, mixed $leaf) : array
    {
        $array = $leaf === null ? [] : ['v' => $leaf];

        for ($i = 1; $i < $levels; $i ++) {
            $array = ['n' => $array];
        }

        return $array;
    }
}
