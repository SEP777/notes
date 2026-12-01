<!DOCTYPE html>
{{-- Maintenance page (update running). Self-contained on purpose: during an
     update the frontend build may be half-written, so no Vite assets. --}}
@php($appearance = request()->cookie('appearance') ?? 'system')
<html lang="de" @class(['dark' => $appearance === 'dark', 'light' => $appearance === 'light'])>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>Update läuft – Notes</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <style>
        :root {
            --bg: #fffbeb; --card: #ffffff; --text: #1c1917; --muted: #57534e;
            --track: #e7e5e4; --accent: #d97706; --border: #e7e5e4;
        }
        @media (prefers-color-scheme: dark) {
            :root:not(.light) {
                --bg: #09090b; --card: #18181b; --text: #fafaf9; --muted: #a8a29e;
                --track: #3f3f46; --accent: #f59e0b; --border: #27272a;
            }
        }
        :root.dark {
            --bg: #09090b; --card: #18181b; --text: #fafaf9; --muted: #a8a29e;
            --track: #3f3f46; --accent: #f59e0b; --border: #27272a;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; min-height: 100dvh; display: grid; place-items: center;
            padding: 16px; background: var(--bg); color: var(--text);
            font: 16px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }
        main {
            width: 100%; max-width: 26rem; padding: 24px; border-radius: 16px;
            background: var(--card); border: 1px solid var(--border);
        }
        h1 { margin: 0 0 8px; font-size: 1.25rem; }
        p { margin: 0 0 16px; color: var(--muted); }
        .bar { height: 10px; border-radius: 999px; background: var(--track); overflow: hidden; }
        .fill { height: 100%; width: 0; border-radius: 999px; background: var(--accent); transition: width .6s ease; }
        .bar.unknown .fill { width: 35%; animation: slide 1.4s ease-in-out infinite; }
        @keyframes slide { from { transform: translateX(-100%); } to { transform: translateX(300%); } }
        @media (prefers-reduced-motion: reduce) {
            .fill { transition: none; }
            .bar.unknown .fill { animation: none; width: 100%; opacity: .4; }
        }
        #step { margin: 10px 0 0; font-size: .9rem; min-height: 1.5em; }
    </style>
</head>
<body>
    <main>
        <h1>Notes wird gerade aktualisiert</h1>
        <p>Das dauert meist unter einer Minute. Deine Notizen bleiben erhalten – die Seite lädt danach von selbst neu.</p>
        <div id="bar" class="bar unknown" role="progressbar" aria-label="Fortschritt des Updates" aria-valuemin="0" aria-valuemax="100">
            <div id="fill" class="fill"></div>
        </div>
        <p id="step" aria-live="polite">Einen Moment …</p>
    </main>
    <script>
        (function () {
            var bar = document.getElementById('bar');
            var fill = document.getElementById('fill');
            var step = document.getElementById('step');

            function check() {
                fetch('/update-status', { headers: { Accept: 'application/json' }, cache: 'no-store' })
                    .then(function (res) { return res.ok ? res.json() : null; })
                    .then(function (data) {
                        if (!data) return;
                        if (!data.down) { location.reload(); return; }
                        if (!data.running) {
                            bar.classList.add('unknown');
                            bar.removeAttribute('aria-valuenow');
                            step.textContent = 'Wartungsarbeiten …';
                            return;
                        }
                        var percent = Math.min(100, Math.round(data.step / data.total * 100));
                        bar.classList.remove('unknown');
                        bar.setAttribute('aria-valuenow', String(percent));
                        fill.style.width = percent + '%';
                        step.textContent = 'Schritt ' + data.step + ' von ' + data.total + (data.label ? ': ' + data.label : '');
                    })
                    // During the update the server can briefly not answer at all.
                    .catch(function () {});
            }

            check();
            setInterval(check, 2000);
        })();
    </script>
</body>
</html>
