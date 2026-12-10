<?php

namespace App\Support;

use App\Models\Message;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * The writing assistant inside the mail. The install's admin picks a provider and
 * pastes a key in Settings → AI: OpenAI, Anthropic, xAI, OpenRouter (the owner's own
 * key) or ORYKSA (an ORYKSA account, billed per interaction). Mailboxes then get
 * write / reply / improve / translate / summarize in the composer and the reader.
 */
class Assistant
{
    public const TASKS = ['write', 'reply', 'forward', 'improve', 'translate', 'summarize', 'signature'];

    /** Tasks that only ORYKSA delivers (its showcase). */
    public const ORYKSA_ONLY = ['signature'];

    /** key => [name, chat endpoint (null = special), default model, where to get a key] */
    public const PROVIDERS = [
        'openai' => ['name' => 'OpenAI', 'url' => 'https://api.openai.com/v1/chat/completions', 'model' => 'gpt-4o-mini', 'keys' => 'https://platform.openai.com/api-keys'],
        'anthropic' => ['name' => 'Anthropic (Claude)', 'url' => 'https://api.anthropic.com/v1/messages', 'model' => 'claude-haiku-5-5', 'keys' => 'https://console.anthropic.com/settings/keys'],
        'xai' => ['name' => 'xAI (Grok)', 'url' => 'https://api.x.ai/v1/chat/completions', 'model' => 'grok-3-mini', 'keys' => 'https://console.x.ai/'],
        'openrouter' => ['name' => 'OpenRouter', 'url' => 'https://openrouter.ai/api/v1/chat/completions', 'model' => 'openai/gpt-4o-mini', 'keys' => 'https://openrouter.ai/settings/keys'],
        'oryksa' => ['name' => 'ORYKSA', 'url' => null, 'model' => '', 'keys' => null],
    ];

    public static function provider(): string
    {
        $p = (string) Setting::get('ai_provider');

        return isset(self::PROVIDERS[$p]) ? $p : '';
    }

    public static function configured(): bool
    {
        return self::provider() !== '' && (string) Setting::get('ai_key') !== '';
    }

    public static function model(): string
    {
        $p = self::provider();

        return (string) (Setting::get('ai_model') ?: (self::PROVIDERS[$p]['model'] ?? ''));
    }

    /**
     * @param  array{instruction?: string, draft?: string, target_lang?: string, message?: Message|null}  $input
     * @return array{text: string, usage: array}
     */
    public static function run(string $task, array $input, string $locale): array
    {
        if (! in_array($task, self::TASKS, true)) {
            throw new RuntimeException('ai_bad_task');
        }
        if (! self::configured()) {
            throw new RuntimeException('ai_unconfigured');
        }
        $context = self::context($input['message'] ?? null);
        $provider = self::provider();
        if (in_array($task, self::ORYKSA_ONLY, true) && $provider !== 'oryksa') {
            throw new RuntimeException('ai_oryksa_only');
        }
        $key = (string) Setting::get('ai_key');

        if ($provider === 'oryksa') {
            return self::oryksa($key, $task, $input, $context, $locale);
        }

        [$system, $user] = self::prompt($task, $input, $context, $locale);
        $text = $provider === 'anthropic'
            ? self::anthropic($key, $system, $user)
            : self::openAiCompatible(self::endpoint($provider), $key, $system, $user, $provider);

        return ['text' => trim($text), 'usage' => ['provider' => $provider, 'model' => self::model()]];
    }

    public static function endpoint(string $provider): string
    {
        return (string) (config('ai.endpoints.'.$provider) ?: self::PROVIDERS[$provider]['url']);
    }

    /**
     * Translation through the assistant (Settings → Translation → "Translate with the assistant").
     * All pieces go in one call with numbered markers; the answer is split back on them.
     *
     * @param  string[]  $segments
     * @return string[]
     */
    public static function translateSegments(array $segments, string $from, string $to, string $locale): array
    {
        $joined = '';
        foreach (array_values($segments) as $i => $text) {
            $joined .= "\n[[".($i + 1)."]]\n".$text;
        }
        $language = Locales::ALL[$to][0] ?? $to;
        $out = self::run('translate', [
            'draft' => $joined,
            'target_lang' => $language,
            'instruction' => 'The text is split in numbered parts marked [[1]], [[2]]…; keep every marker exactly, in the same order, and translate the text of each part.',
        ], $locale)['text'];
        $parts = preg_split('/\s*\[\[(\d+)\]\]\s*/', $out, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];
        $byNumber = [];
        for ($k = 0; $k + 1 < count($parts); $k += 2) {
            $byNumber[(int) $parts[$k]] = trim($parts[$k + 1]);
        }
        $result = [];
        foreach (array_values($segments) as $i => $text) {
            if (! isset($byNumber[$i + 1])) {
                throw new RuntimeException('translate_failed:ai_markers');
            }
            $result[$i] = $byNumber[$i + 1];
        }

        return $result;
    }

    /** @return array{subject: ?string, from: ?string, body: ?string} */
    private static function context(?Message $message): array
    {
        if (! $message) {
            return ['subject' => null, 'from' => null, 'body' => null];
        }
        $body = (string) ($message->text_body ?: strip_tags((string) $message->html_body));
        $body = preg_replace('/\n{3,}/', "\n\n", trim($body)) ?? '';

        return [
            'subject' => $message->subject,
            'from' => trim(($message->from_name ? $message->from_name.' ' : '').'<'.$message->from_email.'>'),
            'body' => mb_substr($body, 0, 6000),
        ];
    }

    /** @return array{0: string, 1: string} system and user prompts */
    private static function prompt(string $task, array $input, array $context, string $locale): array
    {
        $language = Locales::ALL[$locale][0] ?? 'English';
        $system = "You are the writing assistant inside a webmail. Answer with the email text only: no preamble, no explanations, no subject line, no markdown fences. Keep the user's language unless asked to translate; the interface language is {$language}. Write naturally, concise, ready to send.";
        $instruction = trim((string) ($input['instruction'] ?? ''));
        $draft = trim((string) ($input['draft'] ?? ''));
        $original = $context['body'] ? "Original message from {$context['from']}, subject \"{$context['subject']}\":\n\"\"\"\n{$context['body']}\n\"\"\"" : '';

        $user = match ($task) {
            'write' => "Write an email.".($instruction !== '' ? " Instructions: {$instruction}" : '').($draft !== '' ? "\nNotes or a rough draft to base it on:\n{$draft}" : ''),
            'reply' => "Write a reply to the message below.".($instruction !== '' ? " Instructions: {$instruction}" : ' Be helpful and to the point.').($draft !== '' ? "\nPoints to include:\n{$draft}" : '')."\n\n{$original}",
            'forward' => "Write a short note (2 to 4 sentences) to send along with the forwarded message below, explaining why it is being forwarded and what the reader should do with it.".($instruction !== '' ? " Instructions: {$instruction}" : '').($draft !== '' ? "\nNotes from the sender:\n{$draft}" : '')."\n\n{$original}",
            'signature' => "Create a tasteful HTML email signature for ".($input['name'] ?? '')." <".($input['email'] ?? '').">. Use only inline styles, no images, no scripts, no tables wider than 520px; allowed tags: div, p, span, strong, em, a, br. Include the name, the email as a mailto link and whatever the instructions add (role, company, phone, website, a short tagline). Return only the HTML fragment.".($instruction !== '' ? " Instructions: {$instruction}" : '').($draft !== '' ? "\nCurrent signature text:\n{$draft}" : ''),
            'improve' => "Improve this email: fix spelling and grammar, make it clear and polite, keep its meaning, tone and language. Return only the improved text.".($instruction !== '' ? " Also: {$instruction}" : '')."\n\n{$draft}",
            'translate' => 'Translate this email to '.(trim((string) ($input['target_lang'] ?? '')) ?: $language).'. Keep formatting and line breaks; return only the translation.'."\n\n".($draft !== '' ? $draft : (string) $context['body']),
            'summarize' => "Summarize the message below in {$language}, in 3 to 5 short bullet points (plain text, one per line, no markdown). If it asks the reader to do something, say what and by when.\n\n{$original}",
        };

        return [$system, $user];
    }

    private static function openAiCompatible(string $url, string $key, string $system, string $user, string $provider): string
    {
        $headers = ['Authorization' => 'Bearer '.$key];
        if ($provider === 'openrouter') {
            $headers['HTTP-Referer'] = (string) config('app.url');
            $headers['X-Title'] = 'OpenMeru Mail';
        }
        $response = Http::withHeaders($headers)->timeout((int) config('ai.timeout'))->post($url, [
            'model' => self::model(),
            'messages' => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $user]],
            'temperature' => 0.4,
        ]);
        if (! $response->successful()) {
            throw new RuntimeException(self::errorFrom($response->status(), $response->json('error.message') ?? $response->body()));
        }
        $text = (string) $response->json('choices.0.message.content');
        if ($text === '') {
            throw new RuntimeException('ai_empty');
        }

        return $text;
    }

    private static function anthropic(string $key, string $system, string $user): string
    {
        $response = Http::withHeaders(['x-api-key' => $key, 'anthropic-version' => '2023-06-01'])
            ->timeout((int) config('ai.timeout'))
            ->post(self::endpoint('anthropic'), [
                'model' => self::model(),
                'max_tokens' => 2048,
                'system' => $system,
                'messages' => [['role' => 'user', 'content' => $user]],
            ]);
        if (! $response->successful()) {
            throw new RuntimeException(self::errorFrom($response->status(), $response->json('error.message') ?? $response->body()));
        }
        $text = collect($response->json('content', []))->where('type', 'text')->pluck('text')->implode('');
        if ($text === '') {
            throw new RuntimeException('ai_empty');
        }

        return $text;
    }

    /** ORYKSA runs the prompt itself and bills the account; the install only sends the task and the context. */
    private static function oryksa(string $key, string $task, array $input, array $context, string $locale): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer '.$key,
            'X-OpenMeru-Install' => (string) config('app.url'),
            'X-OpenMeru-Version' => Version::current(),
        ])->timeout((int) config('ai.timeout'))->post((string) config('ai.oryksa_url'), [
            'task' => $task,
            'locale' => $locale,
            'target_lang' => $input['target_lang'] ?? null,
            'instruction' => $input['instruction'] ?? null,
            'draft' => $input['draft'] ?? null,
            'context' => $context,
            'user' => ['name' => $input['name'] ?? null, 'email' => $input['email'] ?? null],
        ]);
        if ($response->status() === 402) {
            throw new QuotaException((string) $response->json('upgrade_url'));
        }
        if (! $response->successful()) {
            throw new RuntimeException(self::errorFrom($response->status(), $response->json('error') ?? $response->body()));
        }
        $text = trim((string) $response->json('text'));
        if ($text === '') {
            throw new RuntimeException('ai_empty');
        }

        return ['text' => $text, 'usage' => ['provider' => 'oryksa'] + (array) $response->json('usage', [])];
    }

    private static function errorFrom(int $status, mixed $detail): string
    {
        $detail = is_string($detail) ? mb_substr(trim($detail), 0, 200) : json_encode($detail);

        return match (true) {
            $status === 401, $status === 403 => 'ai_bad_key',
            $status === 429 => 'ai_rate_limited',
            default => 'ai_failed: '.$detail,
        };
    }
}
