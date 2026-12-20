<?php

namespace App\Actions;

use App\Models\Setting;
use App\Support\Video;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SaveWebsiteSettings
{
    public function __construct(private readonly SavePortfolioImages $images) {}

    /** @param array<string, string|bool|UploadedFile|null> $data */
    public function handle(Setting $settings, array $data): void
    {
        $previous = $settings->showreel;
        $upload = $data['showreel_upload'] ?? null;
        $remove = $data['remove_showreel'] ?? false;
        unset($data['showreel_upload'], $data['remove_showreel']);

        $path = null;
        try {
            if ($upload) {
                $filename = Str::random(40).'.mp4';
                $path = 'showreels/'.$filename;
                if (! $upload->storeAs('showreels', $filename, 'public')) {
                    throw ValidationException::withMessages(['showreel_upload' => 'Opslaan van de showreel is mislukt.']);
                }
                $data['showreel'] = '/storage/'.$path;
            } elseif ($remove) {
                $data['showreel'] = null;
            } elseif (blank($data['showreel'] ?? null)) {
                unset($data['showreel']);
            }

            $this->images->handle($settings, $data);
        } catch (Throwable $exception) {
            $this->removeUpload($path);

            throw $exception;
        }

        if ($settings->showreel !== $previous) {
            $this->removeUpload(Video::localShowreelPath($previous));
        }
    }

    private function removeUpload(?string $path): void
    {
        if ($path && ! Storage::disk('public')->delete($path)) {
            Log::warning('Een vervangen showreel kon niet verwijderd worden.');
        }
    }
}
