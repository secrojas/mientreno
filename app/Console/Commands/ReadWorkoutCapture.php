<?php

namespace App\Console\Commands;

use App\Contracts\WorkoutImageReader;
use App\Exceptions\WorkoutImageException;
use App\Support\WorkoutCapture\CaptureImage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ReadWorkoutCapture extends Command
{
    protected $signature = 'workouts:read-capture
                            {files* : De 1 a 3 capturas del mismo entrenamiento (JPG, PNG o WebP)}';

    protected $description = 'Lee capturas de un entrenamiento y muestra los datos, sin guardar nada';

    public function handle(WorkoutImageReader $reader): int
    {
        $files = $this->argument('files');

        if (count($files) > 3) {
            $this->error('Se admiten hasta 3 capturas.');

            return self::FAILURE;
        }

        $images = [];

        foreach ($files as $file) {
            $mimeType = File::isFile($file) ? File::mimeType($file) : null;

            if (! in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                $this->error("No es una imagen JPG, PNG o WebP: {$file}");

                return self::FAILURE;
            }

            $images[] = new CaptureImage($mimeType, File::get($file));
        }

        try {
            $reading = $reader->read($images);
        } catch (WorkoutImageException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->line(json_encode($reading->toArray(), JSON_PRETTY_PRINT));

        return self::SUCCESS;
    }
}
