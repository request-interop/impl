<?php
declare(strict_types=1);

namespace RequestInterop\Impl\Readonly;

use RequestInterop\Impl\RequestBodyStream;
use RequestInterop\Impl\RequestFactory;
use RequestInterop\Impl\RequestFactoryTestCase;

#[\PHPUnit\Framework\Attributes\BackupGlobals(true)]
class ReadonlyRequestFactoryTest extends RequestFactoryTestCase
{
    protected function newFactory(
        ?RequestBodyStream $bodyStream = null,
    ) : RequestFactory
    {
        return $bodyStream
            ? new ReadonlyRequestFactory(bodyStream: $bodyStream)
            : new ReadonlyRequestFactory();
    }

    /**
     * @param array<array-key, mixed> $apacheRequestHeaders
     */
    protected function newFactoryWithApacheRequestHeaders(
        array $apacheRequestHeaders,
    ) : RequestFactory
    {
        return new class ($apacheRequestHeaders) extends ReadonlyRequestFactory {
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
}
