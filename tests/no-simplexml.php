<?php
declare(strict_types=1);

// run by MutableRequestFactoryTest with simplexml_load_string() disabled
require __DIR__ . '/../vendor/autoload.php';

use RequestInterop\Impl\Mutable\MutableRequestFactory;
use RequestInterop\Impl\RequestBodyStream;

$_SERVER = [
    'REQUEST_METHOD' => 'POST',
    'CONTENT_TYPE' => 'text/xml',
    'SERVER_ADDR' => '127.0.0.1',
];

$_POST = ['x' => 'y'];

$factory = new MutableRequestFactory(
    bodyStream: new RequestBodyStream('<a><b>1</b></a>'),
);

echo json_encode($factory->newRequest()->body);
