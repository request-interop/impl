<?php
declare(strict_types=1);

namespace RequestInterop\Impl\Readonly;

use RequestInterop\Impl\RequestBodyStream;
use RequestInterop\Impl\RequestException;
use RequestInterop\Impl\RequestFactory;
use RequestInterop\Impl\RequestFactoryTestCase;
use UploadInterop\Impl\Upload;
use UploadInterop\Impl\UploadFactory;
use UploadInterop\Interface\UploadStruct;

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

    public function testUploadOfAnotherReadonlyClassIsKept() : void
    {
        $_FILES = ['f' => ['tmp_name' => '/tmp/a', 'error' => 0]];

        $uploadFactory = new class extends UploadFactory {
            public function newUpload(
                string $tmp_name,
                int $error,
                ?string $name = null,
                ?string $full_path = null,
                ?string $type = null,
                ?int $size = null,
            ) : UploadStruct
            {
                return new class (
                    $tmp_name,
                    $error,
                    $name,
                    $full_path,
                    $type,
                    $size,
                ) extends Upload {
                };
            }
        };

        $factory = new ReadonlyRequestFactory(uploadFactory: $uploadFactory);
        $upload = $factory->newRequest()->uploads['f'];

        $this->assertInstanceOf(Upload::class, $upload);
        $this->assertNotSame(Upload::class, get_class($upload));
    }

    public function testUploadWithWritablePropertiesIsRefused() : void
    {
        $uploadFactory = new class extends UploadFactory {
            public function newUploadsFromFiles(array $files) : array
            {
                return [
                    'f' => new MutableUpload('/tmp/a', 0, null, null, null, null),
                ];
            }
        };

        $factory = new ReadonlyRequestFactory(uploadFactory: $uploadFactory);

        $this->expectException(RequestException::class);
        $factory->newRequest();
    }
}
