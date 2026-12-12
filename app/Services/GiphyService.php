<?php

namespace App\Services;

/*
 * ╔══════════════════════════════════════════════════════╗
 * ║  CLASS: GiphyService                                 ║
 * ║  Purpose: Searches GIPHY for GIFs and returns URLs.  ║
 * ║           This is NOT an Eloquent model —            ║
 * ║           it's a simple service class.               ║
 * ║                                                      ║
 * ║  Why a separate class?                               ║
 * ║    Keeps the GIPHY API logic in one place.           ║
 * ║    The controller stays simple.                      ║
 * ║    The API key never reaches the browser.            ║
 * ║                                                      ║
 * ║  Properties:                                         ║
 * ║    apiKey  → read from .env via config()             ║
 * ║                                                      ║
 * ║  Methods:                                            ║
 * ║    search($query, $limit) → array of GIF URLs        ║
 * ╚══════════════════════════════════════════════════════╝
 *
 * UML:
 *   +-----------------------------+
 *   |       GiphyService          |
 *   +-----------------------------+
 *   | -apiKey: string             |
 *   +-----------------------------+
 *   | +__construct()              |
 *   | +search(query, limit): array|
 *   +-----------------------------+
 */

use Illuminate\Support\Facades\Http;

class GiphyService
{
    // The API key is stored in .env as GIPHY_API_KEY
    // We read it here, not in the controller, so it's in one place
    private string $apiKey;

    public function __construct()
    {
        $this->apiKey = config('services.giphy.key', '');
    }

    /**
     * Search GIPHY for GIFs matching the query.
     *
     * Returns an array like:
     * [
     *   ['url' => 'https://...gif', 'preview' => 'https://...gif'],
     *   ...
     * ]
     *
     * Returns an empty array if:
     *   - The API key is not configured
     *   - The API request fails
     *   - No results found
     */
    public function search(string $query, int $limit = 12): array
    {
        // Safety check: if no API key, return nothing
        if (empty($this->apiKey)) {
            return [];
        }

        // Make the HTTP request to GIPHY
        $response = Http::get('https://api.giphy.com/v1/gifs/search', [
            'api_key' => $this->apiKey,
            'q'       => $query,
            'limit'   => $limit,
            'rating'  => 'g',   // Safe for all audiences
        ]);

        // If the request failed, return nothing
        if ($response->failed()) {
            return [];
        }

        // Extract just the URLs we need from the response
        $gifs = $response->json('data', []);

        return array_map(function ($gif) {
            return [
                // Full-size GIF URL — used when the GIF is sent in chat
                'url'     => $gif['images']['fixed_height']['url'] ?? '',
                // Small preview — used in the search thumbnail grid
                'preview' => $gif['images']['fixed_height_small']['url']
                             ?? $gif['images']['fixed_height']['url']
                             ?? '',
            ];
        }, $gifs);
    }
}
