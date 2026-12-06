<?php
declare(strict_types=1);

// run by RequestGlobalsTest under php-cgi, with the request on stdin
require __DIR__ . '/../vendor/autoload.php';

use RequestInterop\Impl\Readonly\ReadonlyRequestFactory;
use RequestInterop\Impl\RequestBodyStream;
use RequestInterop\Impl\RequestGlobals;
use UploadInterop\Interface\UploadStruct;

// as under frameworks that turn a notice into an exception
if (getenv('THROWING') === '1') {
    set_error_handler(
        function (int $errno, string $errstr) : never {
            throw new ErrorException($errstr, 0, $errno);
        },
    );
}

// as for code that parsed the body before the factory
if (getenv('PARSE_FIRST') === '1') {
    [$_POST, $_FILES] = request_parse_body();
}

// as for code that changed the method before the factory
$relabel = getenv('RELABEL');

if (is_string($relabel)) {
    $_SERVER['REQUEST_METHOD'] = $relabel;
}

$given = getenv('GIVEN_BODY');
$count = max((int) getenv('FACTORIES'), 1);
$shared = getenv('SHARE_GLOBALS') === '1' ? new RequestGlobals() : null;
$results = [];

for ($i = 0; $i < $count; $i ++) {
    $globals = $shared ?? new RequestGlobals();

    $factory = $given === false
        ? new ReadonlyRequestFactory(globals: $globals)
        : new ReadonlyRequestFactory(
            globals: $globals,
            bodyStream: new RequestBodyStream($given),
        );

    $request = $factory->newRequest();
    $uploads = [];

    foreach ($request->uploads as $key => $upload) {
        if ($upload instanceof UploadStruct) {
            $uploads[$key] = [
                $upload->name,
                $upload->error,
                file_get_contents($upload->tmp_name),
            ];
        }
    }

    $results[] = [$request->body, $uploads, strlen((string) $request->bodyStream)];
}

echo json_encode($results);
