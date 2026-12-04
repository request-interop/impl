<?php
declare(strict_types=1);

// run by MutableRequestFactoryTest with filter_var() disabled
require __DIR__ . '/../vendor/autoload.php';

use RequestInterop\Impl\Mutable\MutableRequestFactory;
use RequestInterop\Impl\RequestBodyStream;

$cases = [
    'scheme' => ['HTTPS' => 'on', 'HTTP_HOST' => 'example.com'],
    'host header' => ['HTTP_HOST' => '[::1]:8080'],
    'bad host header' => ['HTTP_HOST' => '[::1', 'SERVER_ADDR' => '127.0.0.1'],
    'server addr' => ['SERVER_ADDR' => '2001:db8::1'],
];

$results = [];

foreach ($cases as $name => $server) {
    $_SERVER = ['REQUEST_METHOD' => 'GET'] + $server;
    $factory = new MutableRequestFactory(bodyStream: new RequestBodyStream(''));
    $uri = $factory->newRequest()->uri;
    $results[$name] = "{$uri->scheme}://{$uri->host}";
}

echo json_encode($results);
