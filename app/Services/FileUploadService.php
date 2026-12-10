<?php

namespace App\Services;

use App\Models\Ticket;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class FileUploadService
{
    private const BLOB_PATH_PREFIX = 'ticket-evidence/';

    public function UploadEvidence(?UploadedFile $file): ?string
    {
        return $this->store($file, 'evidence');
    }

    public function UploadResolutionEvidence(?UploadedFile $file): ?string
    {
        return $this->store($file, 'evidence/resolutions');
    }

    public function url(string $path, Ticket $ticket, string $kind): string
    {
        if (! str_starts_with($path, self::BLOB_PATH_PREFIX)) {
            return asset('storage/'.$path);
        }

        return route('tickets.evidence', ['ticket' => $ticket, 'kind' => $kind]);
    }

    public function readBlob(string $path): Response
    {
        abort_unless(str_starts_with($path, self::BLOB_PATH_PREFIX), 404);

        [$client, $storeId] = $this->blobClient();

        return $client->get("https://{$storeId}.private.blob.vercel-storage.com/{$path}");
    }

    private function store(?UploadedFile $file, string $directory): ?string
    {
        if ($file === null) {
            return null;
        }

        if (config('ticket-evidence.disk') === 'public') {
            $path = $file->store($directory, 'public');

            if ($path === false) {
                throw new RuntimeException('The ticket evidence could not be saved.');
            }

            return $path;
        }

        if (config('ticket-evidence.disk') !== 'vercel-blob') {
            throw new RuntimeException('The ticket evidence storage is not configured.');
        }

        [$client, $storeId] = $this->blobClient();
        $path = self::BLOB_PATH_PREFIX.$directory.'/'.$file->hashName();
        $contentType = $file->getMimeType() ?? 'application/octet-stream';
        $response = $client
            ->withHeaders([
                'x-api-version' => '13',
                'x-vercel-blob-store-id' => $storeId,
                'x-vercel-blob-access' => 'private',
                'x-add-random-suffix' => '0',
                'x-content-type' => $contentType,
            ])
            ->withBody($file->get(), $contentType)
            ->put('https://vercel.com/api/blob/?'.http_build_query(['pathname' => $path]));

        if (! $response->successful() || $response->json('pathname') !== $path) {
            throw new RuntimeException('The ticket evidence could not be saved to Vercel Blob.');
        }

        return $path;
    }

    /** @return array{PendingRequest, string} */
    private function blobClient(): array
    {
        $token = config('ticket-evidence.blob_token');
        $storeId = Str::chopStart((string) config('ticket-evidence.blob_store_id'), 'store_');

        if (blank($token)) {
            $token = request()->header('x-vercel-oidc-token') ?: config('ticket-evidence.oidc_token');
        } elseif ($storeId === '' && Str::startsWith($token, 'vercel_blob_rw_')) {
            $storeId = explode('_', $token)[3] ?? $storeId;
        }

        if (blank($token) || ! preg_match('/\A[a-zA-Z0-9-]+\z/', $storeId)) {
            throw new RuntimeException('Vercel Blob credentials are not configured.');
        }

        return [Http::withToken($token)->withoutRedirecting()->connectTimeout(5)->timeout(20), $storeId];
    }
}
