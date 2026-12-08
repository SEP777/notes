<?php

namespace App\System;

use App\Addons\AddonStore;
use App\Addons\Manifest;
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

        return $this->write($task, $requestedBy);
    }

    /**
     * Install the store repository notes_addon_<key> into addons/<id> (git
     * clone), or remove addons/<id>, then run the normal update. Id and key
     * travel in the file name and are checked again by the root runner.
     */
    public function requestAddon(string $action, string $id, string $requestedBy, ?string $key = null): bool
    {
        $valid = preg_match(Manifest::ID, $id) && match ($action) {
            'install' => $key !== null && preg_match(AddonStore::KEY, $key),
            'uninstall' => $key === null,
            default => false,
        };
        if (! $valid) {
            throw new \InvalidArgumentException('Invalid addon task.');
        }

        return $this->write("addon-{$action}.{$id}".($key !== null ? ".{$key}" : ''), $requestedBy);
    }

    /**
     * Addon tasks waiting for the runner.
     *
     * @return list<array{action: string, id: string}>
     */
    public function pendingAddons(): array
    {
        $pending = [];
        foreach (glob($this->dir.'/requests/addon-*.request') ?: [] as $file) {
            if (preg_match('/^addon-(install|uninstall)\.([^.]+)(\.[^.]+)?\.request$/', basename($file), $m)) {
                $pending[] = ['action' => $m[1], 'id' => $m[2]];
            }
        }

        return $pending;
    }

    /** One server task at a time: anything requested or an update (also for addons) running. */
    public function busy(): bool
    {
        return (glob($this->dir.'/requests/*.request') ?: []) !== []
            || ($this->status('update')['state'] ?? null) === 'running';
    }

    private function write(string $name, string $requestedBy): bool
    {
        if ($this->busy()) {
            return false;
        }

        File::ensureDirectoryExists($this->dir.'/requests');
        File::put($this->dir."/requests/{$name}.request", (string) json_encode([
            'task' => $name,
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
