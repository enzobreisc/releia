<?php

use App\Services\HeicConverter;
use App\Services\SipsHeicConverter;
use App\Services\UnreadablePhoto;
use Illuminate\Http\UploadedFile;
use Symfony\Component\Process\Process;

const CONVERTED_JPEG = "\xFF\xD8\xFF\xE0fake-jpeg";

test('converting a HEIC photo returns the JPEG bytes', function () {
    $this->mock(HeicConverter::class)
        ->shouldReceive('toJpeg')
        ->once()
        ->andReturn(CONVERTED_JPEG);

    $response = $this->post(route('spines.convert'), [
        'photo' => UploadedFile::fake()->create('lombada.heic', 20, 'image/heic'),
    ]);

    $response->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg');
    expect($response->getContent())->toBe(CONVERTED_JPEG);
});

test('converting a HEIC photo that cannot be read answers 422 with a message', function () {
    $this->mock(HeicConverter::class)
        ->shouldReceive('toJpeg')
        ->andThrow(new UnreadablePhoto);

    $this->postJson(route('spines.convert'), [
        'photo' => UploadedFile::fake()->create('lombada.heic', 20, 'image/heic'),
    ])
        ->assertUnprocessable()
        ->assertJson(['message' => 'Não foi possível ler esta foto.']);
});

test('converting a photo that is not HEIC is rejected before conversion', function () {
    $this->mock(HeicConverter::class)->shouldNotReceive('toJpeg');

    $this->postJson(route('spines.convert'), [
        'photo' => UploadedFile::fake()->image('lombada.jpg'),
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['photo' => 'Use uma foto em HEIC ou HEIF.']);
});

test('converting without a photo is rejected before conversion', function () {
    $this->mock(HeicConverter::class)->shouldNotReceive('toJpeg');

    $this->postJson(route('spines.convert'), [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['photo']);
});

test('the sips converter turns a real HEIC photo into a JPEG', function () {
    $source = sys_get_temp_dir().'/'.uniqid('spine-source', true).'.jpg';
    $heic = sys_get_temp_dir().'/'.uniqid('spine-photo', true).'.heic';

    $image = imagecreatetruecolor(600, 900);
    imagefilledrectangle($image, 0, 0, 599, 899, imagecolorallocate($image, 200, 80, 40));
    imagejpeg($image, $source);

    try {
        (new Process(['/usr/bin/sips', '-s', 'format', 'heic', $source, '--out', $heic]))->mustRun();

        $jpeg = app(SipsHeicConverter::class)->toJpeg(new UploadedFile($heic, 'lombada.heic', 'image/heic', null, true));

        expect(getimagesizefromstring($jpeg))
            ->toHaveKey('mime', 'image/jpeg');
    } finally {
        @unlink($source);
        @unlink($heic);
    }
})->skip(fn () => ! is_executable('/usr/bin/sips'), 'Needs macOS sips.');
