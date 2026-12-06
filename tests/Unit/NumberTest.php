<?php

use App\Enums\Locale;
use App\Support\Number;
use Tests\TestCase;

uses(TestCase::class);

test('formats thousands with a dot in pt-BR', function () {
    app()->setLocale(Locale::PtBr->value);

    expect(Number::format(2557))->toBe('2.557');
});

test('formats thousands with a comma in English', function () {
    app()->setLocale(Locale::En->value);

    expect(Number::format(2557))->toBe('2,557');
});

test('groups digits in threes only from one thousand in pt-BR', function (int $value, string $expected) {
    app()->setLocale(Locale::PtBr->value);

    expect(Number::format($value))->toBe($expected);
})->with([
    'zero' => [0, '0'],
    'three digits' => [999, '999'],
    'four digits' => [1000, '1.000'],
]);
