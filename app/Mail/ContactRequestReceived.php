<?php

namespace App\Mail;

use App\Enums\ContactRequestType;
use App\Models\ContactRequest;
use Filament\Facades\Filament;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactRequestReceived extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public ContactRequest $contactRequest) {}

    public function envelope(): Envelope
    {
        $subject = match ($this->contactRequest->type) {
            ContactRequestType::Volunteer => 'Nuovo aspirante volontario: '.$this->contactRequest->name,
            ContactRequestType::AssociationSignup => 'Richiesta di iscrizione: '.$this->contactRequest->association_name,
            ContactRequestType::Contact => 'Nuovo messaggio da '.$this->contactRequest->name,
        };

        return new Envelope(
            subject: $subject,
            replyTo: [new Address($this->contactRequest->email, $this->contactRequest->name)],
        );
    }

    public function content(): Content
    {
        $association = $this->contactRequest->association;

        return new Content(
            markdown: 'mail.contact-request-received',
            with: [
                'request' => $this->contactRequest,
                'panelUrl' => $association
                    ? Filament::getPanel('associazione')->getUrl($association)
                    : url('admin'),
            ],
        );
    }
}
