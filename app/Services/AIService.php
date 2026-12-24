<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AIService
{
    public function ask(string $systemPrompt, array $messages): ?string
    {
        $provider = config('services.ai.provider', 'gemini');

        if ($provider === 'openai') {
            return $this->askOpenAI($systemPrompt, $messages);
        }

        return $this->askGemini($systemPrompt, $messages);
    }

    private function askGemini(string $systemPrompt, array $messages): ?string
    {
        $apiKey = config('services.gemini.key');
        $model = config('services.gemini.model', 'gemini-1.5-flash');

        if (empty($apiKey)) {
            return null;
        }

        $contents = array_map(function ($msg) {
            return [
                'role' => ($msg['role'] ?? 'user') === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => (string) ($msg['content'] ?? '')]],
            ];
        }, $messages);

        try {
            $response = Http::timeout(15)
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                    'systemInstruction' => [
                        'parts' => [['text' => $systemPrompt]],
                    ],
                    'contents' => $contents,
                    'generationConfig' => [
                        'temperature' => 0.4,
                    ],
                ]);

            if ($response->successful()) {
                return $response->json('candidates.0.content.parts.0.text');
            }
        } catch (\Throwable $e) {
            Log::error('Gemini error: ' . $e->getMessage());
        }

        return null;
    }

    private function askOpenAI(string $systemPrompt, array $messages): ?string
    {
        $apiKey = config('services.openai.key');
        $baseUrl = rtrim(config('services.openai.base_url', 'https://api.openai.com/v1'), '/');
        $model = config('services.openai.model', 'gpt-4o-mini');

        if (empty($apiKey)) {
            return null;
        }

        $payloadMessages = array_merge(
            [['role' => 'system', 'content' => $systemPrompt]],
            $messages
        );

        try {
            $response = Http::timeout(15)
                ->withToken($apiKey)
                ->post("{$baseUrl}/chat/completions", [
                    'model' => $model,
                    'messages' => $payloadMessages,
                    'temperature' => 0.4,
                ]);

            if ($response->successful()) {
                return $response->json('choices.0.message.content');
            }
        } catch (\Throwable $e) {
            Log::error('OpenAI error: ' . $e->getMessage());
        }

        return null;
    }
}