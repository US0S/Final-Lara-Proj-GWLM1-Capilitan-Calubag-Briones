<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CertificateAssetService
{
    private const DIRECTORY = 'certificates/assets';

    public function store(UploadedFile $file): string
    {
        Validator::make(
            ['image' => $file],
            [
                'image' => [
                    'required',
                    'file',
                    'image',
                    'mimes:jpg,jpeg,png',
                    'max:2048',
                    'dimensions:min_width=32,min_height=32,max_width=2000,max_height=2000',
                ],
            ]
        )->validate();

        $contents = file_get_contents($file->getRealPath());

        if ($contents === false) {
            throw ValidationException::withMessages([
                'image' => 'Unable to read the uploaded image.',
            ]);
        }

        $image = @imagecreatefromstring($contents);

        if ($image === false) {
            throw ValidationException::withMessages([
                'image' => 'The uploaded image is invalid.',
            ]);
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();

        try {
            $encoded = imagepng($image, null, 6);
            $normalized = ob_get_contents();
        } finally {
            ob_end_clean();
            imagedestroy($image);
        }

        if (!$encoded || !$normalized) {
            throw ValidationException::withMessages([
                'image' => 'Unable to process the uploaded image.',
            ]);
        }

        $hash = hash('sha256', $normalized);

        $path = self::DIRECTORY.'/'.$hash.'.png';

        $disk = Storage::disk('local');

        if (!$disk->exists($path)) {
            if (!$disk->put($path, $normalized)) {
                throw ValidationException::withMessages([
                    'image' => 'Unable to store the certificate image.',
                ]);
            }
        }

        return $path;
    }

    public function isValidPath(?string $path): bool
    {
        if (!$path) {
            return false;
        }

        return preg_match(
            '#^certificates/assets/[a-f0-9]{64}\.png$#D',
            $path
        ) === 1;
    }

    public function exists(?string $path): bool
    {
        return $this->isValidPath($path)
            && Storage::disk('local')->exists($path);
    }

    public function dataUri(?string $path): ?string
    {
        if (!$this->exists($path)) {
            return null;
        }

        $contents = Storage::disk('local')->get($path);

        if ($contents === null || $contents === false) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode($contents);
    }
}
