<?php

use App\Services\Ai\Chat\Tools\ToolArguments;

test('a text argument is trimmed and cut to its maximum length', function () {
    $arguments = new ToolArguments(['query' => '  Dostoiévski em casa  ']);

    expect($arguments->text('query', 10))->toBe('Dostoiévsk');
});

test('a text argument that is only spaces is missing', function () {
    expect((new ToolArguments(['query' => '   ']))->text('query'))->toBeNull();
});

test('a list where a text is expected is ignored', function () {
    expect((new ToolArguments(['author' => ['Clarice Lispector']]))->text('author'))->toBeNull();
});

test('an integer given as digits in a string is accepted', function () {
    expect((new ToolArguments(['limit' => '12']))->integer('limit', 1, 50))->toBe(12);
});

test('an integer outside the range is ignored', function () {
    $arguments = new ToolArguments(['limit' => 80]);

    expect($arguments->integer('limit', 1, 50))->toBeNull();
});

test('a boolean is not read as an integer', function () {
    expect((new ToolArguments(['min_rating' => true]))->integer('min_rating', 1, 5))->toBeNull();
});

test('a string with letters is not read as an integer', function () {
    expect((new ToolArguments(['year' => '20x6']))->integer('year', 1900, 2100))->toBeNull();
});

test('a one-of argument accepts only the allowed values', function () {
    $arguments = new ToolArguments(['status' => 'finished']);

    expect($arguments->oneOf('status', ['read', 'reading']))->toBeNull()
        ->and((new ToolArguments(['status' => 'read']))->oneOf('status', ['read', 'reading']))->toBe('read');
});

test('a one-of argument that is not a string is ignored', function () {
    expect((new ToolArguments(['status' => ['read']]))->oneOf('status', ['read']))->toBeNull();
});

test('a flag is true only for true or the string true', function () {
    expect((new ToolArguments(['include_bought' => true]))->flag('include_bought'))->toBeTrue()
        ->and((new ToolArguments(['include_bought' => 'true']))->flag('include_bought'))->toBeTrue()
        ->and((new ToolArguments(['include_bought' => 'sim']))->flag('include_bought'))->toBeFalse()
        ->and((new ToolArguments([]))->flag('include_bought'))->toBeFalse();
});
