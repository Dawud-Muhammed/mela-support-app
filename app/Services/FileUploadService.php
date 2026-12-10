<?php

namespace App\Services;

use App\Models\CaseAttachment;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response as HttpClientResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class FileUploadService
{
    private const BLOB_PATH_PREFIX = 'case-evidence/';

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

        if ($disk === 'local') {
            $path = $file->store('case-evidence/'.now()->format('Y/m'), 'local');

            if ($path === false) {
                throw new RuntimeException('The evidence file could not be stored.');
            }

            return [
                'storage_path' => $path,
                'original_name' => $originalName,
                'mime_type' => $mimeType,
                'media_kind' => $mediaKind,
                'size_bytes' => $sizeBytes,
            ];
        }

        if ($disk !== 'vercel-blob') {
            throw new RuntimeException('Case evidence storage is not configured.');
        }

        [$client, $storeId] = $this->blobClient();
        $path = self::BLOB_PATH_PREFIX.now()->format('Y/m').'/'.$file->hashName();

        $response = $client
            ->withHeaders([
                'x-api-version' => '13',
                'x-vercel-blob-store-id' => $storeId,
                'x-vercel-blob-access' => 'private',
                'x-add-random-suffix' => '0',
                'x-content-type' => $mimeType,
            ])
            ->withBody($file->get(), $mimeType)
            ->put('https://vercel.com/api/blob/?'.http_build_query(['pathname' => $path]));

        if (! $response->successful() || $response->json('pathname') !== $path) {
            throw new RuntimeException('The evidence file could not be saved to private blob storage.');
        }

        return [
            'storage_path' => $path,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'media_kind' => $mediaKind,
            'size_bytes' => $sizeBytes,
        ];
    }

    public function serveAttachment(CaseAttachment $attachment): Response
    {
        $path = $attachment->storage_path;
        $safeMime = in_array($attachment->mime_type, self::ALLOWED_INLINE_MIMES, true)
            ? $attachment->mime_type
            : 'application/octet-stream';

        $disposition = $safeMime === 'application/octet-stream' ? 'attachment' : 'inline';
        $safeFilename = preg_replace('/[^A-Za-z0-9._-]/', '_', $attachment->original_name) ?: 'evidence';

        if (! str_starts_with($path, self::BLOB_PATH_PREFIX) || Storage::disk('local')->exists($path)) {
            abort_unless(Storage::disk('local')->exists($path), 404);

            return response()->file(Storage::disk('local')->path($path), [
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

        [$client, $storeId] = $this->blobClient();

        return $client->get("https://{$storeId}.private.blob.vercel-storage.com/{$path}");
    }

    /** @return array{PendingRequest, string} */
    private function blobClient(): array
    {
        $token = config('case-evidence.blob_token');
        $storeId = Str::chopStart((string) config('case-evidence.blob_store_id'), 'store_');

        if (blank($token)) {
            $token = request()->header('x-vercel-oidc-token') ?: config('case-evidence.oidc_token');
        } elseif ($storeId === '' && Str::startsWith($token, 'vercel_blob_rw_')) {
            $storeId = explode('_', $token)[3] ?? $storeId;
        }

        if (blank($token) || ! preg_match('/\A[a-zA-Z0-9-]+\z/', $storeId)) {
            throw new RuntimeException('Vercel Blob credentials are not configured.');
        }

        return [Http::withToken($token)->withoutRedirecting()->connectTimeout(5)->timeout(20), $storeId];
    }
}
