<?php

namespace App\Http\Controllers;

use App\Actions\Remote\ParseVoiceCommand;
use App\Actions\Remote\PerformVoiceAction;
use App\Actions\Remote\RemoteControl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Remote control of the open app windows: they poll for commands (sent by
 * Claude), and they send spoken commands here to have them understood.
 */
class RemoteController extends Controller
{
    public function poll(Request $request, RemoteControl $remote): JsonResponse
    {
        $data = $request->validate([
            'after' => ['nullable', 'integer', 'min:0'],
            // Random id the window keeps in localStorage, and what kind of device it is (Meilenstein 10).
            'device' => ['nullable', 'string', 'regex:/^[A-Za-z0-9-]{8,40}$/'],
            'kind' => ['nullable', 'string', Rule::in(array_keys(RemoteControl::DEVICES))],
            'browser' => ['nullable', 'string', Rule::in(array_keys(RemoteControl::BROWSERS))],
        ]);
        $browser = $data['browser'] ?? null;
        $window = isset($data['device'], $data['kind'])
            ? ['id' => $data['device'], 'kind' => $data['kind'], 'browser' => $browser, 'label' => RemoteControl::labelFor($request->userAgent(), $browser)]
            : null;

        return response()->json($remote->poll(
            $request->user(),
            isset($data['after']) ? (int) $data['after'] : null,
            $window,
        ));
    }

    public function voice(Request $request, ParseVoiceCommand $parser): JsonResponse
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:2000'],
            'context.folder_id' => ['nullable', 'integer'],
            'context.note_id' => ['nullable', 'integer'],
            'context.last_type' => ['nullable', 'string', 'in:note,folder,board'],
            'context.last_id' => ['nullable', 'integer'],
        ], [], ['text' => 'Befehl']);

        return response()->json($parser->handle($request->user(), $data['text'], [
            'folder_id' => $data['context']['folder_id'] ?? null,
            'note_id' => $data['context']['note_id'] ?? null,
            'last_type' => $data['context']['last_type'] ?? null,
            'last_id' => $data['context']['last_id'] ?? null,
        ]));
    }

    /** Carries out a change from a voice command (create, delete, rename, move). */
    public function perform(Request $request, PerformVoiceAction $action): JsonResponse
    {
        return response()->json($action->handle($request->user(), (array) $request->input('perform', [])));
    }
}
