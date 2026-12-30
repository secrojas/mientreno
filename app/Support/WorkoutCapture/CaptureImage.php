<?php

namespace App\Support\WorkoutCapture;

final readonly class CaptureImage
{
    public function __construct(
        public string $mimeType,
        public string $contents,
    ) {}
}
