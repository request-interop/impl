<?php
declare(strict_types=1);

namespace RequestInterop\Impl;

use PHPUnit\Framework\Attributes\DataProvider;
use RequestInterop\Interface\RequestStruct;
use RequestInterop\Interface\RequestTypeAliases;
use UploadInterop\Impl\Upload;
use UploadInterop\Interface\UploadTypeAliases;
use UriInterop\Interface\UriTypeAliases;

/**
 * @phpstan-import-type request_cookies_array from RequestTypeAliases
 * @phpstan-import-type upload_files_array from UploadTypeAliases
 * @phpstan-import-type request_body_array from RequestTypeAliases
 * @phpstan-import-type request_query_array from RequestTypeAliases
 * @phpstan-import-type request_server_array from RequestTypeAliases
 * @phpstan-import-type upload_structs_array from UploadTypeAliases
 * @phpstan-import-type request_headers_array from RequestTypeAliases
 * @phpstan-import-type request_method_string from RequestTypeAliases
 * @phpstan-import-type query_params_array from UriTypeAliases
 */
#[\PHPUnit\Framework\Attributes\BackupGlobals(true)]
abstract class RequestFactoryTestCase extends \PHPUnit\Framework\TestCase
{
    /**
     * @return mixed[]
     */
    public static function provideUriHostAndPort() : array
    {
        return [
            [
                'HTTP_HOST' => 'example.com',
                'host' => 'example.com',
                'port' => null,
            ],
            [
                'HTTP_HOST' => 'example.com:8080',
                'host' => 'example.com',
                'port' => 8080,
            ],
            [
                'HTTP_HOST' => 'example.com',
                'SERVER_PORT' => '8080',
                'host' => 'example.com',
                'port' => null,
            ],
            [
                'HTTP_HOST' => 'example.com:',
                'SERVER_PORT' => '8080',
                'host' => 'example.com',
                'port' => null,
            ],
            ['HTTP_HOST' => '[::1]:8080', 'host' => '[::1]', 'port' => 8080],
            [
                'HTTP_HOST' => 'user@evil.example',
                'SERVER_PORT' => '8080',
                'host' => '127.0.0.1',
                'port' => 8080,
            ],
            [
                'HTTP_HOST' => 'evil.example/path',
                'host' => '127.0.0.1',
                'port' => null,
            ],
            [
                'HTTP_HOST' => 'evil.example?x',
                'host' => '127.0.0.1',
                'port' => null,
            ],
            [
                'HTTP_HOST' => 'evil.example#x',
                'host' => '127.0.0.1',
                'port' => null,
            ],
            [
                'HTTP_HOST' => 'one.example,two.example',
                'host' => '127.0.0.1',
                'port' => null,
            ],
            ['HTTP_HOST' => 'one example', 'host' => '127.0.0.1', 'port' => null],
            [
                'HTTP_HOST' => 'example.com:99999',
                'SERVER_PORT' => '8080',
                'host' => '127.0.0.1',
                'port' => 8080,
            ],
            [
                'HTTP_HOST' => 'example.com:http',
                'host' => '127.0.0.1',
                'port' => null,
            ],
            ['HTTP_HOST' => '', 'host' => '127.0.0.1', 'port' => null],
            [
                'SERVER_ADDR' => '',
                'SERVER_NAME' => 'example.org',
                'SERVER_PORT' => '8080',
                'host' => 'example.org',
                'port' => 8080,
            ],
            [
                'SERVER_ADDR' => '',
                'SERVER_NAME' => '2001:4860:4860::8888',
                'host' => '[2001:4860:4860::8888]',
                'port' => null,
            ],
            ['SERVER_NAME' => 'example.org', 'host' => '127.0.0.1', 'port' => null],
            ['SERVER_NAME' => '', 'host' => '127.0.0.1', 'port' => null],
            ['SERVER_PORT' => 'http', 'host' => '127.0.0.1', 'port' => null],
            ['SERVER_PORT' => '99999', 'host' => '127.0.0.1', 'port' => null],
            ['SERVER_ADDR' => '8.8.8.8', 'host' => '8.8.8.8', 'port' => null],
            [
                'SERVER_ADDR' => '8.8.8.8',
                'SERVER_PORT' => '8080',
                'host' => '8.8.8.8',
                'port' => 8080,
            ],
            [
                'SERVER_ADDR' => '2001:4860:4860::8888',
                'host' => '[2001:4860:4860::8888]',
                'port' => null,
            ],
            [
                'SERVER_ADDR' => '2001:4860:4860::8888',
                'SERVER_PORT' => '8080',
                'host' => '[2001:4860:4860::8888]',
                'port' => 8080,
            ],
        ];
    }

    /**
     * @return mixed[]
     */
    public static function provideUriPathAndQuery() : array
    {
        return [
            ['path' => '', 'query' => null, 'queryParams' => null],
            [
                'REQUEST_URI' => '/foo/bar?baz=dib',
                'path' => '/foo/bar',
                'query' => 'baz=dib',
                'queryParams' => ['baz' => 'dib'],
            ],
            [
                'REQUEST_URI' => '/foo/bar',
                'QUERY_STRING' => 'baz=dib',
                'path' => '/foo/bar',
                'query' => 'baz=dib',
                'queryParams' => ['baz' => 'dib'],
            ],
            [
                'REQUEST_URI' => '/foo/bar?baz=dib',
                'QUERY_STRING' => 'zim=gir',
                'path' => '/foo/bar',
                'query' => 'zim=gir',
                'queryParams' => ['zim' => 'gir'],
            ],
            [
                'REQUEST_URI' => '/foo/bar',
                'QUERY_STRING' => '',
                'path' => '/foo/bar',
                'query' => null,
                'queryParams' => null,
            ],
            [
                'REQUEST_URI' => '/foo/bar?',
                'QUERY_STRING' => '',
                'path' => '/foo/bar',
                'query' => '',
                'queryParams' => [],
            ],
            [
                'PHP_SELF' => '/index.php',
                'QUERY_STRING' => '',
                'path' => '/index.php',
                'query' => null,
                'queryParams' => null,
            ],
            [
                'PHP_SELF' => '/index.php',
                'QUERY_STRING' => 'baz=dib',
                'path' => '/index.php',
                'query' => 'baz=dib',
                'queryParams' => ['baz' => 'dib'],
            ],
            [
                'REQUEST_URI' => 'http://example.com/foo/bar?baz=dib',
                'path' => '/foo/bar',
                'query' => 'baz=dib',
                'queryParams' => ['baz' => 'dib'],
            ],
            [
                'REQUEST_URI' => 'https://example.com:8443/foo/bar',
                'path' => '/foo/bar',
                'query' => null,
                'queryParams' => null,
            ],
            [
                'REQUEST_URI' => 'http://example.com?baz=dib',
                'path' => '',
                'query' => 'baz=dib',
                'queryParams' => ['baz' => 'dib'],
            ],
            [
                'IIS_WasUrlRewritten' => '1',
                'UNENCODED_URL' => '/foo/bar?baz=dib',
                'path' => '/foo/bar',
                'query' => 'baz=dib',
                'queryParams' => ['baz' => 'dib'],
            ],
        ];
    }

    /**
     * @return mixed[]
     */
    public static function provideBodyTypeJsonWhitespace() : array
    {
        return [
            'before semicolon' => ['application/json ; charset=utf-8'],
            'leading' => [' application/json'],
            'trailing' => ["application/json\t"],
        ];
    }

    /**
     * @return mixed[]
     */
    public static function provideMethodOverride() : array
    {
        return [
            'surrounding whitespace' => [' patch ', 'PATCH'],
            'empty' => ['', 'POST'],
            'blank' => [' ', 'POST'],
            'list' => ['PUT, DELETE', 'POST'],
            'inner space' => ['PA TCH', 'POST'],
            'slash' => ['PUT/1', 'POST'],
        ];
    }

    protected function setUp() : void
    {
        $_COOKIE = [];
        $_FILES = [];
        $_GET = [];
        $_POST = [];
        $_SERVER = ['REQUEST_METHOD' => 'GET', 'SERVER_ADDR' => '127.0.0.1'];
    }

    abstract protected function newFactory(
        ?RequestBodyStream $bodyStream = null,
    ) : RequestFactory;

    protected function newRequest(
        ?RequestBodyStream $bodyStream = null,
    ) : RequestStruct
    {
        return $this->newFactory($bodyStream)->newRequest();
    }

    public function testHeaders() : void
    {
        $_SERVER += [
            'HTTP_HOST' => 'example.com',
            'HTTP_FOO_BAR_BAZ' => 'dib,zim,gir',
            'NON_HTTP_HEADER' => 'should not show',
            'CONTENT_LENGTH' => '123',
            'CONTENT_TYPE' => 'text/plain',
        ];

        $expect = [
            'host' => 'example.com',
            'foo-bar-baz' => 'dib,zim,gir',
            'content-length' => '123',
            'content-type' => 'text/plain',
        ];

        $actual = $this->newRequest();
        $this->assertSame($expect, $actual->headers);
    }

    public function testHeadersSkipEmptyContentFields() : void
    {
        $_SERVER['CONTENT_LENGTH'] = '';
        $this->assertArrayNotHasKey('content-length', $this->newRequest()->headers);

        unset($_SERVER['CONTENT_LENGTH']);
        $_SERVER['CONTENT_TYPE'] = '';
        $this->assertArrayNotHasKey('content-type', $this->newRequest()->headers);
    }

    public function testIntServerKey() : void
    {
        $_SERVER[123] = 'foo';
        $_SERVER['HTTP_HOST'] = 'example.com';
        $actual = $this->newRequest();
        $this->assertSame(['host' => 'example.com'], $actual->headers);
        $this->assertSame('foo', $actual->server[123]);
    }

    public function testServerValuesAreStrings() : void
    {
        $_SERVER['REQUEST_TIME'] = 1700000000;
        $_SERVER['REQUEST_TIME_FLOAT'] = 1700000000.5;
        $_SERVER['argv'] = ['script.php'];
        $_SERVER['argc'] = 1;
        $_SERVER['NOTHING'] = null;
        $actual = $this->newRequest();
        $this->assertSame('1700000000', $actual->server['REQUEST_TIME']);
        $this->assertSame('1700000000.5', $actual->server['REQUEST_TIME_FLOAT']);
        $this->assertSame('1', $actual->server['argc']);
        $this->assertArrayNotHasKey('argv', $actual->server);
        $this->assertArrayNotHasKey('NOTHING', $actual->server);
    }

    public function testBodyStream() : void
    {
        $actual = $this->newRequest();
        $this->assertSame('', (string) $actual->bodyStream);

        $this->assertSame(
            'php://input',
            $actual->bodyStream->metadata['uri'] ?? null,
        );
    }

    public function testBody() : void
    {
        $_POST = ['foo' => 'bar'];
        $actual = $this->newRequest();
        $this->assertSame($_POST, $actual->body);
    }

    public function testBodyTypeJson() : void
    {
        $_SERVER += ['CONTENT_TYPE' => 'application/json'];
        $expect = ['foo' => 'bar'];

        $actual = $this->newRequest(
            bodyStream: new RequestBodyStream(
                (string) file_get_contents(
                    __DIR__ . DIRECTORY_SEPARATOR . 'raw-body.json',
                ),
            ),
        );

        $this->assertSame($expect, $actual->body);
    }

    #[DataProvider('provideBodyTypeJsonWhitespace')]
    public function testBodyTypeJsonWhitespace(string $contentType) : void
    {
        $_SERVER['CONTENT_TYPE'] = $contentType;
        $actual = $this->newRequest(new RequestBodyStream('{"foo":"bar"}'));
        $this->assertSame(['foo' => 'bar'], $actual->body);
    }

    public function testBodyTypeXml_application() : void
    {
        $_SERVER += ['CONTENT_TYPE' => 'application/xml'];
        $expect = ['foo' => 'bar'];

        $actual = $this->newRequest(
            bodyStream: new RequestBodyStream(
                (string) file_get_contents(
                    __DIR__ . DIRECTORY_SEPARATOR . 'raw-body.xml',
                ),
            ),
        );

        $this->assertSame($expect, $actual->body);
    }

    public function testBodyTypeXml_text() : void
    {
        $_SERVER += ['CONTENT_TYPE' => 'text/xml'];
        $expect = ['foo' => 'bar'];

        $actual = $this->newRequest(
            bodyStream: new RequestBodyStream(
                (string) file_get_contents(
                    __DIR__ . DIRECTORY_SEPARATOR . 'raw-body.xml',
                ),
            ),
        );

        $this->assertSame($expect, $actual->body);
    }

    public function testMethod() : void
    {
        $actual = $this->newRequest();
        $this->assertSame('GET', $actual->method);

        $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] = 'patch';
        $actual = $this->newRequest();
        $this->assertSame('GET', $actual->method);

        $_SERVER['REQUEST_METHOD'] = 'POST';
        $actual = $this->newRequest();
        $this->assertSame('PATCH', $actual->method);
    }

    public function testMethodMissingOrEmpty() : void
    {
        unset($_SERVER['REQUEST_METHOD']);
        $actual = $this->newRequest();
        $this->assertSame('GET', $actual->method);

        $_SERVER['REQUEST_METHOD'] = '';
        $actual = $this->newRequest();
        $this->assertSame('GET', $actual->method);
    }

    #[DataProvider('provideMethodOverride')]
    public function testMethodOverride(string $override, string $expect) : void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] = $override;
        $this->assertSame($expect, $this->newRequest()->method);
    }

    public function testUploads() : void
    {
        $_FILES = [
            'foo1' => [
                'error' => 0,
                'name' => 'foo1',
                'full_path' => '',
                'size' => 0,
                'tmp_name' => '',
                'type' => '',
            ],
        ];

        $actual = $this->newRequest();
        $this->assertCount(1, $actual->uploads);
        $this->assertInstanceOf(Upload::class, $actual->uploads['foo1']);
        $this->assertSame('foo1', $actual->uploads['foo1']->name);
    }

    public function testCannotParseUploads() : void
    {
        // file fields named h[error] then h
        $_FILES = [
            'h' => [
                'error' => ['error' => 0],
                'name' => 'f.txt',
                'full_path' => 'f.txt',
                'size' => 1,
                'tmp_name' => '/tmp/x',
                'type' => 'text/plain',
            ],
        ];

        $this->expectException(RequestException::class);
        $this->expectExceptionMessage('Could not parse uploads:');
        $this->newRequest();
    }

    public function testUriScheme() : void
    {
        unset($_SERVER['HTTPS']);
        $expect = 'http';
        $actual = $this->newRequest()->uri;
        $this->assertSame($expect, $actual->scheme);

        $_SERVER['HTTPS'] = 'Off';
        $expect = 'http';
        $actual = $this->newRequest()->uri;
        $this->assertSame($expect, $actual->scheme);

        $_SERVER['HTTPS'] = '1';
        $expect = 'https';
        $actual = $this->newRequest()->uri;
        $this->assertSame($expect, $actual->scheme);

        $_SERVER['HTTPS'] = 'on';
        $expect = 'https';
        $actual = $this->newRequest()->uri;
        $this->assertSame($expect, $actual->scheme);
    }

    #[DataProvider('provideUriHostAndPort')]
    public function testUriHostAndPort(
        string $host,
        ?int $port,
        string ...$server,
    ) : void
    {
        foreach ($server as $key => $val) {
            $_SERVER[$key] = $val;
        }

        $actual = $this->newRequest()->uri;
        $this->assertSame($host, $actual->host);
        $this->assertSame($port, $actual->port);
    }

    public function testCannotDetermineUriHostAndPort() : void
    {
        unset($_SERVER['SERVER_ADDR']);
        $this->expectException(RequestException::class);
        $this->expectExceptionMessage('Could not determine host and port.');
        $this->newRequest();
    }

    public function testServerNameWithPathIsNotUsed() : void
    {
        unset($_SERVER['SERVER_ADDR']);
        $_SERVER['SERVER_NAME'] = 'evil/../x';
        $this->expectException(RequestException::class);
        $this->expectExceptionMessage('Could not determine host and port.');
        $this->newRequest();
    }

    public function testRequestsDoNotShareReferencesWithTheGlobals() : void
    {
        $_GET = ['b' => 'two', 'n' => ['c' => 'three']];
        $_POST = ['x' => 'one'];
        $_COOKIE = ['k' => 'v'];
        $_SERVER['HTTP_FOO'] = 'bar';

        $get = &$_GET['b'];
        $nested = &$_GET['n']['c'];
        $cookie = &$_COOKIE['k'];
        $server = &$_SERVER['HTTP_FOO'];

        // leaves the last element a reference
        foreach ($_POST as &$post) {
        }

        $actual = $this->newRequest();

        $get = 'CHANGED';
        $nested = 'CHANGED';
        $cookie = 'CHANGED';
        $server = 'CHANGED';
        $post = 'CHANGED';

        $this->assertSame(['b' => 'two', 'n' => ['c' => 'three']], $actual->query);
        $this->assertSame(['x' => 'one'], $actual->body);
        $this->assertSame(['k' => 'v'], $actual->cookies);
        $this->assertSame('bar', $actual->server['HTTP_FOO']);
        $this->assertSame('bar', $actual->headers['foo']);
    }

    /**
     * @param query_params_array $queryParams
     */
    #[DataProvider('provideUriPathAndQuery')]
    public function testUriPathAndQuery(
        string $path,
        ?string $query,
        ?array $queryParams,
        string ...$server,
    ) : void
    {
        foreach ($server as $key => $val) {
            $_SERVER[$key] = $val;
        }

        $actual = $this->newRequest()->uri;
        $this->assertSame($path, $actual->path);
        $this->assertSame($query, $actual->query);
        $this->assertSame($queryParams, $actual->queryParams);
    }
}
