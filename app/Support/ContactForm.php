<?php

namespace App\Support;

use App\Enums\ContactTopic;
use Illuminate\Http\Request;

/**
 * What the contact form needs to render (contact.content), on the contact
 * page and in the holding page's popup.
 */
class ContactForm
{
    public function __construct(private readonly Turnstile $turnstile) {}

    /**
     * @return array{sent: bool, topics: list<ContactTopic>, turnstileSiteKey: string}
     */
    public function data(Request $request): array
    {
        return [
            'sent' => (bool) $request->session()->get('contact_sent', false),
            'topics' => ContactTopic::cases(),
            'turnstileSiteKey' => $this->turnstile->siteKey(),
        ];
    }
}
