<?php

namespace App\Support;

use App\Mail\Outbox;
use App\Models\Message;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends the drafts whose scheduled time has come. Runs from the scheduler (every minute where
 * cron is set up) and, so that it also works without cron, after web responses at most once a minute.
 */
class ScheduledSends
{
    public const LOCK = 'openmeru:scheduled-sends';

    /** @return int how many were sent */
    public static function run(int $limit = 20): int
    {
        $sent = 0;
        $due = Message::query()->where('folder', 'drafts')->whereNotNull('scheduled_at')->where('scheduled_at', '<=', now())
            ->orderBy('scheduled_at')->limit($limit)->get();
        foreach ($due as $draft) {
            if (! $draft->user || ! $draft->user->is_active) {
                $draft->forceFill(['scheduled_at' => null])->save();

                continue;
            }
            // Cron and a web request can arrive in the same minute: only the one that takes it sends it.
            if (! Message::query()->whereKey($draft->id)->where('folder', 'drafts')->whereNotNull('scheduled_at')->update(['scheduled_at' => null])) {
                continue;
            }
            $draft->scheduled_at = null;
            $draft->syncOriginalAttribute('scheduled_at');
            try {
                app(Outbox::class)->sendDraft($draft);
                $sent++;
            } catch (Throwable $e) {
                report($e);
                // Back in the drafts, unscheduled, so the owner sees it was not sent and can try again.
                $draft->forceFill(['scheduled_at' => null, 'snippet' => Message::makeSnippet('[not sent: '.mb_substr($e->getMessage(), 0, 120).'] '.$draft->text_body, null)])->save();
                Log::warning('Scheduled send failed', ['message' => $draft->id, 'error' => $e->getMessage()]);
            }
        }

        return $sent;
    }

    /** Called after web responses: cheap unless a minute has passed and something is due. */
    public static function maybeRun(): void
    {
        if (! Cache::add(self::LOCK, 1, 60)) {
            return;
        }
        if (Message::query()->where('folder', 'drafts')->whereNotNull('scheduled_at')->where('scheduled_at', '<=', now())->exists()) {
            self::run();
        }
    }
}
