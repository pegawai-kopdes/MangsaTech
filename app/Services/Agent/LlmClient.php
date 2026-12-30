<?php

namespace App\Services\Agent;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class LlmClient
{
    private const DEFAULT_ENDPOINTS = [
        'openai' => 'https://api.openai.com/v1/chat/completions',
        'gemini' => 'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions',
    ];

    /**
     * Mengirim pesan chat (dan opsional daftar tool schema) ke provider LLM
     * menggunakan format OpenAI Chat Completions yang kompatibel dengan
     * OpenAI maupun Gemini.
     *
     * @param  list<array<string, mixed>>  $messages
     * @param  list<array<string, mixed>>  $tools
     * @return array<string, mixed>
     */
    public function chat(array $messages, array $tools = [], ?float $temperature = 0.1): array
    {
        $provider = strtolower((string) config('services.llm.provider', 'gemini'));
        $apiKey = (string) config('services.llm.api_key', '');
        $model = (string) config('services.llm.model', '');
        $timeout = max(5, (int) config('services.llm.timeout', 30));
        $maxRetries = max(0, (int) config('services.llm.max_retries', 2));

        if ($apiKey === '') {
            throw new RuntimeException('LLM_API_KEY belum dikonfigurasi di file .env lokal.');
        }

        if ($model === '') {
            throw new RuntimeException('LLM_MODEL belum dikonfigurasi di file .env lokal.');
        }

        $endpoint = $this->resolveEndpoint($provider);

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'temperature' => $temperature,
        ];

        if ($tools !== []) {
            $payload['tools'] = $tools;
            $payload['tool_choice'] = 'auto';
        }

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->asJson()
                ->timeout($timeout)
                ->retry($maxRetries, 500, throw: false)
                ->post($endpoint, $payload);
        } catch (RequestException $e) {
            throw new RuntimeException(
                'Gagal menghubungi API LLM: koneksi bermasalah atau timeout.',
                previous: $e
            );
        }

        if (! $response->successful()) {
            $status = $response->status();
            $safeMessage = $this->extractSafeErrorMessage($response->json(), $apiKey);

            throw new RuntimeException(
                "API LLM mengembalikan status HTTP {$status}: {$safeMessage}"
            );
        }

        $data = $response->json();

        if (! is_array($data) || ! isset($data['choices'][0]['message'])) {
            throw new RuntimeException('Format respons API LLM tidak valid (field choices.0.message tidak ditemukan).');
        }

        return $data;
    }

    /**
     * Uji koneksi sederhana tanpa tool calling (MT-09.1).
     */
    public function ping(): string
    {
        $response = $this->chat([
            ['role' => 'user', 'content' => 'Balas hanya dengan satu kata: OK'],
        ], [], 0.0);

        $content = $response['choices'][0]['message']['content'] ?? '';

        return is_string($content) ? trim($content) : '';
    }

    private function resolveEndpoint(string $provider): string
    {
        $configuredBaseUrl = trim((string) config('services.llm.base_url', ''));

        if ($configuredBaseUrl !== '') {
            return $configuredBaseUrl;
        }

        if (! isset(self::DEFAULT_ENDPOINTS[$provider])) {
            throw new RuntimeException(
                "LLM_PROVIDER '{$provider}' tidak didukung. Gunakan 'gemini' atau 'openai', atau isi LLM_BASE_URL."
            );
        }

        return self::DEFAULT_ENDPOINTS[$provider];
    }

    private function extractSafeErrorMessage(mixed $json, string $apiKey): string
    {
        $message = 'Permintaan ditolak oleh provider LLM.';

        if (is_array($json)) {
            $rawMessage = $json['error']['message']
                ?? $json[0]['error']['message']
                ?? null;

            if (is_string($rawMessage) && $rawMessage !== '') {
                $message = $rawMessage;
            }
        }

        if ($apiKey !== '') {
            $message = str_replace($apiKey, '[REDACTED]', $message);
        }

        return mb_substr($message, 0, 300);
    }
}
