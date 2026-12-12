<?php
declare(strict_types=1);

namespace RequestInterop\Impl;

use ArrayObject;
use PHPUnit\Framework\Attributes\DataProvider;

#[\PHPUnit\Framework\Attributes\BackupGlobals(true)]
class RequestGlobalsTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @return array<string, array{0: string, 1: string, 2: string, 3: ?string, 4: int, 5: mixed[], 6?: array<string, string>, 7?: array<string, string>}>
     */
    public static function provideMultipartUnderCgi() : array
    {
        $field = "--XX\r\nContent-Disposition: form-data; name=\"a\"\r\n\r\n1\r\n";

        $file = "--XX\r\nContent-Disposition: form-data; name=\"f\"; filename=\"x.txt\"\r\n"
            . "Content-Type: text/plain\r\n\r\nhi\r\n";

        $end = "--XX--\r\n";
        $body = $field . $file . $end;

        $type = 'multipart/form-data; boundary=XX';
        $upload = ['f' => ['x.txt', 0, 'hi']];
        $parsed = [['a' => '1'], $upload, 0];
        $unparsed = [[], [], strlen($body)];

        return [
            'put' => ['PUT', $type, $body, null, 1, [$parsed]],
            'patch' => ['PATCH', $type, $body, null, 1, [$parsed]],
            'delete' => ['DELETE', $type, $body, null, 1, [$parsed]],
            'post in lower case' => ['post', $type, $body, null, 1, [$parsed]],
            'post' => ['POST', $type, $body, null, 1, [$parsed]],
            'type in upper case' => [
                'PUT',
                'MULTIPART/FORM-DATA; boundary=XX',
                $body,
                null,
                1,
                [$parsed],
            ],
            'space before semicolon' => [
                'PUT',
                'multipart/form-data ; boundary=XX',
                $body,
                null,
                1,
                [$parsed],
            ],
            'comma before semicolon' => [
                'PUT',
                'multipart/form-data,text/plain;boundary=XX',
                $body,
                null,
                1,
                [$parsed],
            ],
            'no space after semicolon' => [
                'PUT',
                'multipart/form-data;boundary=XX',
                $body,
                null,
                1,
                [$parsed],
            ],
            'missing boundary' => [
                'PUT',
                'multipart/form-data',
                $body,
                null,
                1,
                [$unparsed],
            ],
            'given body stream' => [
                'PUT',
                $type,
                $body,
                'b=2',
                1,
                [[['a' => '1'], $upload, 3]],
            ],
            'form-urlencoded with a given body stream' => [
                'PUT',
                'application/x-www-form-urlencoded',
                'a=1',
                'b=2',
                1,
                [[['b' => '2'], [], 3]],
            ],
            'second factory' => [
                'PUT',
                $type,
                $body,
                null,
                2,
                [$parsed, [[], [], 0]],
            ],
            'second factory sharing the globals' => [
                'PUT',
                $type,
                $body,
                null,
                2,
                [$parsed, $parsed],
                ['SHARE_GLOBALS' => '1'],
            ],
            'parsed before the factory' => [
                'PUT',
                $type,
                $body,
                null,
                1,
                [$parsed],
                ['PARSE_FIRST' => '1'],
            ],
            'field parsed before the factory' => [
                'PUT',
                $type,
                $field . $end,
                null,
                1,
                [[['a' => '1'], [], 0]],
                ['PARSE_FIRST' => '1'],
            ],
            'file parsed before the factory' => [
                'PUT',
                $type,
                $file . $end,
                null,
                1,
                [[[], $upload, 0]],
                ['PARSE_FIRST' => '1'],
            ],
            'post relabeled as put' => [
                'POST',
                $type,
                $body,
                null,
                1,
                [$parsed],
                ['RELABEL' => 'PUT'],
            ],
            'notice with a throwing error handler' => [
                'PUT',
                $type,
                $body,
                null,
                1,
                [$parsed],
                ['THROWING' => '1'],
                ['upload_tmp_dir' => __DIR__ . DIRECTORY_SEPARATOR . 'no-such-dir'],
            ],
            'post with enable_post_data_reading off' => [
                'POST',
                $type,
                $body,
                null,
                1,
                [$unparsed],
                [],
                ['enable_post_data_reading' => '0'],
            ],
            'request_parse_body() disabled' => [
                'PUT',
                $type,
                $body,
                null,
                1,
                [$unparsed],
                [],
                ['disable_functions' => 'request_parse_body'],
            ],
            'over max_file_uploads' => [
                'PUT',
                $type,
                $body,
                null,
                1,
                [[[], [], 0]],
                [],
                ['max_file_uploads' => '0'],
            ],
        ];
    }

    /**
     * @return mixed[]
     */
    public static function provideSuperglobal() : array
    {
        return [['_COOKIE'], ['_FILES'], ['_GET'], ['_POST'], ['_SERVER']];
    }

    /**
     * @return mixed[]
     */
    public static function provideStringSuperglobal() : array
    {
        return [['_COOKIE'], ['_GET']];
    }

    /**
     * @return mixed[]
     */
    public static function provideNullableSuperglobal() : array
    {
        return [['_FILES'], ['_POST']];
    }

    /**
     * @param mixed[] $expect
     * @param array<string, string> $env
     * @param array<string, string> $ini
     */
    #[DataProvider('provideMultipartUnderCgi')]
    public function testMultipartUnderCgi(
        string $method,
        string $type,
        string $body,
        ?string $given,
        int $factories,
        array $expect,
        array $env = [],
        array $ini = [],
    ) : void
    {
        $cgi = $this->findCgi();

        if ($cgi === null) {
            $this->markTestSkipped(
                'No php-cgi ' . PHP_VERSION . ' next to ' . PHP_BINARY,
            );
        }

        $env += [
            'REDIRECT_STATUS' => '1',
            'SCRIPT_FILENAME' => __DIR__ . DIRECTORY_SEPARATOR . 'multipart.php',
            'REQUEST_METHOD' => $method,
            'CONTENT_TYPE' => $type,
            'CONTENT_LENGTH' => (string) strlen($body),
            'HTTP_HOST' => 'example.com',
            'FACTORIES' => (string) $factories,
        ];

        if ($given !== null) {
            $env['GIVEN_BODY'] = $given;
        }

        // php-cgi on Windows needs a temp directory to write uploads to
        foreach (['PATH', 'SYSTEMROOT', 'TMP', 'TEMP', 'TMPDIR'] as $key) {
            $value = getenv($key);

            if (is_string($value)) {
                $env[$key] = $value;
            }
        }

        $command = [$cgi, '-d', 'display_errors=stderr'];

        foreach ($ini as $key => $value) {
            $command[] = '-d';
            $command[] = "{$key}={$value}";
        }

        // a file, unlike a pipe, cannot fill up and block php-cgi
        $errorFile = tempnam(sys_get_temp_dir(), 'cgi');
        $this->assertIsString($errorFile);

        $process = proc_open(
            $command,
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['file', $errorFile, 'w'],
            ],
            $pipes,
            null,
            $env,
        );

        $this->assertIsResource($process);
        fwrite($pipes[0], $body);
        fclose($pipes[0]);
        $output = (string) stream_get_contents($pipes[1]);
        proc_close($process);
        $error = (string) file_get_contents($errorFile);
        unlink($errorFile);

        // php-cgi prints its headers before the body
        $json = preg_split('/\r?\n\r?\n/', $output, 2)[1] ?? '';
        $this->assertSame(json_encode($expect), $json, $error);
    }

    /**
     * Returns the php-cgi next to PHP_BINARY that has the same version, if any.
     */
    protected function findCgi() : ?string
    {
        $names = [
            'php-cgi' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
            'php-cgi',
            'php-cgi.exe',
        ];

        foreach ($names as $name) {
            $path = dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . $name;

            if (! is_executable($path)) {
                continue;
            }

            // a php-cgi of another version can sit next to PHP_BINARY
            $process = proc_open(
                [$path, '-v'],
                [1 => ['pipe', 'w'], 2 => ['null']],
                $pipes,
            );

            if (! is_resource($process)) {
                continue;
            }

            $version = (string) stream_get_contents($pipes[1]);
            proc_close($process);

            if (str_starts_with($version, 'PHP ' . PHP_VERSION . ' ')) {
                return $path;
            }
        }

        return null;
    }

    protected function setUp() : void
    {
        $_COOKIE = [];
        $_FILES = [];
        $_GET = [];
        $_POST = [];
        $_SERVER = [];
    }

    #[DataProvider('provideSuperglobal')]
    public function testReferenceElementIsNotShared(string $name) : void
    {
        $GLOBALS[$name] = ['one' => 'before', 'two' => ['three' => 'before']];
        $one = &$GLOBALS[$name]['one'];
        $three = &$GLOBALS[$name]['two']['three'];

        $globals = new RequestGlobals();

        $one = 'CHANGED';
        $three = 'CHANGED';

        // a $_SERVER array element is not a string, so it is dropped
        $expect = $name === '_SERVER'
            ? ['one' => 'before']
            : ['one' => 'before', 'two' => ['three' => 'before']];

        $this->assertSame($expect, $globals->$name);
    }

    public function testForeachReferenceIsNotShared() : void
    {
        $_POST = ['x' => 'one', 'y' => 'two'];

        // leaves the last element a reference
        foreach ($_POST as &$value) {
        }

        $globals = new RequestGlobals();
        $value = 'CHANGED';

        $this->assertSame(['x' => 'one', 'y' => 'two'], $globals->_POST);
    }

    public function testSelfReference() : void
    {
        $_GET = ['a' => 'b'];
        $_GET['self'] = &$_GET;

        $globals = new RequestGlobals();
        $_GET = [];

        $this->assertSame('b', $globals->_GET['a']);
        $this->assertArrayHasKey('self', $globals->_GET);
    }

    public function testServerValues() : void
    {
        $_SERVER = [
            'REQUEST_TIME' => 1700000000,
            'REQUEST_TIME_FLOAT' => 1796330998.913569,
            'HTTPS' => true,
            'OFF' => false,
            'argv' => ['script.php'],
            'argc' => 1,
            'NOTHING' => null,
            123 => 'foo',
        ];

        $expect = [
            'REQUEST_TIME' => '1700000000',
            'REQUEST_TIME_FLOAT' => '1796330998.913569',
            'HTTPS' => '1',
            'OFF' => '0',
            'argc' => '1',
            123 => 'foo',
        ];

        $this->assertSame($expect, (new RequestGlobals())->_SERVER);
    }

    public function testDeepReferenceIsNotShared() : void
    {
        $_GET = [];
        $node = &$_GET;

        for ($i = 0; $i < 65; $i ++) {
            $node['n'] = [];
            $node = &$node['n'];
        }

        $node = 'before';
        $globals = new RequestGlobals();
        $node = 'CHANGED';

        $this->assertStringNotContainsString(
            'CHANGED',
            (string) json_encode($globals->_GET, depth: 512),
        );
    }

    public function testSelfReferenceDoesNotShare() : void
    {
        $_GET = ['a' => 'before'];
        $_GET['self'] = &$_GET;

        $globals = new RequestGlobals();
        $_GET['a'] = 'CHANGED';

        $node = $globals->_GET;

        while (isset($node['self'])) {
            $this->assertSame('before', $node['a']);
            $node = $node['self'];
        }
    }

    public function testArraysAreKeptToTheAliasDepth() : void
    {
        // the array itself is the first level, and 17 levels are allowed
        $_POST = ['v' => 'x'];

        for ($i = 1; $i < 17; $i ++) {
            $_POST = ['n' => $_POST];
        }

        $this->assertSame($_POST, (new RequestGlobals())->_POST);

        $_POST = ['n' => $_POST];
        $this->assertSame([], $this->leaf((new RequestGlobals())->_POST));
    }

    public function testFilesKeepsAGroupArray() : void
    {
        // the array itself is the first level, and 18 levels are allowed
        $_FILES = ['f' => ['tmp_name' => ['/tmp/a'], 'error' => [0]]];

        for ($i = 1; $i < 16; $i ++) {
            $_FILES = ['n' => $_FILES];
        }

        $this->assertSame($_FILES, (new RequestGlobals())->_FILES);
    }

    public function testFilesDropsAnArrayBelowTheGroupArray() : void
    {
        $_FILES = ['f' => ['tmp_name' => ['/tmp/a'], 'error' => [0]]];

        for ($i = 1; $i < 17; $i ++) {
            $_FILES = ['n' => $_FILES];
        }

        $expect = ['f' => []];
        $this->assertSame($expect, $this->leaf((new RequestGlobals())->_FILES));
    }

    #[DataProvider('provideSuperglobal')]
    public function testObjectIsDropped(string $name) : void
    {
        $object = new ArrayObject(['x' => 'before']);
        $GLOBALS[$name] = ['o' => $object, 'k' => 'v', 'a' => ['o' => $object]];

        $globals = new RequestGlobals();
        $object['x'] = 'CHANGED';

        // a $_SERVER array element is not a string, so it is dropped
        $expect = $name === '_SERVER' ? ['k' => 'v'] : ['k' => 'v', 'a' => []];
        $this->assertSame($expect, $globals->$name);
    }

    #[DataProvider('provideNullableSuperglobal')]
    public function testNullIsKept(string $name) : void
    {
        $GLOBALS[$name] = ['k' => 'v', 'a' => ['n' => null]];
        $globals = new RequestGlobals();

        $this->assertSame(['k' => 'v', 'a' => ['n' => null]], $globals->$name);
    }

    #[DataProvider('provideStringSuperglobal')]
    public function testNullIsDroppedFromStringArrays(string $name) : void
    {
        $GLOBALS[$name] = ['k' => 'v', 'n' => null, 'a' => ['n' => null]];
        $globals = new RequestGlobals();

        $this->assertSame(['k' => 'v', 'a' => []], $globals->$name);
    }

    #[DataProvider('provideStringSuperglobal')]
    public function testIntIsCastToString(string $name) : void
    {
        $GLOBALS[$name] = ['i' => 5, 'a' => ['i' => 7]];
        $globals = new RequestGlobals();

        $this->assertSame(['i' => '5', 'a' => ['i' => '7']], $globals->$name);
    }

    #[DataProvider('provideStringSuperglobal')]
    public function testBoolIsCastToString(string $name) : void
    {
        $GLOBALS[$name] = ['t' => true, 'a' => ['f' => false]];
        $globals = new RequestGlobals();

        $this->assertSame(['t' => '1', 'a' => ['f' => '0']], $globals->$name);
    }

    #[DataProvider('provideStringSuperglobal')]
    public function testFloatIsCastToString(string $name) : void
    {
        $GLOBALS[$name] = ['f' => 1.5, 'a' => ['p' => 1796330998.913569]];
        $globals = new RequestGlobals();

        $expect = ['f' => '1.5', 'a' => ['p' => '1796330998.913569']];
        $this->assertSame($expect, $globals->$name);
    }

    #[DataProvider('provideStringSuperglobal')]
    public function testStringArraysAreKeptToTheAliasDepth(string $name) : void
    {
        // the array itself is the first level, and 17 levels are allowed
        $GLOBALS[$name] = ['n' => 'x'];

        for ($i = 1; $i < 17; $i ++) {
            $GLOBALS[$name] = ['n' => $GLOBALS[$name]];
        }

        $this->assertSame($GLOBALS[$name], (new RequestGlobals())->$name);

        $GLOBALS[$name] = ['n' => $GLOBALS[$name]];
        $this->assertSame([], $this->leaf((new RequestGlobals())->$name));
    }

    /**
     * @param array<array-key, mixed> $array
     * @return array<array-key, mixed>
     */
    protected function leaf(array $array) : array
    {
        while (isset($array['n']) && is_array($array['n'])) {
            $array = $array['n'];
        }

        return $array;
    }
}
