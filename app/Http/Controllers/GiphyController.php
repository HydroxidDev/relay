<?php

namespace App\Http\Controllers;

use App\Services\GiphyService;
use Illuminate\Http\Request;

class GiphyController extends Controller
{
    // GET /giphy/search?q=cats
    // Returns a JSON array of GIF objects to the browser.
    // The GIPHY API key NEVER reaches the browser — it stays on the server.
    public function search(Request $request)
    {
        $request->validate([
            'q' => ['required', 'string', 'max:50'],
        ]);

        $giphy = new GiphyService();
        $results = $giphy->search($request->query('q'));

        return response()->json($results);
    }
}
