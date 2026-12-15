<?php

namespace App\Mail;

use App\Enums\ContactTopic;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * A contact form message, emailed as plain text to OOF_CONTACT_TO with the
 * sender as reply-to.
 */
class ContactMessage extends Mailable
{
    public function __construct(
        public ContactTopic $topic,
        public string $senderEmail,
        public string $body,
        public ?string $senderName = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->senderEmail, $this->senderName)],
            subject: 'OOF contact: '.$this->topic->label(),
        );
    }

    public function content(): Content
    {
        return new Content(text: 'mail.contact-message');
    }
}
