<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use SplFileObject;

class Mp4Video implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $this->hasVideo($value->openFile('rb'))) {
            $fail('Kies een volledig MP4-bestand met een videospoor.');
        }
    }

    /** Read MP4 box headers and the video handler without loading the media payload. */
    private function hasVideo(SplFileObject $file): bool
    {
        $length = $file->getSize();
        $media = $video = false;
        $offset = 0;
        for ($count = 0; $count < 4096 && $offset + 8 <= $length; $count++) {
            $file->fseek($offset);
            ['size' => $size, 'type' => $type] = unpack('Nsize/a4type', $file->fread(8));
            if ($offset === 0 && $type !== 'ftyp') {
                return false;
            }

            $header = 8;
            if ($size === 1 && $offset + 16 <= $length) {
                $size = unpack('J', $file->fread(8))[1];
                $header = 16;
            } elseif ($size === 0) {
                $size = $length - $offset;
            }
            if ($size < $header || $size > $length - $offset) {
                return false;
            }

            if ($type === 'mdat' && $size > $header) {
                $media = true;
            }
            if ($type === 'moov') {
                $video = $this->hasVideoHandler($file, $size - $header);
            }
            $offset += $size;
        }

        return $media && $video && $offset === $length;
    }

    private function hasVideoHandler(SplFileObject $file, int $remaining): bool
    {
        $handler = "hdlr\0\0\0\0\0\0\0\0vide";
        $tail = '';
        while ($remaining > 0) {
            $length = min($remaining, 65536);
            $chunk = $tail.$file->fread($length);
            if (str_contains($chunk, $handler)) {
                return true;
            }
            $tail = substr($chunk, 1 - strlen($handler));
            $remaining -= $length;
        }

        return false;
    }
}
