<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportPhotoStorage
{
    private const DISK = 'local';

    public function store(UploadedFile $photo): string
    {
        $path = $photo->store('report-photos', self::DISK);

        if ($path === false) {
            throw ValidationException::withMessages(['photo' => 'Fotoğraf kaydedilemedi. Tekrar deneyin.']);
        }

        return $path;
    }

    public function delete(string $path): void
    {
        Storage::disk(self::DISK)->delete($path);
    }

    public function response(string $path): StreamedResponse
    {
        $disk = Storage::disk(self::DISK);

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
