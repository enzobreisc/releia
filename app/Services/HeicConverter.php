<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

interface HeicConverter
{
    /**
     * @throws UnreadablePhoto
     */
    public function toJpeg(UploadedFile $photo): string;
}
