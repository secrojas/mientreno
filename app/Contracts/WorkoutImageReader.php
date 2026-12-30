<?php

namespace App\Contracts;

use App\Exceptions\WorkoutImageException;
use App\Support\WorkoutCapture\CaptureImage;
use App\Support\WorkoutCapture\WorkoutReading;

interface WorkoutImageReader
{
    /**
     * Lee una o varias capturas de un mismo entrenamiento.
     *
     * @param  list<CaptureImage>  $images
     *
     * @throws WorkoutImageException
     */
    public function read(array $images): WorkoutReading;
}
