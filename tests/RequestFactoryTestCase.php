<?php
declare(strict_types=1);

namespace RequestInterop\Impl;

use ArrayObject;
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
            ['HTTP_HOST' => '<script>', 'host' => '127.0.0.1', 'port' => null],
            [
                'HTTP_HOST' => "exa\x01mple.com",
                'host' => '127.0.0.1',
                'port' => null,
            ],
            ['HTTP_HOST' => 'a%zz', 'host' => '127.0.0.1', 'port' => null],
            ['HTTP_HOST' => '[1.2.3.4]', 'host' => '127.0.0.1', 'port' => null],
            ['HTTP_HOST' => '[:]', 'host' => '127.0.0.1', 'port' => null],
            [
                'HTTP_HOST' => '[fe80::1%eth0]',
                'host' => '127.0.0.1',
                'port' => null,
            ],
            [
                'HTTP_HOST' => '[::ffff:01.2.3.4]',
                'host' => '127.0.0.1',
                'port' => null,
            ],
            [
                'HTTP_HOST' => '[::ffff:1.2.3.04]',
                'host' => '127.0.0.1',
                'port' => null,
            ],
            ['HTTP_HOST' => '[00000::1]', 'host' => '127.0.0.1', 'port' => null],
            [
                'HTTP_HOST' => '[::ffff:1.2.3.4]',
                'host' => '[::ffff:1.2.3.4]',
                'port' => null,
            ],
            [
                'HTTP_HOST' => '[::ffff:100.1.2.3]',
                'host' => '[::ffff:100.1.2.3]',
                'port' => null,
            ],
            [
                'HTTP_HOST' => '[1:2:3:4:5:6:7:8:9]',
                'host' => '127.0.0.1',
                'port' => null,
            ],
            ['HTTP_HOST' => "a\\b", 'host' => '127.0.0.1', 'port' => null],
            ['HTTP_HOST' => "a\"b", 'host' => '127.0.0.1', 'port' => null],
            [
                'HTTP_HOST' => 'ex%41mple.com:8080',
                'host' => '127.0.0.1',
                'port' => null,
            ],
            [
                'HTTP_HOST' => 'a~b!$&\'()*+;=.example',
                'host' => '127.0.0.1',
                'port' => null,
            ],
            [
                'HTTP_HOST' => "x'onfocus=alert(1)",
                'host' => '127.0.0.1',
                'port' => null,
            ],
            [
                'HTTP_HOST' => 'A_b-c.d.example.',
                'host' => 'A_b-c.d.example.',
                'port' => null,
            ],
            [
                'HTTP_HOST' => '[2001:db8::1]:8080',
                'host' => '[2001:db8::1]',
                'port' => 8080,
            ],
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

            // the query is kept as given, though PHP parses it otherwise
            [
                'REQUEST_URI' => '/p?a.b=1&flag&q=a+b&c[]=1',
                'QUERY_STRING' => 'a.b=1&flag&q=a+b&c[]=1',
                'path' => '/p',
                'query' => 'a.b=1&flag&q=a+b&c[]=1',
                'queryParams' => [
                    'a_b' => '1',
                    'flag' => '',
                    'q' => 'a b',
                    'c' => ['1'],
                ],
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
                'REQUEST_URI' => '*',
                'path' => '',
                'query' => null,
                'queryParams' => null,
            ],
            [
                'REQUEST_URI' => '*?baz=dib',
                'path' => '',
                'query' => 'baz=dib',
                'queryParams' => ['baz' => 'dib'],
            ],
            [
                'REQUEST_URI' => 'example.com:443',
                'path' => '',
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
                'REQUEST_URI' => '/a#frag?x=1',
                'path' => '/a',
                'query' => null,
                'queryParams' => null,
            ],
            [
                'REQUEST_URI' => '/a?x=1#frag',
                'path' => '/a',
                'query' => 'x=1',
                'queryParams' => ['x' => '1'],
            ],
            [
                'REQUEST_URI' => '/a#frag?x=1',
                'QUERY_STRING' => 'y=2',
                'path' => '/a',
                'query' => 'y=2',
                'queryParams' => ['y' => '2'],
            ],
            [
                'REQUEST_URI' => 'http://example.com/a#frag',
                'path' => '/a',
                'query' => null,
                'queryParams' => null,
            ],
            [
                'IIS_WasUrlRewritten' => '1',
                'UNENCODED_URL' => '/a#frag?x=1',
                'path' => '/a',
                'query' => null,
                'queryParams' => null,
            ],
            [
                'IIS_WasUrlRewritten' => '1',
                'UNENCODED_URL' => '/a?x=1#frag',
                'path' => '/a',
                'query' => 'x=1',
                'queryParams' => ['x' => '1'],
            ],
            [
                'PHP_SELF' => 'index.php',
                'path' => '',
                'query' => null,
                'queryParams' => null,
            ],
            [
                'PHP_SELF' => './index.php',
                'QUERY_STRING' => 'baz=dib',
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
            [
                'IIS_WasUrlRewritten' => '1',
                'UNENCODED_URL' => 'http://example.com/a?x=1',
                'path' => '/a',
                'query' => 'x=1',
                'queryParams' => ['x' => '1'],
            ],
            [
                'IIS_WasUrlRewritten' => '1',
                'UNENCODED_URL' => 'https://example.com:8443?x=1',
                'path' => '',
                'query' => 'x=1',
                'queryParams' => ['x' => '1'],
            ],
            [
                'IIS_WasUrlRewritten' => '1',
                'UNENCODED_URL' => '*',
                'path' => '',
                'query' => null,
                'queryParams' => null,
            ],
            [
                'IIS_WasUrlRewritten' => '1',
                'UNENCODED_URL' => 'example.com:443',
                'path' => '',
                'query' => null,
                'queryParams' => null,
            ],
            [
                'IIS_WasUrlRewritten' => '1',
                'UNENCODED_URL' => 'index.php?x=1',
                'path' => '',
                'query' => 'x=1',
                'queryParams' => ['x' => '1'],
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
            'tab before semicolon' => ["application/json\t; charset=utf-8"],
            'leading' => [' application/json'],
            'trailing' => ["application/json\t"],
        ];
    }

    /**
     * @return array<string, array{string, string, mixed[]}>
     */
    public static function provideJoinedContentType() : array
    {
        $form = 'application/x-www-form-urlencoded';
        $formBody = ['a' => '1', 'b' => '2'];

        return [
            'form, comma' => ["{$form}, text/plain", 'a=1&b=2', $formBody],
            'form, comma without space' => [
                "{$form},text/plain",
                'a=1&b=2',
                $formBody,
            ],
            'form, space' => ["{$form} text/plain", 'a=1&b=2', $formBody],
            'json, comma' => [
                'application/json, text/plain',
                '{"a":"1"}',
                ['a' => '1'],
            ],
            'json, space' => [
                'application/json text/plain',
                '{"a":"1"}',
                ['a' => '1'],
            ],
            'form after text' => ["text/plain, {$form}", 'a=1&b=2', []],
        ];
    }

    /**
     * @return mixed[]
     */
    public static function provideAuthorizationKey() : array
    {
        return [['Authorization'], ['authorization'], ['AUTHORIZATION']];
    }

    /**
     * @return mixed[]
     */
    public static function provideFormMethod() : array
    {
        return [['post'], ['PUT'], ['PATCH'], ['DELETE']];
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
            'get' => ['GET', 'POST'],
            'get in lower case' => [' get ', 'POST'],
            'head' => ['HEAD', 'POST'],
            'connect' => ['CONNECT', 'POST'],
            'trace' => ['TRACE', 'POST'],
            'delete' => ['DELETE', 'DELETE'],
            'options' => ['OPTIONS', 'OPTIONS'],
            'query' => ['QUERY', 'QUERY'],
            'patch in lower case' => ['patch', 'PATCH'],
        ];
    }

    /**
     * @return mixed[]
     */
    public static function provideInvalidServerName() : array
    {
        return [
            ['<script>'],
            ['a%zz'],
            ["a\x01b"],
            ['a\\b'],
            ['[::1'],
            ['a=b'],
            ['ex%41mple.com'],
        ];
    }

    /**
     * @return array<string, array{bool}>
     */
    public static function provideLibxmlInternalErrors() : array
    {
        return ['off' => [false], 'on' => [true]];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function provideMethodWhitespace() : array
    {
        return [
            'leading' => [' get', 'GET'],
            'trailing' => ["post\t", 'POST'],
            'only whitespace' => ['  ', 'GET'],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function provideUriSchemeByHttps() : array
    {
        return [
            'true' => ['true', 'https'],
            'TRUE' => ['TRUE', 'https'],
            'yes' => ['yes', 'https'],
            'ON' => ['ON', 'https'],
            'padded' => [" on\t", 'https'],
            'zero' => ['0', 'http'],
            'empty' => ['', 'http'],
            'off' => ['off', 'http'],
            'false' => ['false', 'http'],
            'no' => ['no', 'http'],
            'two' => ['2', 'http'],
            'other' => ['maybe', 'http'],
            'nul' => ["on\0", 'http'],
            'padded with vt, lf, and cr' => ["\von\n\r", 'https'],
            'padded with ff' => ["\fon", 'http'],
            'leading zero' => ['01', 'http'],
            'decimal' => ['1.0', 'http'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideBodyReadFailure() : array
    {
        return [
            'json' => ['application/json'],
            'xml' => ['application/xml'],
            'form' => ['application/x-www-form-urlencoded'],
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

    /**
     * @param array<array-key, mixed> $apacheRequestHeaders
     */
    abstract protected function newFactoryWithApacheRequestHeaders(
        array $apacheRequestHeaders,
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

    public function testHeadersTakeContentFieldsOverHttpPrefixedOnes() : void
    {
        // nginx 1.22 gives CONTENT_TYPE the first of two Content-Type headers
        $_SERVER += [
            'HTTP_CONTENT_TYPE' => 'text/html',
            'HTTP_CONTENT_LENGTH' => '9',
            'CONTENT_TYPE' => 'text/plain',
            'CONTENT_LENGTH' => '3',
        ];

        $headers = $this->newRequest()->headers;
        $this->assertSame('text/plain', $headers['content-type'] ?? null);
        $this->assertSame('3', $headers['content-length'] ?? null);
    }

    #[DataProvider('provideAuthorizationKey')]
    public function testAuthorizationFromApacheRequestHeaders(string $key) : void
    {
        $factory = $this->newFactoryWithApacheRequestHeaders([
            $key => 'Bearer abc.def',
            'Accept' => 'text/html',
        ]);

        $this->assertSame(
            ['authorization' => 'Bearer abc.def'],
            $factory->newRequest()->headers,
        );
    }

    public function testAuthorizationFromServerIsKept() : void
    {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Basic dTpw';

        $factory = $this->newFactoryWithApacheRequestHeaders([
            'Authorization' => 'Bearer abc.def',
        ]);

        $this->assertSame(
            ['authorization' => 'Basic dTpw'],
            $factory->newRequest()->headers,
        );
    }

    public function testAuthorizationFromRedirect() : void
    {
        $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] = 'Bearer abc.def';

        $factory = $this->newFactoryWithApacheRequestHeaders([
            'Authorization' => 'Basic dTpw',
        ]);

        $this->assertSame(
            ['authorization' => 'Bearer abc.def'],
            $factory->newRequest()->headers,
        );
    }

    public function testAuthorizationFromServerIsKeptOverRedirect() : void
    {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Basic dTpw';
        $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] = 'Bearer abc.def';

        $this->assertSame(
            ['authorization' => 'Basic dTpw'],
            $this->newRequest()->headers,
        );
    }

    public function testEmptyRedirectAuthorizationIsNotUsed() : void
    {
        $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] = '';

        $factory = $this->newFactoryWithApacheRequestHeaders([
            'Authorization' => 'Bearer abc.def',
        ]);

        $this->assertSame(
            ['authorization' => 'Bearer abc.def'],
            $factory->newRequest()->headers,
        );
    }

    public function testAuthorizationThatIsNotAStringIsNotUsed() : void
    {
        $factory = $this->newFactoryWithApacheRequestHeaders([
            'Authorization' => ['Bearer abc.def'],
            7 => 'Bearer abc.def',
        ]);

        $this->assertSame([], $factory->newRequest()->headers);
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

    #[DataProvider('provideFormMethod')]
    public function testBodyTypeForm(string $method) : void
    {
        $_SERVER['REQUEST_METHOD'] = $method;
        $_SERVER['CONTENT_TYPE'] = 'application/x-www-form-urlencoded';

        $actual = $this->newRequest(
            bodyStream: new RequestBodyStream('a=1&b[c]=2'),
        );

        $this->assertSame(['a' => '1', 'b' => ['c' => '2']], $actual->body);
    }

    public function testBodyTypeFormKeepsPost() : void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['CONTENT_TYPE'] = 'application/x-www-form-urlencoded';
        $_POST = ['x' => 'y'];

        $actual = $this->newRequest(bodyStream: new RequestBodyStream('a=1'));
        $this->assertSame(['x' => 'y'], $actual->body);
    }

    public function testBodyTypeFormKeepsPostForAnotherMethod() : void
    {
        $_SERVER['REQUEST_METHOD'] = 'PUT';
        $_SERVER['CONTENT_TYPE'] = 'application/x-www-form-urlencoded';
        $_POST = ['x' => 'y'];

        $actual = $this->newRequest(bodyStream: new RequestBodyStream('a=1'));
        $this->assertSame(['x' => 'y'], $actual->body);
    }

    public function testBodyTypeFormIsNotParsedForAPostPhpLeftOut() : void
    {
        // as when the body is over post_max_size, PHP leaves $_POST empty
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['CONTENT_TYPE'] = 'application/x-www-form-urlencoded';

        $actual = $this->newRequest(bodyStream: new RequestBodyStream('a=1'));
        $this->assertSame([], $actual->body);
    }

    public function testBodyTypeFormWithMoreFieldsThanMaxInputVars() : void
    {
        $max = (int) ini_get('max_input_vars');
        $fields = [];

        for ($i = 0; $i <= $max; $i ++) {
            $fields[] = "f{$i}=1";
        }

        $_SERVER['REQUEST_METHOD'] = 'PUT';
        $_SERVER['CONTENT_TYPE'] = 'application/x-www-form-urlencoded';

        error_clear_last();

        set_error_handler(
            function (int $errno, string $errstr) : never {
                throw new \ErrorException($errstr, 0, $errno);
            },
        );

        try {
            $actual = $this->newRequest(
                bodyStream: new RequestBodyStream(implode('&', $fields)),
            );
        } finally {
            restore_error_handler();
        }

        $this->assertNull(error_get_last());
        $this->assertCount($max, $actual->body);
        $this->assertSame('1', $actual->body['f0']);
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

    /**
     * @param mixed[] $expect
     */
    #[DataProvider('provideJoinedContentType')]
    public function testBodyTypeUsesFirstOfJoinedTypes(
        string $contentType,
        string $content,
        array $expect,
    ) : void
    {
        $_SERVER['REQUEST_METHOD'] = 'PUT';
        $_SERVER['CONTENT_TYPE'] = $contentType;
        $actual = $this->newRequest(new RequestBodyStream($content));
        $this->assertSame($expect, $actual->body);
    }

    public function testBodyTypeJsonKeepsABigIntAsAString() : void
    {
        $_SERVER['CONTENT_TYPE'] = 'application/json';

        $actual = $this->newRequest(
            bodyStream: new RequestBodyStream('{"n":12345678901234567890}'),
        );

        $this->assertSame(['n' => '12345678901234567890'], $actual->body);
    }

    public function testBodyTypeIsLowercased() : void
    {
        $_SERVER['CONTENT_TYPE'] = 'Application/JSON; charset=UTF-8';

        $actual = $this->newRequest(
            bodyStream: new RequestBodyStream('{"foo":"bar"}'),
        );

        $this->assertSame(['foo' => 'bar'], $actual->body);
    }

    #[DataProvider('provideLibxmlInternalErrors')]
    public function testBodyTypeXmlRestoresLibxmlErrorHandling(bool $before) : void
    {
        $_SERVER['CONTENT_TYPE'] = 'application/xml';
        $old = libxml_use_internal_errors($before);

        try {
            $this->newRequest(
                bodyStream: new RequestBodyStream('<a><b>1</b></a>'),
            );

            $after = libxml_use_internal_errors($old);
        } finally {
            libxml_use_internal_errors($old);
        }

        $this->assertSame($before, $after);
    }

    public function testBodyTypeXmlRestoresLibxmlModeWhenTheReadFails() : void
    {
        $_SERVER['CONTENT_TYPE'] = 'application/xml';
        $stream = new RequestBodyStream('<a/>');
        $stream->__destruct();
        $old = libxml_use_internal_errors(false);
        $thrown = null;

        try {
            $this->newRequest(bodyStream: $stream);
        } catch (RequestBodyStreamException $e) {
            $thrown = $e;
        } finally {
            $internal = libxml_use_internal_errors($old);
        }

        $this->assertInstanceOf(RequestBodyStreamException::class, $thrown);
        $this->assertFalse($internal);
    }

    public function testBodyTypeXmlKeepsLibxmlErrorsWhenTheReadFails() : void
    {
        $_SERVER['CONTENT_TYPE'] = 'application/xml';
        $stream = new RequestBodyStream('<a/>');
        $stream->__destruct();
        $old = libxml_use_internal_errors(true);
        libxml_clear_errors();
        simplexml_load_string('<bad');
        $thrown = null;

        try {
            $this->newRequest(bodyStream: $stream);
        } catch (RequestBodyStreamException $e) {
            $thrown = $e;
        } finally {
            $errors = libxml_get_errors();
            libxml_clear_errors();
            libxml_use_internal_errors($old);
        }

        $this->assertInstanceOf(RequestBodyStreamException::class, $thrown);
        $this->assertNotSame([], $errors);
    }

    #[DataProvider('provideBodyReadFailure')]
    public function testBodyReadFailureThrows(string $contentType) : void
    {
        $_SERVER['REQUEST_METHOD'] = 'PUT';
        $_SERVER['CONTENT_TYPE'] = $contentType;
        $stream = new RequestBodyStream('a=1');
        $stream->__destruct();
        $this->expectException(RequestBodyStreamException::class);
        $this->newRequest(bodyStream: $stream);
    }

    public function testBodyTypeXmlLeavesNoLibxmlErrorsWhenCallerHadThemOff() : void
    {
        $_SERVER['CONTENT_TYPE'] = 'application/xml';
        $old = libxml_use_internal_errors(false);

        try {
            $request = $this->newRequest(
                bodyStream: new RequestBodyStream('<bad'),
            );

            $last = libxml_get_last_error();
            libxml_use_internal_errors(true);
            $errors = libxml_get_errors();
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($old);
        }

        $this->assertSame([], $request->body);
        $this->assertFalse($last);
        $this->assertSame([], $errors);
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

    public function testBodyTypeXmlKeepsCdata() : void
    {
        $_SERVER['CONTENT_TYPE'] = 'application/xml';

        $actual = $this->newRequest(
            bodyStream: new RequestBodyStream(
                '<a><b><![CDATA[x & y]]></b><c>z</c></a>',
            ),
        );

        $this->assertSame(['b' => 'x & y', 'c' => 'z'], $actual->body);
    }

    public function testBodyTypeXmlChildWithTextLosesItsAttributes() : void
    {
        $_SERVER['CONTENT_TYPE'] = 'application/xml';

        $actual = $this->newRequest(
            bodyStream: new RequestBodyStream('<a><b x="1">t</b><c y="2"/></a>'),
        );

        $expect = ['b' => 't', 'c' => ['@attributes' => ['y' => '2']]];
        $this->assertSame($expect, $actual->body);
    }

    public function testBodyTypeXmlLeavesOutAPrefixedElement() : void
    {
        $_SERVER['CONTENT_TYPE'] = 'application/xml';

        $actual = $this->newRequest(
            bodyStream: new RequestBodyStream(
                '<a xmlns:p="urn:p"><b>1</b><p:c>2</p:c></a>',
            ),
        );

        $this->assertSame(['b' => '1'], $actual->body);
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

    #[DataProvider('provideMethodWhitespace')]
    public function testMethodIsTrimmed(string $method, string $expect) : void
    {
        $_SERVER['REQUEST_METHOD'] = $method;
        $this->assertSame($expect, $this->newRequest()->method);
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

    #[DataProvider('provideUriSchemeByHttps')]
    public function testUriSchemeByHttps(string $https, string $scheme) : void
    {
        $_SERVER['HTTPS'] = $https;
        $this->assertSame($scheme, $this->newRequest()->uri->scheme);
    }

    public function testBodyStreamTakesNoDynamicProperty() : void
    {
        $factory = $this->newFactory();
        $first = $factory->newRequest();
        $second = $factory->newRequest();

        try {
            /** @phpstan-ignore property.notFound (intentionally undeclared) */
            $first->bodyStream->extra = new ArrayObject();
            $this->fail('Expected a RequestBodyStreamException.');
        } catch (RequestBodyStreamException $e) {
            $this->assertSame(
                'Cannot create dynamic property '
                    . RequestBodyStream::class
                    . '::$extra.',
                $e->getMessage(),
            );
        }

        $this->assertSame(
            ['metadata'],
            array_keys(get_object_vars($second->bodyStream)),
        );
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

    #[DataProvider('provideInvalidServerName')]
    public function testServerNameWithInvalidCharacterIsNotUsed(
        string $name,
    ) : void
    {
        unset($_SERVER['SERVER_ADDR']);
        $_SERVER['SERVER_NAME'] = $name;
        $this->expectException(RequestException::class);
        $this->expectExceptionMessage('Could not determine host and port.');
        $this->newRequest();
    }

    public function testServerAddrWithUnclosedBracketIsNotUsed() : void
    {
        $_SERVER['SERVER_ADDR'] = '[::1x';
        $_SERVER['SERVER_NAME'] = 'example.com';
        $this->assertSame('example.com', $this->newRequest()->uri->host);
    }

    public function testAsteriskFormUri() : void
    {
        $_SERVER['REQUEST_METHOD'] = 'OPTIONS';
        $_SERVER['HTTP_HOST'] = 'example.com';
        $_SERVER['REQUEST_URI'] = '*';

        $this->assertSame('http://example.com', (string) $this->newRequest()->uri);
    }

    public function testAuthorityFormUri() : void
    {
        $_SERVER['REQUEST_METHOD'] = 'CONNECT';
        $_SERVER['HTTP_HOST'] = 'example.com:443';
        $_SERVER['REQUEST_URI'] = 'example.com:443';

        $this->assertSame(
            'http://example.com:443',
            (string) $this->newRequest()->uri,
        );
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

    public function testObjectInTheGlobalsIsNotShared() : void
    {
        $object = new ArrayObject(['x' => 'before']);
        $_GET = ['o' => $object, 'k' => 'v'];
        $_POST = ['o' => $object, 'k' => 'v'];

        $actual = $this->newRequest();
        $object['x'] = 'CHANGED';

        $this->assertSame(['k' => 'v'], $actual->query);
        $this->assertSame(['k' => 'v'], $actual->body);
    }

    public function testUploadsNestedAsDeepAsTheAliasesAllow() : void
    {
        // sixteen bracketed keys make $_FILES 18 deep and $uploads 17 deep
        $_FILES = $this->newFiles(16);
        $uploads = $this->newRequest()->uploads;
        $this->assertSame(17, $this->depth($uploads));
        $this->assertInstanceOf(Upload::class, $this->bottom($uploads));
    }

    public function testUploadsNestedDeeperThanTheAliasesAllow() : void
    {
        // seventeen bracketed keys would make $uploads 18 deep
        $_FILES = $this->newFiles(17);
        $this->assertSame(17, $this->depth($this->newRequest()->uploads));
    }

    /**
     * Returns the $_FILES of one field named `f[k0][k1]...`, with $keys keys.
     *
     * @return array<array-key, mixed>
     */
    protected function newFiles(int $keys) : array
    {
        $fields = [
            'name' => 'a.txt',
            'full_path' => 'a.txt',
            'type' => 'text/plain',
            'tmp_name' => '/tmp/a',
            'error' => 0,
            'size' => 1,
        ];

        foreach ($fields as $field => $value) {
            for ($i = $keys - 1; $i >= 0; $i --) {
                $value = ["k{$i}" => $value];
            }

            $fields[$field] = $value;
        }

        return ['f' => $fields];
    }

    protected function depth(mixed $value) : int
    {
        if (! is_array($value)) {
            return 0;
        }

        return 1
            + array_reduce(
                $value,
                fn (int $max, mixed $item) : int => max($max, $this->depth($item)),
                0,
            );
    }

    protected function bottom(mixed $value) : mixed
    {
        while (is_array($value) && $value !== []) {
            $value = current($value);
        }

        return $value;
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
