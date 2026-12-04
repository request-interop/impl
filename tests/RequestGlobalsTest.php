<?php
declare(strict_types=1);

namespace RequestInterop\Impl;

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
            'argv' => ['script.php'],
            'argc' => 1,
            'NOTHING' => null,
            123 => 'foo',
        ];

        $expect = [
            'REQUEST_TIME' => '1700000000',
            'REQUEST_TIME_FLOAT' => '1796330998.913569',
            'HTTPS' => '1',
            'argc' => '1',
            123 => 'foo',
        ];

        $this->assertSame($expect, (new RequestGlobals())->_SERVER);
    }
}
