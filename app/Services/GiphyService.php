<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GiphyService
{
    private string $apiKey;

    public function __construct()
    {
        $this->apiKey = config('services.giphy.key', '');
    }

    public function isAvailable(): bool
    {
        return !empty($this->apiKey);
    }

    // Search GIPHY and return an array of ['url' => ..., 'preview' => ...] objects.
    // Returns [] if the key is missing or the request fails.
    public function search(string $query, int $limit = 12): array
    {
        if (!$this->isAvailable()) {
            return [];
        }

        $response = Http::get('https://api.giphy.com/v1/gifs/search', [
            'api_key' => $this->apiKey,
            'q'       => $query,
            'limit'   => $limit,
            'rating'  => 'g',
        ]);

        if ($response->failed()) {
            return [];
        }

        return array_map(fn($gif) => [
            'url'     => $gif['images']['fixed_height']['url'] ?? '',
            'preview' => $gif['images']['fixed_height_small']['url'] ?? $gif['images']['fixed_height']['url'] ?? '',
        ], $response->json('data', []));
    }
}
