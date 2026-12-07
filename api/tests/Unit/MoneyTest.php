<?php

use App\Support\Money;

test('money stores integer cents', function () {
    $money = Money::fromEuros('19.99');

    expect($money->cents)->toBe(1999);
});

test('money formats german locale', function () {
    $money = Money::fromCents(123456);

    expect($money->formatDe())->toBe('1.234,56 €');
});

test('money vat calculation', function () {
    $net = Money::fromEuros(100);
    $gross = $net->applyVat(0.19);

    expect($gross->cents)->toBe(11900);
});
