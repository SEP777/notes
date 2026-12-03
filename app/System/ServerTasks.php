<?php

namespace App\System;

use Illuminate\Support\Facades\File;

/**
 * App side of the server task runner. The web app can never run shell
 * commands itself: it only writes a request file, and the root-owned
 * runner (deploy/bin/notes-run-tasks) executes allow-listed jobs.
 */
class ServerTasks
{
    public const ALLOWED = ['update'];

    /** Number of "== …" lines a complete run of deploy/bin/notes-update logs. */
    public const UPDATE_STEPS = 12;

    public function __construct(private readonly string $dir) {}

    public function request(string $task, string $requestedBy): bool
    {
        if (! in_array($task, self::ALLOWED, true)) {
            throw new \InvalidArgumentException("Task {$task} is not allowed.");
        }

        if ($this->isPending($task) || ($this->status($task)['state'] ?? null) === 'running') {
            return false;
        }

        File::ensureDirectoryExists($this->dir.'/requests');
        File::put($this->dir."/requests/{$task}.request", (string) json_encode([
            'task' => $task,
            'requested_by' => $requestedBy,
            'requested_at' => now()->toIso8601String(),
        ]));

        return true;
    }

    public function isPending(string $task): bool
    {
        return File::exists($this->dir."/requests/{$task}.request");
    }

    /** @return array<string, mixed> */
    public function status(string $task): array
    {
        return $this->readJson($this->dir."/status/{$task}.json");
    }

    /** @return array<string, mixed> */
    public function version(): array
    {
        return $this->readJson($this->dir.'/status/version.json');
    }

    /**
     * Progress of a running update, read from the "== …" step lines that
     * deploy/bin/notes-update writes to its log. Only step names, no details.
     *
     * @return array{running: bool, step: int, total: int, label: string}
     */
    public function progress(): array
    {
        $running = ($this->status('update')['state'] ?? null) === 'running';
        preg_match_all('/^== (.+)$/m', $this->log('update', 500), $m);
        $steps = $running ? $m[1] : [];
        $label = (string) preg_replace('/ \d{4}-\d{2}-\d{2}T\S+$/', '', (string) end($steps));

        return [
            'running' => $running,
            'step' => count($steps),
            'total' => self::UPDATE_STEPS,
            'label' => $label,
        ];
    }

    public function log(string $task, int $lines = 150): string
    {
        $file = $this->dir."/status/{$task}.log";
        if (! File::exists($file)) {
            return '';
        }

        $content = explode("\n", rtrim((string) File::get($file)));

        return implode("\n", array_slice($content, -$lines));
    }

    /** @return array<string, mixed> */
    private function readJson(string $file): array
    {
        if (! File::exists($file)) {
            return [];
        }

        $data = json_decode((string) File::get($file), true);

        return is_array($data) ? $data : [];
    }
}
