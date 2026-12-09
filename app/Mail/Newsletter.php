<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/** Update-Newsletter: neue Funktionen seit dem letzten Versand (App\Support\Changelog). */
class Newsletter extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  list<array{step: int, title: string, text: string, admin: bool}>  $items
     * @param  User|null  $user  Empfänger mit Konto (Abmelde-Link); null beim Testversand an fremde Adressen
     */
    public function __construct(public array $items, public ?User $user = null) {}

    public function envelope(): Envelope
    {
        $count = count($this->items);

        return new Envelope(subject: $count === 1 ? 'Neu in Notes: '.$this->items[0]['title'] : "Neu in Notes: {$count} neue Funktionen");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.newsletter', with: [
            'items' => array_values(array_filter($this->items, fn (array $item) => ! $item['admin'])),
            'adminItems' => array_values(array_filter($this->items, fn (array $item) => $item['admin'])),
            'name' => $this->user?->name,
            'appUrl' => url('/'),
            'helpUrl' => route('help.index'),
            // Without login and for good: one click in the mail must be enough.
            'unsubscribeUrl' => $this->user ? URL::signedRoute('newsletter.unsubscribe', ['user' => $this->user->id]) : null,
        ]);
    }
}
