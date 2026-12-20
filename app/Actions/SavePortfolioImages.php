<?php

namespace App\Actions;

use App\Models\Project;
use App\Models\Setting;
use ErrorException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SavePortfolioImages
{
    /** @param array<string, string|int|bool|UploadedFile|array<string|int, string|UploadedFile|null>|null> $data */
    public function handle(Project|Setting $record, array $data): void
    {
        $fields = $record instanceof Project ? ['image'] : ['portrait', 'logo'];
        $uploaded = [];
        $replaced = [];

        try {
            foreach ($fields as $field) {
                $file = $data[$field.'_upload'] ?? null;
                $remove = $data['remove_'.$field] ?? false;
                unset($data[$field.'_upload'], $data['remove_'.$field]);

                if ($file) {
                    $data[$field] = $uploaded[] = $this->store($file, $field);
                } elseif ($remove) {
                    $data[$field] = null;
                } elseif (blank($data[$field] ?? null)) {
                    unset($data[$field]);

                    continue;
                }

                $replaced[] = $record->$field;
            }

            if ($record instanceof Project) {
                $gallery = $record->gallery;
                foreach ($data['gallery_alt'] ?? [] as $id => $alt) {
                    $gallery[$id]['alt'] = $alt;
                }
                foreach ($data['remove_gallery'] ?? [] as $id) {
                    $replaced[] = $gallery[$id]['url'];
                    unset($gallery[$id]);
                }

                if (count($gallery) + count($data['gallery_upload'] ?? []) > Project::GALLERY_LIMIT) {
                    throw ValidationException::withMessages([
                        'gallery_upload' => 'Er passen maximaal '.Project::GALLERY_LIMIT.' foto’s in de galerij.',
                    ]);
                }

                foreach ($data['gallery_upload'] ?? [] as $index => $file) {
                    $url = $uploaded[] = $this->store($file, 'gallery');
                    $gallery[pathinfo($url, PATHINFO_FILENAME)] = [
                        'url' => $url,
                        'alt' => $data['new_gallery_alt'][$index] ?? null,
                    ];
                }
                $record->gallery = $gallery;
                unset($data['gallery_upload'], $data['new_gallery_alt'], $data['gallery_alt'], $data['remove_gallery']);
            }

            $record->fill($data)->saveOrFail();
        } catch (Throwable $exception) {
            foreach ($uploaded as $url) {
                $this->removeUpload($url);
            }

            throw $exception;
        }

        foreach ($replaced as $url) {
            $this->removeUpload($url);
        }
    }

    public function removeUpload(?string $url): void
    {
        if (preg_match('#^/storage/(portfolio/[a-zA-Z0-9]{40}\.webp)$#D', $url ?? '', $matches)
            && ! Storage::disk('public')->delete($matches[1])) {
            Log::warning('Een vervangen portfolioafbeelding kon niet verwijderd worden.');
        }
    }

    private function store(UploadedFile $file, string $field): string
    {
        try {
            $original = imagecreatefromstring($file->get());
        } catch (ErrorException) {
            $original = false;
        }

        if (! $original) {
            throw ValidationException::withMessages([$field.'_upload' => 'Dit afbeeldingsbestand is beschadigd.']);
        }

        $width = imagesx($original);
        $height = imagesy($original);
        $scale = min(1, 1920 / max($width, $height));
        $w = max(1, (int) round($width * $scale));
        $h = max(1, (int) round($height * $scale));
        $image = imagecreatetruecolor($w, $h);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagecopyresampled($image, $original, 0, 0, 0, 0, $w, $h, $width, $height);
        unset($original);

        if ($file->getMimeType() === 'image/jpeg' && function_exists('exif_read_data')) {
            $orientation = @exif_read_data($file->path(), 'IFD0')['Orientation'] ?? 1;
            $angle = match ($orientation) {
                3, 4 => 180,
                5, 6 => -90,
                7, 8 => 90,
                default => 0,
            };
            if ($angle) {
                $image = imagerotate($image, $angle, 0);
            }
            if (in_array($orientation, [2, 4, 5, 7], true)) {
                imageflip($image, IMG_FLIP_HORIZONTAL);
            }
        }

        $path = 'portfolio/'.Str::random(40).'.webp';
        $stream = fopen('php://temp', 'w+b');
        try {
            if (! imagewebp($image, $stream, 88) || ftell($stream) < 1 || ! Storage::disk('public')->put($path, $stream)) {
                throw ValidationException::withMessages([$field.'_upload' => 'Opslaan mislukt. Controleer de opslagruimte en probeer opnieuw.']);
            }
        } finally {
            fclose($stream);
        }

        return '/storage/'.$path;
    }
}
