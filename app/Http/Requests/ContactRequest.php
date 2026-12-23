<?php

namespace App\Http\Requests;

use App\Enums\ContactTopic;
use App\Rules\ValidTurnstileToken;
use App\Support\Turnstile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A message sent through the contact form.
 */
class ContactRequest extends FormRequest
{
    /**
     * Errors go back to the form's own address, also when it was sent from
     * the popup on the holding page.
     *
     * @var string
     */
    protected $redirectRoute = 'contact';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:254'],
            'topic' => ['required', Rule::enum(ContactTopic::class)],
            'message' => ['required', 'string', 'max:5000'],
            'name' => ['nullable', 'string', 'max:100'],
            'cf-turnstile-response' => ['bail', 'required', new ValidTurnstileToken(app(Turnstile::class), $this->ip())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Please fill in your email address, so we can reply.',
            'email.email' => 'That doesn\'t look like an email address.',
            'email.max' => 'That email address is too long.',
            'topic.required' => 'Please choose a topic.',
            'topic.enum' => 'Please choose one of the topics.',
            'message.required' => 'Please write a message.',
            'message.max' => 'Please keep your message under 5,000 characters.',
            'name.max' => 'Please keep your name under 100 characters.',
            'cf-turnstile-response.required' => 'Please wait for the check that you\'re a person, then send again.',
        ];
    }
}
