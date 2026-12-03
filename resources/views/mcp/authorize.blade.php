{{-- Notes: approval page for the Claude connector (Passport authorization view). --}}
<!DOCTYPE html>
<html lang="de" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <script nonce="{{ Vite::cspNonce() }}">
        (function () {
            const appearance = '{{ $appearance ?? "system" }}';
            if (appearance === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    <style>
        html { background-color: oklch(1 0 0); }
        html.dark { background-color: oklch(0.145 0 0); }
    </style>
    <title>Zugriff erlauben – {{ config('app.name', 'Notes') }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    @vite(['resources/css/app.css'])
</head>
<body class="bg-background font-sans text-foreground antialiased">
<main class="flex min-h-dvh items-center justify-center p-4">
    <div class="w-full max-w-md rounded-2xl border bg-card p-6 shadow-sm">
        <div class="mb-5 flex items-center justify-center gap-3">
            <img src="/favicon.svg" alt="" class="size-12 rounded-xl">
            <svg class="size-5 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M8 3 4 7l4 4M4 7h16M16 21l4-4-4-4M20 17H4"/></svg>
            @if ($client->logo_uri ?? null)
                <img src="{{ $client->logo_uri }}" alt="" class="size-12 rounded-xl object-contain">
            @else
                <span class="flex size-12 items-center justify-center rounded-xl bg-muted text-lg font-semibold">{{ mb_substr($client->name, 0, 1) }}</span>
            @endif
        </div>

        <h1 class="text-center font-display text-2xl font-semibold tracking-tight">
            „{{ $client->name }}“ Zugriff erlauben?
        </h1>
        <p class="mt-2 text-center text-sm text-muted-foreground">
            Die Anwendung möchte deine Notizen in Notes <strong class="text-foreground">lesen</strong>.
        </p>

        <ul class="mt-5 grid gap-2 rounded-xl border bg-muted/40 p-4 text-sm">
            <li class="flex gap-2"><span aria-hidden="true">✓</span> Ordner, Notizen und Pinwände durchsuchen und lesen</li>
            <li class="flex gap-2"><span aria-hidden="true">✓</span> In deiner geöffneten Notes-App etwas öffnen oder zeigen</li>
            @if ($user->claude_can_write)
                <li class="flex gap-2"><span aria-hidden="true">✓</span> Notizen und Ordner anlegen und ändern{{ $user->claude_can_delete ? ', auch löschen' : ' (nicht löschen)' }} – so hast du es unter „Claude verbinden“ eingestellt</li>
            @else
                <li class="flex gap-2"><span aria-hidden="true">✕</span> Nichts ändern, anlegen oder löschen – das kannst du später unter „Claude verbinden“ erlauben</li>
            @endif
            <li class="flex gap-2"><span aria-hidden="true">✕</span> Kein Zugriff auf Passwort oder Kontoeinstellungen</li>
        </ul>

        <div class="mt-4 rounded-xl border p-4 text-sm">
            <p class="text-muted-foreground">Angemeldet als</p>
            <p class="font-medium">{{ $user->name }} · {{ $user->email }}</p>
        </div>

        @php($redirectUri = request()->query('redirect_uri', $client->redirect_uris[0] ?? null))
        @if ($redirectUri)
            <p class="mt-3 text-center text-xs break-all text-muted-foreground">
                Danach geht es weiter zu {{ parse_url($redirectUri, PHP_URL_HOST) ?: $redirectUri }}
            </p>
        @endif

        <p class="mt-3 text-center text-xs text-muted-foreground">
            Du kannst den Zugriff jederzeit wieder entziehen: Einstellungen → Claude verbinden.
        </p>

        <div class="mt-6 grid grid-cols-2 gap-3">
            <form method="POST" action="{{ route('passport.authorizations.deny') }}">
                @csrf
                @method('DELETE')
                <input type="hidden" name="state" value="">
                <input type="hidden" name="client_id" value="{{ $client->id }}">
                <input type="hidden" name="auth_token" value="{{ $authToken }}">
                <button type="submit" class="h-12 w-full rounded-lg border bg-background font-medium hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">
                    Ablehnen
                </button>
            </form>
            <form method="POST" action="{{ route('passport.authorizations.approve') }}" id="approve">
                @csrf
                <input type="hidden" name="state" value="">
                <input type="hidden" name="client_id" value="{{ $client->id }}">
                <input type="hidden" name="auth_token" value="{{ $authToken }}">
                <button type="submit" class="h-12 w-full rounded-lg bg-amber-500 font-medium text-zinc-950 hover:bg-amber-400 focus-visible:ring-2 focus-visible:ring-amber-500/50 focus-visible:outline-none disabled:opacity-70">
                    Erlauben
                </button>
            </form>
        </div>
    </div>
</main>
<script nonce="{{ Vite::cspNonce() }}">
    document.getElementById('approve').addEventListener('submit', function (event) {
        const button = event.target.querySelector('button');
        button.disabled = true;
        button.textContent = 'Wird verbunden …';
    });
</script>
</body>
</html>
