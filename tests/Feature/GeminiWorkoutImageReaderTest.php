<?php

namespace Tests\Feature;

use App\Contracts\WorkoutImageReader;
use App\Exceptions\WorkoutImageException;
use App\Support\WorkoutCapture\CaptureImage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiWorkoutImageReaderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.gemini.api_key' => 'test-key',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
        ]);

        Http::preventStrayRequests();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function interaction(array $data, string $status = 'completed'): array
    {
        return [
            'status' => $status,
            'steps' => [
                ['type' => 'thought'],
                ['type' => 'model_output', 'content' => [['type' => 'text', 'text' => json_encode($data)]]],
            ],
        ];
    }

    private function read(): mixed
    {
        return app(WorkoutImageReader::class)->read([new CaptureImage('image/jpeg', 'fake-bytes')]);
    }

    public function test_sends_the_image_without_storing_it_and_returns_the_reading(): void
    {
        Http::fake(['*' => Http::response($this->interaction([
            'is_workout' => true,
            'sport' => 'running',
            'distance' => 10.01,
            'distance_unit' => 'km',
            'duration' => '01:03:24',
        ]))]);

        $reading = $this->read();

        $this->assertSame(10.01, $reading->distance);
        $this->assertSame(3804, $reading->duration);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://generativelanguage.googleapis.com/v1beta/interactions'
                && $request->hasHeader('x-goog-api-key', 'test-key')
                && $request['model'] === 'gemini-3.5-flash-lite'
                && $request['store'] === false
                && $request['input'][1] === ['type' => 'image', 'data' => base64_encode('fake-bytes'), 'mime_type' => 'image/jpeg'];
        });
    }

    public function test_reports_exhausted_quota(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 'quota_exceeded']], 429)]);

        $this->expectExceptionObject(WorkoutImageException::quotaExceeded());

        $this->read();
    }

    public function test_reports_a_provider_error(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 'internal']], 500)]);

        $this->expectExceptionObject(WorkoutImageException::unavailable());

        $this->read();
    }

    public function test_reports_a_connection_failure(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->expectExceptionObject(WorkoutImageException::unavailable());

        $this->read();
    }

    public function test_reports_an_incomplete_answer(): void
    {
        Http::fake(['*' => Http::response($this->interaction([], 'incomplete'))]);

        $this->expectExceptionObject(WorkoutImageException::unreadable());

        $this->read();
    }

    public function test_requires_an_api_key(): void
    {
        config(['services.gemini.api_key' => null]);

        $this->expectExceptionObject(WorkoutImageException::notConfigured());

        $this->read();
    }

    public function test_command_prints_what_was_read(): void
    {
        Http::fake(['*' => Http::response($this->interaction([
            'is_workout' => true,
            'sport' => 'running',
            'distance' => 10.01,
            'distance_unit' => 'km',
            'duration' => '01:03:24',
        ]))]);

        $path = tempnam(sys_get_temp_dir(), 'capture').'.png';
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC'));

        $this->artisan('workouts:read-capture', ['files' => [$path]])
            ->expectsOutputToContain('3804')
            ->assertSuccessful();

        unlink($path);
    }

    public function test_command_fails_on_a_missing_file(): void
    {
        $this->artisan('workouts:read-capture', ['files' => ['no-existe.jpg']])
            ->assertFailed();
    }
}
