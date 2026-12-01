<?php

namespace App\Http\Controllers\Notes;

use App\Http\Controllers\Controller;
use App\Support\LinkPreview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Title and description of a pasted link (see App\Support\LinkPreview). */
class LinkPreviewController extends Controller
{
    public function __invoke(Request $request, LinkPreview $preview): JsonResponse
    {
        $url = $request->validate([
            'url' => ['required', 'string', 'max:2048', 'url:http,https'],
        ])['url'];

        return response()->json($preview->fetch($url) ?? ['title' => null, 'description' => null]);
    }
}
