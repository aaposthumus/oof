<?php

namespace App\Support\Headlines;

use App\Enums\HeadlineKind;
use App\Enums\HeadlineStatus;
use App\Models\RaceHeadline;
use App\Models\Round;
use App\Notifications\HeadlineLive;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Writes the headline and intro of a race's preview or outcome with Claude
 * (the Anthropic Messages API, configured in services.anthropic like the
 * story drafts), from HeadlineFacts only.
 *
 * A sensitive weekend is skipped without asking Claude. The text must pass
 * HeadlineCheck; when it does not, Claude tries again with the exact
 * reasons, up to three tries in all, and when the last fails too nothing
 * is published and the facts show. Every try, with its reasons, is logged
 * and kept on the record. A published headline sends a short
 * mail. The season's earlier published headlines go along, so Claude does
 * not repeat their jokes. A hand edit is never touched: a new generation only replaces the
 * generated text, and the edit keeps winning.
 */
class HeadlineWriter
{
    public const int ATTEMPTS = 3;

    /**
     * Models that take server-side refusal fallbacks (as in StoryDrafter).
     */
    private const array FALLBACK_MODELS = ['claude-fable-5-2', 'claude-fable-5-1', 'claude-opus-5-5', 'claude-opus-5', 'claude-sonnet-5-5'];

    public const string SYSTEM_PROMPT = <<<'PROMPT'
        You write the headline and the intro at the top of a race page on OOF, a playful Formula 1 fan site. On OOF, drivers collect paper stamps for the glorious, odd and unlucky moments of a race weekend, and everything is made of paper, tape, glue and scissors. You get the facts of one race weekend as JSON from our own stamp engine: either the preview of a weekend still to come, or the outcome of one that is over.

        The story:
        - Tell one story per race. For an outcome that is usually the stamp of the weekend and what happened to earn it, told with a wink.
        - Warm and cheeky. Laugh with the drivers, never at them: never mock or belittle anyone.
        - Wordplay on the stamp name is welcome in the headline. Paper or stamp puns only when they are the actual joke; never tack one onto the end of a sentence.
        - Naming the stamp is fine.
        - Mention the OOFscore lead only when it changed hands (lead_changed_hands_this_weekend is true, or lead_changed_hands_last_round in a preview). A lead that stays where it was is not news: leave it out.
        - Mention that a stamp was the first of the season only when that is the actual story, not as a routine add-on.
        - Always "he" for a driver.
        - British spelling.

        Facts:
        - Use only what the JSON says. Do not add results, news, quotes, records, teams, people or background from anywhere else, even when you know them.
        - Drivers appear by their nickname only. Never use a real name, even when you recognise the driver.
        - Never name a real team, not even when you know which team it is. A team stamp is told by the team's pun name (team_pun_name), the only team name you may use. Only when there is none, tell it through its drivers' nicknames (team_stamp_for_drivers).
        - Name only stamps that are in the JSON. A preview has no stamps: name none.
        - Every number, name and place you write must appear in the JSON.
        - No sweeping claims about the rest of the field ("nobody else", "everyone", "the whole grid", "all weekend") unless the facts literally say so.
        - Never imply a change or a continuation of the OOFscore lead ("takes the lead", "still leads", "stays top") that the facts do not give: say it only as lead_changed_hands_this_weekend (or lead_changed_hands_last_round) and leader_after_last_round (or leader_the_round_before) state it. When those are null, it is the first standings of the season: say neither.
        - "side" is the shelf of a stamp: glory stamps are honours, oof stamps are mishaps. The OOFscore counts oof stamps only.
        - first_time_this_season means nobody had earned that stamp yet this season.

        Form:
        - headline: short and punchy, at most 30 characters including spaces, sentence case, no exclamation mark, no full stop at the end.
        - intro: one or two sentences, at most 35 words in total, facts only, no exclamation marks.
        - Never write "stamp of the weekend" in the intro: the page already labels that stamp. Just tell its story.
        - No tier words (bronze, silver, gold, platinum) unless the tier is part of the joke.
        - At most one number in the intro. Never give a count of stamps or drivers.
        - No hashtags, emoji, quotation marks or Markdown.

        Earlier this season:
        - You may also get the headlines and intros already published this season. Do not reuse their jokes, phrasings or verbs: every race gets its own.
        - Start the intro differently from every earlier intro of the season: compare its opening words with theirs.
        PROMPT;

    public function __construct(
        private readonly HeadlineFacts $facts,
        private readonly HeadlineCheck $check,
    ) {}

    public static function isConfigured(): bool
    {
        return filled(config('services.anthropic.key'));
    }

    public static function model(): string
    {
        return (string) config('services.anthropic.model');
    }

    /**
     * Write (or write again) the headline of this kind for the round.
     *
     * @param  bool  $byHand  Asked for in the admin: also brings back a removed headline
     *
     * @throws HeadlineWritingFailed When Claude cannot be asked (no key, API error)
     */
    public function write(Round $round, HeadlineKind $kind, bool $byHand = false): RaceHeadline
    {
        $headline = RaceHeadline::query()->firstOrNew(['round_id' => $round->id, 'kind' => $kind]);

        if ($headline->status === HeadlineStatus::Removed && ! $byHand) {
            return $headline;
        }

        $input = $kind === HeadlineKind::Outcome ? $this->facts->outcome($round) : $this->facts->preview($round);
        $headline->fill(['facts' => $input->facts, 'fingerprint' => $input->fingerprint]);

        if (HeadlineFacts::isSensitive($round)) {
            Log::info('Headline skipped: sensitive weekend', $this->context($round, $kind));
            $headline->fill([
                'status' => $headline->isEdited() && $headline->status === HeadlineStatus::Published ? HeadlineStatus::Published : HeadlineStatus::Skipped,
                'problems' => ['The engine flags this weekend as sensitive: no headline is generated, the facts show.'],
                'tries' => null,
            ])->save();

            return $headline;
        }

        if (! self::isConfigured()) {
            throw new HeadlineWritingFailed('Set ANTHROPIC_API_KEY in .env to write headlines with Claude.');
        }

        $messages = [['role' => 'user', 'content' => $this->earlierThisSeason($round)."The facts of the race weekend:\n\n".json_encode($input->facts, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]];
        $problems = [];
        $tries = [];
        $draft = null;
        $model = self::model();

        for ($attempt = 1; $attempt <= self::ATTEMPTS; $attempt++) {
            $message = $this->send($messages);
            $model = (string) ($message['model'] ?? $model);
            $draft = $this->parse($message);

            $problems = $draft === null
                ? [match ($message['stop_reason'] ?? null) {
                    'refusal' => 'Claude declined to write it.',
                    'max_tokens' => 'Claude ran out of room before finishing.',
                    default => 'Claude did not return a headline and an intro.',
                }]
                : $this->check->problems($draft['headline'], $draft['intro'], $input);

            $tries[] = ['headline' => $draft['headline'] ?? null, 'intro' => $draft['intro'] ?? null, 'problems' => $problems];

            if ($problems !== []) {
                Log::info('Headline try rejected', [...$this->context($round, $kind), 'try' => $attempt, 'problems' => $problems, 'headline' => $draft['headline'] ?? null]);
            }

            if ($problems === [] || ($message['stop_reason'] ?? null) === 'refusal') {
                break;
            }

            $messages[] = ['role' => 'assistant', 'content' => $message['content'] ?? []];
            $messages[] = ['role' => 'user', 'content' => "That text did not pass our check:\n- ".implode("\n- ", $problems)."\n\nWrite a new headline and intro that fix this, use only the facts and keep to the limits."];
        }

        $headline->fill([
            'generated_headline' => $draft === null ? $headline->generated_headline : mb_substr($draft['headline'], 0, 255),
            'generated_intro' => $draft['intro'] ?? $headline->generated_intro,
            'model' => $model,
            'attempts' => count($tries),
            'tries' => $tries,
            'generated_at' => now(),
        ]);

        if ($problems !== []) {
            Log::warning('Headline not published: it failed the check', [...$this->context($round, $kind), 'problems' => $problems, 'headline' => $draft['headline'] ?? null, 'intro' => $draft['intro'] ?? null]);
            $headline->fill(['status' => $headline->isEdited() && $headline->status === HeadlineStatus::Published ? HeadlineStatus::Published : HeadlineStatus::Rejected, 'problems' => $problems])->save();

            return $headline;
        }

        $headline->fill(['status' => HeadlineStatus::Published, 'problems' => null, 'removed_at' => null, 'published_at' => now()])->save();
        Log::info('Headline published', [...$this->context($round, $kind), 'headline' => $headline->headline()]);

        if (! $headline->isEdited()) {
            $this->notify($headline);
        }

        return $headline;
    }

    /**
     * The headlines and intros already published this season, for the rounds
     * before this one, in round order: what not to repeat. Empty when there
     * are none.
     */
    private function earlierThisSeason(Round $round): string
    {
        $earlier = RaceHeadline::query()
            ->published()
            ->whereHas('round', fn ($query) => $query->where('season_id', $round->season_id)->where('round_number', '<', $round->round_number))
            ->with('round')
            ->get()
            ->sortBy(fn (RaceHeadline $headline): string => sprintf('%03d-%s', $headline->round->round_number, $headline->kind->value))
            ->filter(fn (RaceHeadline $headline): bool => filled($headline->headline()))
            ->map(fn (RaceHeadline $headline): string => "- Round {$headline->round->round_number} {$headline->kind->value}: {$headline->headline()}. {$headline->intro()}");

        return $earlier->isEmpty() ? '' : "Already published this season (do not reuse their jokes, phrasings or verbs):\n".$earlier->implode("\n")."\n\n";
    }

    /**
     * @param  list<array{role: string, content: mixed}>  $messages
     * @return array<string, mixed> The Message the API returned
     */
    private function send(array $messages): array
    {
        $model = self::model();
        $usesFallbacks = in_array($model, self::FALLBACK_MODELS, true);

        $body = [
            'model' => $model,
            'max_tokens' => 8000,
            'system' => self::SYSTEM_PROMPT,
            'messages' => $messages,
            'output_config' => [
                'format' => [
                    'type' => 'json_schema',
                    'schema' => [
                        'type' => 'object',
                        'properties' => [
                            'headline' => ['type' => 'string'],
                            'intro' => ['type' => 'string'],
                        ],
                        'required' => ['headline', 'intro'],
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
            throw new HeadlineWritingFailed('Claude could not be reached. Try again in a moment.');
        }

        if ($response->failed()) {
            throw new HeadlineWritingFailed('Claude returned an error: '.($response->json('error.message') ?? "HTTP {$response->status()}"));
        }

        Log::info('Headline request', ['model' => $response->json('model'), 'stop_reason' => $response->json('stop_reason'), 'usage' => $response->json('usage')]);

        return $response->json();
    }

    /**
     * @param  array<string, mixed>  $message
     * @return array{headline: string, intro: string}|null
     */
    private function parse(array $message): ?array
    {
        if (in_array($message['stop_reason'] ?? null, ['refusal', 'max_tokens'], true)) {
            return null;
        }

        $text = collect($message['content'] ?? [])->where('type', 'text')->pluck('text')->implode('');
        $draft = json_decode($text, true);
        $headline = trim((string) ($draft['headline'] ?? ''));
        $intro = trim((string) ($draft['intro'] ?? ''));

        return $headline === '' || $intro === '' ? null : ['headline' => $headline, 'intro' => $intro];
    }

    private function notify(RaceHeadline $headline): void
    {
        $to = HeadlineLive::recipient();

        if ($to === null) {
            Log::info('Headline live, no mail sent: set OOF_HEADLINES_NOTIFY_TO or OOF_CONTACT_TO', ['headline_id' => $headline->id]);

            return;
        }

        Notification::route('mail', $to)->notify(new HeadlineLive($headline));
        $headline->forceFill(['notified_at' => now()])->saveQuietly();
    }

    /**
     * @return array<string, mixed>
     */
    private function context(Round $round, HeadlineKind $kind): array
    {
        return ['round_id' => $round->id, 'season' => $round->season?->year, 'round' => $round->round_number, 'kind' => $kind->value];
    }
}
