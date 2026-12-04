<?php
declare(strict_types=1);

namespace RequestInterop\Impl\Readonly;

use UploadInterop\Interface\UploadStruct;

class MutableUpload implements UploadStruct
{
    public function __construct(
        public string $tmp_name,
        public int $error,
        public ?string $name,
        public ?string $full_path,
        public ?string $type,
        public ?int $size,
    ) {
    }
}
