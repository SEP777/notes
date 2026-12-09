<x-mail::message>
# Neu in Notes

{{ $name ? "Hallo {$name}," : 'Hallo,' }}

seit dem letzten Newsletter ist in Notes einiges dazugekommen:

@foreach ($items as $item)
**{{ $item['title'] }}**
{{ $item['text'] }}

@endforeach
@if ($adminItems !== [])
## Nur für Admins

@foreach ($adminItems as $item)
**{{ $item['title'] }}**
{{ $item['text'] }}

@endforeach
@endif
<x-mail::button :url="$appUrl">
Notes öffnen
</x-mail::button>

Wie alles genau funktioniert, steht in der Anleitung: {{ $helpUrl }}

Viele Grüße
{{ config('app.name') }}

@if ($unsubscribeUrl)
<x-slot:subcopy>
Du bekommst diese Mail, weil du ein Konto bei Notes hast. Keine Newsletter mehr? [Hier abbestellen]({{ $unsubscribeUrl }}) – oder unter Einstellungen → Profil.
</x-slot:subcopy>
@endif
</x-mail::message>
