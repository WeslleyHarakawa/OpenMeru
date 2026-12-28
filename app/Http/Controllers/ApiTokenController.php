<?php

namespace App\Http\Controllers;

use App\Models\ApiToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Settings → Security → API tokens. Only the signed-in owner (never a token) manages them. */
class ApiTokenController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(['tokens' => $request->user()->apiTokens()->orderByDesc('id')->get()->map->summary()->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80']]);
        if ($request->user()->apiTokens()->count() >= 20) {
            return response()->json(['message' => 'too_many'], 422);
        }
        [$token, $plain] = ApiToken::issue($request->user(), trim($data['name']));

        return response()->json(['token' => $plain, 'item' => $token->summary()], 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $request->user()->apiTokens()->whereKey($id)->delete();

        return response()->json(['ok' => true]);
    }
}
