<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AiController extends Controller
{
    public function status(): JsonResponse
    {
        $configured = filled(config('services.anthropic.key'));

        return response()->json([
            'installed' => true,
            'sdk' => 'laravel-http',
            'configured' => $configured,
            'message' => $configured
                ? 'Claude API is configured and ready.'
                : 'Claude API integration is ready. Add ANTHROPIC_API_KEY in backend/.env to enable completions.',
        ]);
    }

    public function ask(Request $request): JsonResponse
    {
        $prompt = trim((string) $request->input('prompt', ''));
        if ($prompt === '' || mb_strlen($prompt) > 2000) {
            return response()->json([
                'success' => false,
                'message' => 'Field "prompt" is required and must be at most 2000 characters.',
            ], 400);
        }

        $apiKey = config('services.anthropic.key');
        if (! $apiKey) {
            return response()->json([
                'success' => false,
                'message' => 'ANTHROPIC_API_KEY is not configured yet. Please add your key to backend/.env.',
            ], 503);
        }

        // The system prompt and model are fixed on the server so the public endpoint cannot be
        // repurposed as a general proxy for this API key.
        $system = 'You are AGverse Intelligence, an agricultural assistant for AGverse in Dubai. '
            .'Only answer questions about precision farming, agricultural robotics, drones, irrigation and AGverse services. '
            .'Politely decline anything else. Keep answers under 200 words.';
        $model = config('services.anthropic.model');

        $response = Http::timeout(30)->withHeaders([
            'x-api-key' => $apiKey,
            'anthropic-version' => '2023-06-01',
        ])->post('https://api.anthropic.com/v1/messages', [
            'model' => $model,
            'max_tokens' => 400,
            'system' => $system,
            'messages' => [
                ['role' => 'user', 'content' => $prompt],
            ],
        ]);

        if ($response->failed()) {
            report(new \RuntimeException('Claude API error: '.$response->status().' '.$response->json('error.message')));

            return response()->json([
                'success' => false,
                'message' => 'The assistant is unavailable right now. Please try again later.',
            ], 502);
        }

        return response()->json([
            'success' => true,
            'answer' => $response->json('content.0.text'),
        ]);
    }
}
