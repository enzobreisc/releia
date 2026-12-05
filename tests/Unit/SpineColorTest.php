<?php

use App\Services\SpineColor;
use App\Support\Color;

const APP_BACKGROUND = [6, 8, 12];

test('takes the spine color from a saturated left strip', function () {
    expect((new SpineColor)->fromImage(paintedCover([200, 40, 40], [40, 40, 200])))->toBe('#c82828');
});

test('takes the saturated color of the body when the strip is a white border', function () {
    expect((new SpineColor)->fromImage(paintedCover([255, 255, 255], [200, 40, 40])))->toBe('#c82828');
});

test('takes a dark grey strip as the spine color', function () {
    expect((new SpineColor)->fromImage(paintedCover([60, 60, 60], [60, 60, 60])))->toBe('#3c3c3c');
});

test('gives no spine color to a light grey cover', function () {
    expect((new SpineColor)->fromImage(paintedCover([200, 200, 200], [200, 200, 200])))->toBeNull();
});

test('gives no spine color to an all white cover', function () {
    expect((new SpineColor)->fromImage(paintedCover([255, 255, 255], [255, 255, 255])))->toBeNull();
});

test('gives no spine color to a file GD cannot read', function () {
    expect((new SpineColor)->fromImage('not an image'))->toBeNull();
});

test('lightens a dark color until it stands out from the app background and its text', function () {
    $hex = (new SpineColor)->fromImage(paintedCover([20, 30, 120], [20, 30, 120]));

    expect($hex)->toBeString();

    $rgb = sscanf($hex, '#%02x%02x%02x');

    expect(Color::contrast($rgb, APP_BACKGROUND))->toBeGreaterThanOrEqual(1.5)
        ->and(max(Color::contrast($rgb, [255, 255, 255]), Color::contrast($rgb, [11, 15, 22])))->toBeGreaterThanOrEqual(4.5);
});
