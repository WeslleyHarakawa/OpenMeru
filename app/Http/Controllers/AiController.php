<?php

namespace App\Http\Controllers;

use App\Support\Assistant;
use App\Support\QuotaException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/** POST /api/ai: the assistant's single entry point for the composer and the reader. */
class AiController extends Controller
{
    public function run(Request $request): JsonResponse
    {
        $data = $request->validate([
            'task' => ['required', 'in:'.implode(',', Assistant::TASKS)],
            'instruction' => ['nullable', 'string', 'max:2000'],
            'draft' => ['nullable', 'string', 'max:20000'],
            'target_lang' => ['nullable', 'string', 'max:40'],
            'message_id' => ['nullable', 'integer'],
        ]);
        if (! Assistant::configured()) {
            return response()->json(['message' => 'ai_unconfigured'], 503);
        }
        $message = isset($data['message_id']) ? $request->user()->messages()->whereKey($data['message_id'])->first() : null;
        if (isset($data['message_id']) && ! $message) {
            return response()->json(['message' => 'not_found'], 404);
        }

        try {
            $out = Assistant::run($data['task'], $data + ['message' => $message, 'name' => $request->user()->name, 'email' => $request->user()->email], app()->getLocale());
            if ($data['task'] === 'signature') {
                $html = preg_replace('/^```(?:html)?\s*|\s*```$/m', '', $out['text']) ?? $out['text'];
                $out['html'] = \App\Support\HtmlSanitizer::clean($html);
                $out['text'] = trim(strip_tags(preg_replace('#<(br|/p|/div)\s*/?>#i', "\n", $html) ?? ''));
            }

            return response()->json($out);
        } catch (QuotaException $e) {
            return response()->json(['message' => 'ai_quota', 'upgrade_url' => $e->upgradeUrl], 402);
        } catch (Throwable $e) {
            if ($e->getMessage() === 'ai_oryksa_only') {
                return response()->json(['message' => 'ai_oryksa_only', 'signup_url' => config('ai.oryksa_signup')], 409);
            }
            report($e);
            $code = str_starts_with($e->getMessage(), 'ai_') ? explode(':', $e->getMessage(), 2)[0] : 'ai_failed';

            return response()->json(['message' => $code, 'detail' => mb_substr($e->getMessage(), 0, 200)], 502);
        }
    }

    /** What the webmail needs to know: is there an assistant, and which. */
    public function status(): JsonResponse
    {
        return response()->json(['enabled' => Assistant::configured(), 'provider' => Assistant::provider()]);
    }
}
