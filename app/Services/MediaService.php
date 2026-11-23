<?php

namespace App\Services;

use App\Models\MediaFile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Penyimpanan gambar yang aman: MIME divalidasi dari isi berkas (bukan ekstensi
 * dari klien), dipastikan gambar sungguhan lewat getimagesize(), nama berkas
 * diganti UUID, dan ekstensi ditentukan server.
 */
class MediaService
{
    public const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    public const MAX_BYTES = 4 * 1024 * 1024;

    public function store(UploadedFile $file, ?User $user, ?string $category = null, ?string $alt = null): MediaFile
    {
        if (! $file->isValid() || $file->getSize() > self::MAX_BYTES) {
            throw new InvalidArgumentException('Berkas gagal diunggah atau melebihi 4 MB.');
        }

        $binary = @file_get_contents($file->getRealPath() ?: $file->getPathname());

        if ($binary === false) {
            // Mis. berkas sementara terkunci/hilang (terjadi di Windows). Tolak dengan pesan jelas.
            throw new InvalidArgumentException('Berkas tidak dapat dibaca. Silakan unggah ulang.');
        }

        return $this->storeBinary(
            $binary,
            $file->getClientOriginalName(),
            $user,
            $category,
            $alt
        );
    }

    public function storeBinary(string $binary, string $originalName, ?User $user, ?string $category = null, ?string $alt = null): MediaFile
    {
        if ($binary === '' || strlen($binary) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Gambar kosong atau melebihi 4 MB.');
        }

        $info = @getimagesizefromstring($binary);
        $mime = is_array($info) ? (string) ($info['mime'] ?? '') : '';

        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new InvalidArgumentException('Format gambar tidak didukung. Gunakan JPG, PNG, WEBP, atau GIF.');
        }

        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'gif',
        };

        $path = 'media/'.now()->format('Y/m').'/'.Str::uuid().'.'.$extension;
        Storage::disk('public')->put($path, $binary);

        return MediaFile::create([
            'disk' => 'public',
            'path' => $path,
            'original_name' => Str::limit(basename(str_replace('\\', '/', $originalName)), 200, ''),
            'mime_type' => $mime,
            'size' => strlen($binary),
            'width' => $info[0] ?? null,
            'height' => $info[1] ?? null,
            'alt_text' => $alt,
            'category' => $category,
            'uploaded_by' => $user?->id,
        ]);
    }

    /** Thumbnail JPEG (lebar maks 640px) memakai GD bila tersedia; null bila tidak perlu/gagal. */
    public function thumbnail(string $publicPath, int $maxWidth = 640): ?string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagejpeg')) {
            return null;
        }

        try {
            $disk = Storage::disk('public');
            $source = @imagecreatefromstring($disk->get($publicPath));

            if (! $source) {
                return null;
            }

            $width = imagesx($source);
            $height = imagesy($source);

            if ($width <= $maxWidth) {
                imagedestroy($source);

                return null;
            }

            $newHeight = (int) round($height * ($maxWidth / $width));
            $target = imagecreatetruecolor($maxWidth, $newHeight);
            imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
            imagecopyresampled($target, $source, 0, 0, 0, 0, $maxWidth, $newHeight, $width, $height);

            ob_start();
            imagejpeg($target, null, 82);
            $data = (string) ob_get_clean();

            imagedestroy($source);
            imagedestroy($target);

            $thumbPath = 'media/thumbs/'.pathinfo($publicPath, PATHINFO_FILENAME).'.jpg';
            $disk->put($thumbPath, $data);

            return $thumbPath;
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}
