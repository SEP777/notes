<?php

use App\Http\Middleware\BlockInDemo;
use App\Mcp\Servers\NotesServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

/*
| Claude connector. OAuth discovery and dynamic client registration for
| MCP clients (only redirect URIs of Claude, see config/mcp.php), then the
| server itself behind Passport's api guard: every tool works on the notes
| of the signed-in account only; writing and deleting only when the user
| allowed it (WriteTool).
*/
Route::middleware('throttle:10,1,mcp-oauth')->group(function () {
    Mcp::oauthRoutes();
});

Mcp::web('/mcp', NotesServer::class)
    ->middleware(['auth:api', BlockInDemo::class, 'throttle:120,1,mcp'])
    ->name('mcp.notes');
