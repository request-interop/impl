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
}
