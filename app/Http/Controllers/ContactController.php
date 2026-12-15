<?php

namespace App\Http\Controllers;

use App\Enums\ContactTopic;
use App\Http\Requests\ContactRequest;
use App\Mail\ContactMessage;
use App\Support\Turnstile;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * The contact page and its form. Nothing is stored: a message is emailed
 * to OOF_CONTACT_TO, then the page shows the after-sending state
 * (post/redirect/get, so a reload doesn't send twice).
 */
class ContactController extends Controller
{
    private const int MESSAGES_PER_HOUR = 5;

    public function show(Request $request, Turnstile $turnstile): View
    {
        return view('contact', [
            'sent' => (bool) $request->session()->get('contact_sent', false),
            'topics' => ContactTopic::cases(),
            'turnstileSiteKey' => $turnstile->siteKey(),
        ]);
    }

    public function store(ContactRequest $request): RedirectResponse
    {
        $rateLimitKey = 'contact-form:'.$request->ip();

        if (RateLimiter::tooManyAttempts($rateLimitKey, self::MESSAGES_PER_HOUR)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($rateLimitKey) / 60));

            return back()->withInput()->withErrors([
                'form' => "That's a lot of notes in one hour. Please try again in {$minutes} ".str('minute')->plural($minutes).'.',
            ]);
        }

        $message = new ContactMessage(
            topic: ContactTopic::from($request->validated('topic')),
            senderEmail: $request->validated('email'),
            body: $request->validated('message'),
            senderName: filled($request->validated('name')) ? $request->validated('name') : null,
        );

        $recipient = (string) config('oof.contact_to');

        if ($recipient === '') {
            Log::warning('Contact form message not sent: OOF_CONTACT_TO is empty.', ['topic' => $message->topic->value]);
        } else {
            try {
                Mail::to($recipient)->send($message);
            } catch (TransportExceptionInterface $exception) {
                Log::error('Contact form message could not be sent.', ['error' => $exception->getMessage()]);

                return back()->withInput()->withErrors([
                    'form' => "Your message didn't go out, sorry. Please try again in a few minutes.",
                ]);
            }
        }

        RateLimiter::hit($rateLimitKey, 3600);

        return redirect()->route('contact')->with('contact_sent', true);
    }
}
