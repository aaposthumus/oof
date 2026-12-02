<?php

namespace App\Excavation\Stories;

use App\Models\HistoricMoment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Asks Claude (the Anthropic Messages API) for a title and a story for a
 * historic moment, from the facts in our database and the editor's notes
 * only (StoryFacts), and
 * saves them as an unverified draft with the model that wrote them.
 * Sensitive moments are never drafted. Configured in services.anthropic;
 * without ANTHROPIC_API_KEY it does nothing.
 */
class StoryDrafter
{
    public const MIN_WORDS = 60;

    public const MAX_WORDS = 90;

    /**
     * Models that take server-side refusal fallbacks: on a policy decline the
     * API runs the request again on a fallback model it picks.
     */
    private const FALLBACK_MODELS = ['claude-fable-5-2', 'claude-fable-5-1', 'claude-opus-5-5', 'claude-opus-5', 'claude-sonnet-5-5'];

    private const SYSTEM_PROMPT = <<<'PROMPT'
        You write short stories for OOF, a playful Formula 1 fan site that celebrates the odd, unlucky and remarkable moments of the sport's history. You get the facts of one historic moment as JSON from our race database, sometimes with notes from the editor. Write a title and a story about it.

        Voice:
        - Warm and playful, like a friendly presenter sharing a favourite bit of racing history. Fond of the sport and its people. Never mock, belittle or make fun of anyone, and do not joke about danger or harm.
        - Open with a hook, never with a date.
        - Skip numbers nobody cares about, such as race times to the thousandth or lap counts, unless they are the point of the moment.
        - End on a payoff: the most striking fact you have not used yet, often one from the editor's notes. That is the story's one clear takeaway.
        - Never label the takeaway: no "Remember this", "The lesson", "Bottom line", "The takeaway" or anything similar.
        - The closing sentence must not repeat or rephrase the opening hook.

        Facts:
        - State only what the given facts and the editor's notes show. editor_notes are facts supplied by the editor; you may use them. Do not add names, numbers, dates, places, records, causes or background from anywhere else, even when you know them. When something is not in the facts, leave it out.
        - other_findings are further facts about the same driver (or, without a driver, the same race) in this race. Use them when they add to the story.
        - "constructor" is the make of the car, not the team that entered it: drivers with the same constructor may have raced for different teams. Never call drivers teammates, and never mention teams or entrants beyond what the facts state explicitly.
        - "places_gained" is a net number, from grid to finish: it is not a count of overtakes, because positions are also gained when others retire. Never turn places gained into passes or overtakes ("passed nine cars"); say "climbed from tenth" or "gained nine places".
        - No quotes, real or invented.
        - Make no claims about what anyone thought, felt, hoped, feared or intended; describe only what happened.

        Form:
        - Write in English.
        - The story is 60 to 90 words. The title is short, at most 10 words.
        - No hashtags, emoji or Markdown.
        PROMPT;

    public static function isConfigured(): bool
    {
        return filled(config('services.anthropic.key'));
    }

    public static function model(): string
    {
        return (string) config('services.anthropic.model');
    }

    public static function wordCount(string $text): int
    {
        return count(preg_split('/\s+/u', trim($text), flags: PREG_SPLIT_NO_EMPTY));
    }

    /**
     * Draft and save a title and story for the moment.
     *
     * @throws StoryDraftingFailed
     */
    public function draft(HistoricMoment $moment): HistoricMoment
    {
        if (! self::isConfigured()) {
            throw new StoryDraftingFailed('Set ANTHROPIC_API_KEY in .env to draft stories with Claude.');
        }

        if ($moment->isSensitive()) {
            throw new StoryDraftingFailed('This moment is sensitive, so its story is not drafted by Claude. Write it by hand, with care.');
        }

        $message = $this->send(StoryFacts::for($moment));
        $draft = $this->parse($message);

        $moment->saveDraftedStory($draft['title'], $draft['story'], (string) ($message['model'] ?? self::model()));

        return $moment;
    }

    /**
     * @param  array<string, mixed>  $facts
     * @return array<string, mixed> The Message the API returned
     */
    private function send(array $facts): array
    {
        $model = self::model();
        $usesFallbacks = in_array($model, self::FALLBACK_MODELS, true);

        $body = [
            'model' => $model,
            'max_tokens' => 8000,
            'system' => self::SYSTEM_PROMPT,
            'messages' => [[
                'role' => 'user',
                'content' => "The facts of the moment:\n\n".json_encode($facts, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]],
            'output_config' => [
                'format' => [
                    'type' => 'json_schema',
                    'schema' => [
                        'type' => 'object',
                        'properties' => [
                            'title' => ['type' => 'string'],
                            'story' => ['type' => 'string'],
                        ],
                        'required' => ['title', 'story'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
        ];

        if ($usesFallbacks) {
            $body['fallbacks'] = 'default';
        }

        try {
            $response = Http::baseUrl(config('services.anthropic.base_url'))
                ->withHeaders(array_filter([
                    'x-api-key' => config('services.anthropic.key'),
                    'anthropic-version' => config('services.anthropic.version'),
                    'anthropic-beta' => $usesFallbacks ? 'server-side-fallback-2026-07-01' : null,
                ]))
                ->acceptJson()
                ->timeout(config('services.anthropic.timeout'))
                ->retry(2, 2000, fn (Throwable $exception) => $exception instanceof ConnectionException
                    || ($exception instanceof RequestException && ($exception->response->status() === 429 || $exception->response->serverError())), throw: false)
                ->post('messages', $body);
        } catch (ConnectionException) {
            throw new StoryDraftingFailed('Claude could not be reached. Try again in a moment.');
        }

        return $this->message($response);
    }

    /**
     * @return array<string, mixed>
     */
    private function message(Response $response): array
    {
        if ($response->failed()) {
            $reason = $response->json('error.message') ?? "HTTP {$response->status()}";

            throw new StoryDraftingFailed("Claude returned an error: {$reason}");
        }

        return $response->json();
    }

    /**
     * @param  array<string, mixed>  $message
     * @return array{title: string, story: string}
     */
    private function parse(array $message): array
    {
        match ($message['stop_reason'] ?? null) {
            'refusal' => throw new StoryDraftingFailed('Claude declined to write this story. Write it by hand.'),
            'max_tokens' => throw new StoryDraftingFailed('Claude ran out of room before finishing. Try again.'),
            default => null,
        };

        $text = collect($message['content'] ?? [])->where('type', 'text')->pluck('text')->implode('');
        $draft = json_decode($text, true);
        $title = trim((string) ($draft['title'] ?? ''));
        $story = trim((string) ($draft['story'] ?? ''));

        if (! is_array($draft) || $title === '' || $story === '') {
            throw new StoryDraftingFailed('Claude did not return a title and a story. Try again.');
        }

        return ['title' => mb_substr($title, 0, 255), 'story' => $story];
    }
}
