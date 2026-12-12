<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class CloudinaryService
{
    private function credentials(): array
    {
        $cloudName = config('cloudinary.cloud_name');
        $apiKey = config('cloudinary.api_key');
        $apiSecret = config('cloudinary.api_secret');

        if (!$cloudName || !$apiKey || !$apiSecret) {
            throw new RuntimeException('Cloudinary credentials are missing.');
        }

        return [$cloudName, $apiKey, $apiSecret];
    }

    private function signature(array $parameters, string $apiSecret): string
    {
        ksort($parameters);

        $toSign = collect($parameters)
            ->map(fn ($value, $key) => $key . '=' . $value)
            ->implode('&');

        return sha1($toSign . $apiSecret);
    }

    public function upload(
        UploadedFile $file,
        string $folder,
        string $resourceType = 'image'
    ): array {
        [$cloudName, $apiKey, $apiSecret] = $this->credentials();

        if (!$file->isValid()) {
            throw new RuntimeException('Invalid uploaded file.');
        }

        $timestamp = time();

        $parameters = [
            'folder' => $folder,
            'timestamp' => $timestamp,
        ];

        $response = Http::asMultipart()
            ->attach(
                'file',
                file_get_contents($file->getRealPath()),
                $file->getClientOriginalName(),
                ['Content-Type' => $file->getMimeType()]
            )
            ->post(
                "https://api.cloudinary.com/v1_1/{$cloudName}/{$resourceType}/upload",
                [
                    'api_key' => $apiKey,
                    'timestamp' => $timestamp,
                    'folder' => $folder,
                    'signature' => $this->signature(
                        $parameters,
                        $apiSecret
                    ),
                ]
            );

        if (!$response->successful()) {
            throw new RuntimeException(
                'Cloudinary upload failed: ' .
                $response->json('error.message', 'Unknown error')
            );
        }

        $url = $response->json('secure_url');

        if (!$url) {
            throw new RuntimeException('Cloudinary did not return a file URL.');
        }

        return [
            'url' => $url,
            'public_id' => $response->json('public_id'),
        ];
    }

    public function delete(
        ?string $publicId,
        string $resourceType = 'image'
    ): void {
        if (!$publicId) {
            return;
        }

        [$cloudName, $apiKey, $apiSecret] = $this->credentials();

        $timestamp = time();

        $parameters = [
            'public_id' => $publicId,
            'timestamp' => $timestamp,
        ];

        $response = Http::asForm()->post(
            "https://api.cloudinary.com/v1_1/{$cloudName}/{$resourceType}/destroy",
            [
                'public_id' => $publicId,
                'api_key' => $apiKey,
                'timestamp' => $timestamp,
                'signature' => $this->signature(
                    $parameters,
                    $apiSecret
                ),
            ]
        );

        if (!$response->successful()) {
            throw new RuntimeException('Cloudinary file deletion failed.');
        }
    }
}
