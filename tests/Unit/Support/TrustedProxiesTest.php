<?php

use App\Support\TrustedProxies;

test('trusted proxy settings are normalised for the framework middleware', function (?string $input, array|string|null $expected) {
    expect(TrustedProxies::resolve($input))->toBe($expected);
})->with([
    'null' => [null, null],
    'empty string' => ['', null],
    'whitespace only' => ['   ', null],
    'commas only' => [', ,', null],
    'wildcard' => ['*', '*'],
    'trimmed wildcard' => [' * ', '*'],
    'single proxy' => ['10.0.0.1', ['10.0.0.1']],
    'comma separated proxies' => ['10.0.0.1, 10.0.0.2', ['10.0.0.1', '10.0.0.2']],
    'comma separated proxies with gaps' => [' 10.0.0.1 ,, 10.0.0.2 , ', ['10.0.0.1', '10.0.0.2']],
    'cidr range' => ['10.0.0.0/8, 192.168.0.0/16', ['10.0.0.0/8', '192.168.0.0/16']],
]);
