<?php
declare(strict_types=1);

namespace RequestInterop\Impl\Mutable;

use RequestInterop\Impl\RequestBodyStream;
use RequestInterop\Impl\RequestFactory;
use RequestInterop\Impl\RequestFactoryTestCase;

#[\PHPUnit\Framework\Attributes\BackupGlobals(true)]
class MutableRequestFactoryTest extends RequestFactoryTestCase
{
    protected function newFactory(
        ?RequestBodyStream $bodyStream = null,
    ) : RequestFactory
    {
        return $bodyStream
            ? new MutableRequestFactory(bodyStream: $bodyStream)
            : new MutableRequestFactory();
    }

    /**
     * @param array<array-key, mixed> $apacheRequestHeaders
     */
    protected function newFactoryWithApacheRequestHeaders(
        array $apacheRequestHeaders,
    ) : RequestFactory
    {
        return new class ($apacheRequestHeaders) extends MutableRequestFactory {
            /**
             * @param array<array-key, mixed> $apacheRequestHeaders
             */
            public function __construct(protected array $apacheRequestHeaders)
            {
                parent::__construct();
            }

            protected function getApacheRequestHeaders() : array
            {
                return $this->apacheRequestHeaders;
            }
        };
    }

    public function testRequestsDoNotShareObjectsOrReferences() : void
    {
        $_POST = ['x' => 'one'];
        $_SERVER['HTTP_HOST'] = 'example.com';

        // leaves the last element a reference
        foreach ($_POST as &$post) {
        }

        $factory = new MutableRequestFactory();
        $first = $factory->newRequest();
        $second = $factory->newRequest();

        $first->uri->host = 'evil.example';
        $first->body['x'] = 'CHANGED';

        $this->assertSame('example.com', $second->uri->host);
        $this->assertSame('one', $second->body['x']);
        $this->assertSame('one', $_POST['x']);
    }

    public function testBodyTypeXmlWithoutSimpleXml() : void
    {
        $command = [
            PHP_BINARY,
            '-d',
            'disable_functions=simplexml_load_string',
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'no-simplexml.php',
        ];

        $process = proc_open(
            $command,
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
        );

        $this->assertIsResource($process);
        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        proc_close($process);
        $this->assertSame('{"x":"y"}', $output, (string) $error);
    }

    public function testUriWithoutFilterExtension() : void
    {
        $command = [
            PHP_BINARY,
            '-d',
            'disable_functions=filter_var',
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'no-filter.php',
        ];

        $process = proc_open(
            $command,
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
        );

        $this->assertIsResource($process);
        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        proc_close($process);

        $expect = [
            'scheme' => 'https://example.com',
            'host header' => 'http://[::1]',
            'bad host header' => 'http://127.0.0.1',
            'server addr' => 'http://[2001:db8::1]',
        ];

        $this->assertSame(json_encode($expect), $output, (string) $error);
    }
}
