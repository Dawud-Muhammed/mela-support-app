<?php

namespace App\Services;

use App\Models\CaseAttachment;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response as HttpClientResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class FileUploadService
{
    private const BLOB_PATH_PREFIX = 'case-evidence/';

    private const BLOB_API_URL = 'https://vercel.com/api/blob';

    private const ALLOWED_INLINE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'video/mp4',
        'video/webm',
        'video/quicktime',
    ];

    /**
     * @return array{storage_path: string, original_name: string, mime_type: string, media_kind: string, size_bytes: int}
     */
    public function storeCaseAttachment(UploadedFile $file): array
    {
        $mimeType = $file->getMimeType() ?? $file->getClientMimeType() ?? 'application/octet-stream';
        $mediaKind = str_starts_with($mimeType, 'video/') ? 'video' : 'image';
        $sizeBytes = (int) ($file->getSize() ?: 0);
        $originalName = Str::limit(basename($file->getClientOriginalName() ?: 'attachment'), 180, '');

        $disk = config('case-evidence.disk', 'local');

        if (! in_array($disk, ['local', 'vercel-blob'], true)) {
            throw new RuntimeException('Case evidence storage is not configured.');
        }

        $directory = self::BLOB_PATH_PREFIX.now()->format('Y/m');
        $filename = Str::random(40);
        if ($extension = $file->guessExtension()) {
            $filename .= '.'.$extension;
        }
        $path = $directory.'/'.$filename;

        try {
            if ($disk === 'local') {
                if ($file->storeAs($directory, $filename, 'local') === false) {
                    throw new RuntimeException('The evidence file could not be stored.');
                }
            } else {
                $this->storeBlob($path, $file, $mimeType);
            }
        } catch (Throwable $exception) {
            // Storage may have received the file before a timeout or failed response.
            $this->discardCaseAttachments([['storage_path' => $path]]);
            throw $exception;
        }

        return [
            'storage_path' => $path,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'media_kind' => $mediaKind,
            'size_bytes' => $sizeBytes,
        ];
    }

    /**
     * @param  array<UploadedFile>  $uploads
     * @return list<array{storage_path: string, original_name: string, mime_type: string, media_kind: string, size_bytes: int}>
     */
    public function storeCaseAttachments(array $uploads): array
    {
        $attachments = [];

        try {
            foreach ($uploads as $upload) {
                $attachments[] = $this->storeCaseAttachment($upload);
            }
        } catch (Throwable $exception) {
            $this->discardCaseAttachments($attachments);
            throw $exception;
        }

        return $attachments;
    }

    /** @param array<array{storage_path: string}> $attachments */
    public function discardCaseAttachments(array $attachments): void
    {
        foreach ($attachments as $attachment) {
            try {
                $this->deleteCaseAttachment($attachment);
            } catch (Throwable $exception) {
                Log::warning('Uncommitted case evidence could not be removed.', [
                    'storage_path' => $attachment['storage_path'],
                    'exception_type' => $exception::class,
                ]);
            }
        }
    }

    /** @param array{storage_path: string} $attachment */
    public function deleteCaseAttachment(array $attachment): void
    {
        $path = $attachment['storage_path'];
        if (! str_starts_with($path, self::BLOB_PATH_PREFIX)) {
            throw new RuntimeException('Invalid case evidence path.');
        }

        $disk = config('case-evidence.disk', 'local');

        if ($disk === 'local') {
            if (! Storage::disk('local')->delete($path)) {
                throw new RuntimeException('The evidence file could not be removed.');
            }

            return;
        }

        if ($disk !== 'vercel-blob') {
            throw new RuntimeException('Case evidence storage is not configured.');
        }

        $response = $this->blobApiClient()->post(self::BLOB_API_URL.'/delete', ['urls' => [$path]]);
        if (! $response->successful()) {
            throw new RuntimeException('The evidence file could not be removed from private blob storage.');
        }
    }

    public function serveAttachment(CaseAttachment $attachment): Response
    {
        $path = $attachment->storage_path;
        $safeMime = in_array($attachment->mime_type, self::ALLOWED_INLINE_MIMES, true)
            ? $attachment->mime_type
            : 'application/octet-stream';

        $disposition = $safeMime === 'application/octet-stream' ? 'attachment' : 'inline';
        $safeFilename = preg_replace('/[^A-Za-z0-9._-]/', '_', $attachment->original_name) ?: 'evidence';

        $local = Storage::disk('local');
        if ($local->exists($path)) {
            return response()->file($local->path($path), [
                'Content-Type' => $safeMime,
                'Content-Disposition' => "{$disposition}; filename=\"{$safeFilename}\"",
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $blob = $this->readBlob($path);
        abort_if($blob->notFound(), 404);
        abort_unless($blob->successful(), 502);

        $blobMime = $blob->header('Content-Type') ?: $safeMime;
        if (! in_array($blobMime, self::ALLOWED_INLINE_MIMES, true)) {
            $blobMime = 'application/octet-stream';
        }

        return response($blob->body(), 200, [
            'Content-Type' => $blobMime,
            'Content-Disposition' => "{$disposition}; filename=\"{$safeFilename}\"",
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function readBlob(string $path): HttpClientResponse
    {
        abort_unless(str_starts_with($path, self::BLOB_PATH_PREFIX), 404);

        $connection = $this->blobClient();
        abort_if($connection === null, config('case-evidence.disk') === 'vercel-blob' ? 502 : 404);

        [$client, $storeId] = $connection;

        return $client->get("https://{$storeId}.private.blob.vercel-storage.com/{$path}");
    }

    private function storeBlob(string $path, UploadedFile $file, string $mimeType): void
    {
        $response = $this->blobApiClient()
            ->withHeaders([
                'x-vercel-blob-access' => 'private',
                'x-add-random-suffix' => '0',
                'x-content-type' => $mimeType,
            ])
            ->withBody($file->get(), $mimeType)
            ->put(self::BLOB_API_URL.'/?'.http_build_query(['pathname' => $path]));

        if (! $response->successful() || $response->json('pathname') !== $path) {
            throw new RuntimeException('The evidence file could not be saved to private blob storage.');
        }
    }

    private function blobApiClient(): PendingRequest
    {
        [$client, $storeId] = $this->blobClient()
            ?? throw new RuntimeException('Vercel Blob credentials are not configured.');

        return $client->withHeaders([
            'x-api-version' => '13',
            'x-vercel-blob-store-id' => $storeId,
        ]);
    }

    /** @return array{PendingRequest, string}|null */
    private function blobClient(): ?array
    {
        $token = config('case-evidence.blob_token');
        $storeId = Str::chopStart((string) config('case-evidence.blob_store_id'), 'store_');

        if (blank($token)) {
            $token = request()->header('x-vercel-oidc-token') ?: config('case-evidence.oidc_token');
        } elseif ($storeId === '' && Str::startsWith($token, 'vercel_blob_rw_')) {
            $storeId = explode('_', $token)[3] ?? $storeId;
        }

        if (blank($token) || ! preg_match('/\A[a-zA-Z0-9-]+\z/', $storeId)) {
            return null;
        }

        return [Http::withToken($token)->withoutRedirecting()->connectTimeout(5)->timeout(20), $storeId];
    }
}
