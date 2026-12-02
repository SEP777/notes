<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Mcp\NotesKnowledge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;

/**
 * "Claude verbinden": connector address, setup steps and the apps that
 * currently hold access to the notes (Passport tokens), with a way out.
 */
class ConnectorController extends Controller
{
    public function show(Request $request): Response
    {
        /** @var Collection<int, Token> $tokens */
        $tokens = $request->user()->tokens()
            ->with('client')
            ->where('revoked', false)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now())
                ->orWhereIn('id', RefreshToken::query()->select('access_token_id')->where('revoked', false)->where('expires_at', '>', now())))
            ->get();

        $apps = $tokens->groupBy('client_id')->map(fn ($group, $clientId) => [
            'id' => (string) $clientId,
            'name' => $group->first()?->client->name ?? 'Unbekannte Anwendung',
            'connected_at' => $group->min('created_at')?->toIso8601String(),
            'last_used_at' => $group->max('updated_at')?->toIso8601String(),
        ])->values();

        // Made on the first request of a connected Claude (see NotesServer).
        $user = $request->user();
        $claudeFolder = $user->claude_folder_id !== null
            ? $user->folders()->find($user->claude_folder_id)
            : null;

        return Inertia::render('settings/Connector', [
            'claudeFolder' => $claudeFolder === null ? null : [
                'id' => $claudeFolder->id,
                'path' => (new NotesKnowledge($user))->path($claudeFolder->id),
            ],
            'mcpUrl' => url('/mcp'),
            'apps' => $apps,
            'permissions' => [
                'write' => (bool) $request->user()->claude_can_write,
                'delete' => (bool) $request->user()->claude_can_delete,
            ],
        ]);
    }

    /** What Claude may change: writing, and deleting on top of that. */
    public function permissions(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'write' => ['required', 'boolean'],
            'delete' => ['required', 'boolean'],
        ]);
        $write = (bool) $data['write'];

        $request->user()->forceFill([
            'claude_can_write' => $write,
            'claude_can_delete' => $write && (bool) $data['delete'],
        ])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rechte für Claude gespeichert.']);

        return to_route('connector.show');
    }

    public function destroy(Request $request, string $client): RedirectResponse
    {
        DB::transaction(function () use ($request, $client) {
            $ids = $request->user()->tokens()->where('client_id', $client)->pluck('id');
            Token::query()->whereIn('id', $ids)->update(['revoked' => true]);
            RefreshToken::query()->whereIn('access_token_id', $ids)->update(['revoked' => true]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Verbindung getrennt. Die Anwendung hat keinen Zugriff mehr.']);

        return to_route('connector.show');
    }
}
