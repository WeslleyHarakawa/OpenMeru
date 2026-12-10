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
            return response()->json(Assistant::run($data['task'], $data + ['message' => $message], app()->getLocale()));
        } catch (QuotaException $e) {
            return response()->json(['message' => 'ai_quota', 'upgrade_url' => $e->upgradeUrl], 402);
        } catch (Throwable $e) {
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
