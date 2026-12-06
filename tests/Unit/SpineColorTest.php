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

test('takes the colored title band of a mostly white cover as the spine color', function () {
    expect((new SpineColor)->fromImage(coverWithBand([255, 255, 255], [200, 40, 40])))->toBe('#c82828');
});

test('takes the colored title band of a cream cover as the spine color', function () {
    expect((new SpineColor)->fromImage(coverWithBand([245, 240, 225], [200, 40, 40])))->toBe('#c82828');
});

test('mutes a light grey cover instead of leaving it without a spine color', function () {
    expect((new SpineColor)->fromImage(paintedCover([200, 200, 200], [200, 200, 200])))->toBe('#b2b2b2');
});

test('mutes an all white cover into a light grey spine', function () {
    expect((new SpineColor)->fromImage(paintedCover([255, 255, 255], [255, 255, 255])))->toBe('#d9d9d9');
});

test('mutes a plain cream cover into a warm grey spine', function () {
    expect((new SpineColor)->fromImage(paintedCover([245, 240, 225], [245, 240, 225])))->toBe('#d2cec4');
});

test('ignores a few colored specks on an otherwise white cover', function () {
    $image = imagecreatetruecolor(600, 900);
    imagefilledrectangle($image, 0, 0, 599, 899, imagecolorallocate($image, 255, 255, 255));
    imagefilledrectangle($image, 300, 300, 303, 303, imagecolorallocate($image, 200, 40, 40));

    ob_start();
    imagepng($image);

    expect((new SpineColor)->fromImage((string) ob_get_clean()))->toBe('#d9d9d9');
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
