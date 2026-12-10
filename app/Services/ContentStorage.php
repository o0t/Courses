<?php

namespace App\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stores and serves lesson files and intro videos on the disk chosen by
 * STORAGE_TYPE_DATA (local private disk, or MinIO/S3).
 */
class ContentStorage
{
    /**
     * Where the demo seeders keep their sample lesson files.
     */
    private const SEED_DIRECTORY = 'images/Seeder';

    public function storeLessonFile(UploadedFile $file, int $courseId): string
    {
        return $file->store('courses/'.$courseId, ['disk' => $this->lessonDiskName()]);
    }

    public function storeIntroVideo(UploadedFile $file): string
    {
        return $file->store('introductory_video', ['disk' => $this->introDiskName()]);
    }

    public function deleteLessonFile(?string $path): void
    {
        if ($path) {
            $this->lessonDisk()->delete($path);
        }
    }

    public function deleteIntroVideo(?string $path): void
    {
        if ($path) {
            $this->introDisk()->delete($path);
        }
    }

    /**
     * Send a lesson file to the browser. Local files support range requests so
     * videos can be seeked; S3 files redirect to a short-lived signed URL.
     */
    public function lessonResponse(string $path): Response
    {
        return $this->respond($this->lessonDiskName(), $path);
    }

    public function introVideoResponse(string $path): Response
    {
        return $this->respond($this->introDiskName(), $path);
    }

    private function respond(string $diskName, string $path): Response
    {
        $disk = Storage::disk($diskName);

        if ($disk->exists($path)) {
            if (config("filesystems.disks.{$diskName}.driver") === 's3') {
                return redirect()->away($disk->temporaryUrl($path, now()->addMinutes(30)));
            }

            return response()->file($disk->path($path), ['Cache-Control' => 'private, max-age=3600']);
        }

        $seedFile = public_path(self::SEED_DIRECTORY.'/'.basename($path));

        if (is_file($seedFile)) {
            return response()->file($seedFile);
        }

        abort(404);
    }

    private function lessonDisk(): Filesystem
    {
        return Storage::disk($this->lessonDiskName());
    }

    private function introDisk(): Filesystem
    {
        return Storage::disk($this->introDiskName());
    }

    private function lessonDiskName(): string
    {
        return config('content.lesson_disk');
    }

    private function introDiskName(): string
    {
        return config('content.intro_disk');
    }
}
