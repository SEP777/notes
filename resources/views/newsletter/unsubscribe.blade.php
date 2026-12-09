<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Newsletter abbestellen – {{ config('app.name') }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; font-family: system-ui, sans-serif; background: #fafaf9; color: #1c1917; }
        main { max-width: 26rem; margin: 1rem; padding: 2rem; border: 1px solid #e7e5e4; border-radius: 1rem; background: #fff; }
        h1 { font-size: 1.25rem; margin: 0 0 .75rem; }
        p { line-height: 1.5; color: #44403c; }
        button, a.button { display: inline-block; min-height: 44px; padding: .65rem 1.1rem; border: 0; border-radius: .6rem; background: #d97706; color: #fff; font-size: 1rem; text-decoration: none; cursor: pointer; }
        @media (prefers-color-scheme: dark) {
            body { background: #0c0a09; color: #fafaf9; }
            main { background: #1c1917; border-color: #292524; }
            p { color: #d6d3d1; }
        }
    </style>
</head>
<body>
<main>
    @if ($done)
        <h1>Abbestellt</h1>
        <p>Du bekommst den Update-Newsletter von Notes nicht mehr. Unter Einstellungen → Profil kannst du ihn jederzeit wieder einschalten.</p>
        <a class="button" href="{{ url('/') }}">Zu Notes</a>
    @else
        <h1>Newsletter abbestellen?</h1>
        <p>Du bekommst dann keine Mails mehr über neue Funktionen in Notes. Dein Konto und deine Notizen bleiben, wie sie sind.</p>
        <form method="post" action="{{ $action }}">
            @csrf
            <button type="submit">Abbestellen</button>
        </form>
    @endif
</main>
</body>
</html>
