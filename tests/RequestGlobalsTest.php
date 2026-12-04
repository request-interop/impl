<?php
declare(strict_types=1);

namespace RequestInterop\Impl;

use ArrayObject;
use PHPUnit\Framework\Attributes\DataProvider;

#[\PHPUnit\Framework\Attributes\BackupGlobals(true)]
class RequestGlobalsTest extends \PHPUnit\Framework\TestCase
{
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
