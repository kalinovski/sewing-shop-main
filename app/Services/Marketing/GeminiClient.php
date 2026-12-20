<?php

namespace App\Services\Marketing;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class GeminiClient
{
    protected string $apiKey;

    protected string $model;

    public function __construct()
    {
        $this->apiKey = (string) config('services.gemini.api_key');
        $this->model = (string) config('services.gemini.model', 'gemini-2.0-flash');
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '';
    }

    public function providerName(): string
    {
        return 'gemini';
    }

    /**
     * @param  array<int, array{mime_type: string, data: string}>  $inlineImages  base64-encoded
     * @param  array<string, mixed>|null  $responseSchema
     */
    public function generate(string $prompt, array $inlineImages = [], bool $jsonResponse = true, ?array $responseSchema = null): string
    {
        $result = $this->generateMultimodal($prompt, $inlineImages, $jsonResponse, $responseSchema, false);

        if ($result['text'] === '') {
            throw new RuntimeException('Gemini вернул пустой текстовый ответ');
        }

        return $result['text'];
    }

    /**
     * @param  array<int, array{mime_type: string, data: string}>  $inlineImages
     * @return array{text: string, images: array<int, array{mime_type: string, data: string}>}
     */
    public function generateMultimodal(
        string $prompt,
        array $inlineImages = [],
        bool $jsonResponse = true,
        ?array $responseSchema = null,
        bool $requestImageOutput = false,
        ?array $imageConfig = null,
        ?string $modelOverride = null,
    ): array {
        if (! $this->isConfigured()) {
            throw new RuntimeException('GEMINI_API_KEY не задан в .env');
        }

        $parts = [];
        foreach ($inlineImages as $image) {
            $parts[] = [
                'inline_data' => [
                    'mime_type' => $image['mime_type'],
                    'data' => $image['data'],
                ],
            ];
        }
        $parts[] = ['text' => $prompt];

        $generationConfig = [
            'maxOutputTokens' => (int) config('services.gemini.max_output_tokens', 16384),
        ];

        if ($requestImageOutput) {
            $generationConfig['responseModalities'] = ['TEXT', 'IMAGE'];
            if ($imageConfig) {
                // e.g. ['aspectRatio' => '9:16']
                $generationConfig['imageConfig'] = $imageConfig;
            }
        }

        if ($jsonResponse) {
            $generationConfig['responseMimeType'] = 'application/json';
        }
        if ($responseSchema !== null) {
            $generationConfig['responseSchema'] = $responseSchema;
            $generationConfig['responseMimeType'] = 'application/json';
        }

        $body = [
            'contents' => [['parts' => $parts]],
            'generationConfig' => $generationConfig,
        ];

        $model = $modelOverride ?: ($requestImageOutput
            ? (string) config('services.gemini.image_model')
            : $this->model);

        Log::info('SMM Gemini multimodal request', [
            'model' => $model,
            'reference_images' => count($inlineImages),
            'request_image_output' => $requestImageOutput,
            'json_response' => $jsonResponse,
            'prompt_chars' => strlen($prompt),
            'prompt_approx_tokens' => (int) max(1, (int) ceil(strlen($prompt) / 4)),
        ]);

        if ($requestImageOutput) {
            return $this->generateMultimodalWithImageModelFallback($body, $model);
        }

        try {
            $response = $this->postWithRetry($model, $body);
        } catch (RuntimeException $e) {
            $fallback = (string) config('services.gemini.fallback_model');
            if ($fallback !== '' && $fallback !== $model && $this->shouldTryFallbackModel($e)) {
                Log::warning('SMM Gemini: retry with fallback model', ['model' => $fallback]);
                $response = $this->postWithRetry($fallback, $body);
            } else {
                throw $e;
            }
        }

        return $this->parseResponseParts($response);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array{text: string, images: array<int, array{mime_type: string, data: string}>}
     */
    protected function generateMultimodalWithImageModelFallback(array $body, string $primaryModel): array
    {
        $models = array_values(array_unique(array_filter([
            $primaryModel,
            ...config('services.gemini.image_model_fallbacks', []),
        ])));

        $lastError = null;

        foreach ($models as $model) {
            try {
                $response = $this->postWithRetry($model, $body);

                return $this->parseResponseParts($response);
            } catch (RuntimeException $e) {
                $lastError = $e;
                $message = $e->getMessage();

                if (str_contains($message, 'not found')
                    || str_contains($message, '404')
                    || str_contains($message, 'not supported')) {
                    Log::warning('SMM Gemini image model unavailable, trying next', [
                        'model' => $model,
                        'error' => $message,
                    ]);

                    continue;
                }

                throw $e;
            }
        }

        throw new RuntimeException(
            ($lastError?->getMessage() ?? 'Не удалось вызвать модель генерации изображений.')
            .' Укажите GEMINI_IMAGE_MODEL=gemini-2.5-flash-image в .env'
        );
    }

    /**
     * @return array{text: string, images: array<int, array{mime_type: string, data: string}>}
     */
    protected function parseResponseParts(Response $response): array
    {
        $text = '';
        $images = [];

        foreach ($response->json('candidates.0.content.parts') ?? [] as $part) {
            if (! is_array($part)) {
                continue;
            }

            if (! empty($part['text']) && is_string($part['text'])) {
                $text .= $part['text'];
            }

            $inline = $part['inlineData'] ?? $part['inline_data'] ?? null;
            if (is_array($inline) && ! empty($inline['data'])) {
                $images[] = [
                    'mime_type' => (string) ($inline['mimeType'] ?? $inline['mime_type'] ?? 'image/png'),
                    'data' => (string) $inline['data'],
                ];
            }
        }

        if ($text === '' && $images === []) {
            throw new RuntimeException('Gemini вернул пустой ответ');
        }

        return ['text' => $text, 'images' => $images];
    }

    /**
     * @param  array<string, mixed>  $body
     */
    protected function postWithRetry(string $model, array $body, ?int $maxAttempts = null): Response
    {
        $maxAttempts = $maxAttempts ?? (int) config('services.gemini.retry_attempts', 4);
        $baseDelayMs = (int) config('services.gemini.retry_delay_ms', 2000);
        $url = $this->apiUrlFor($model);

        $lastResponse = null;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $lastResponse = $this->http()->post($url.'?key='.$this->apiKey, $body);

            if ($lastResponse->successful()) {
                return $lastResponse;
            }

            $status = $lastResponse->status();
            $retryable = in_array($status, [429, 500, 502, 503, 504], true);

            Log::warning('SMM Gemini request failed', [
                'model' => $model,
                'attempt' => $attempt,
                'status' => $status,
                'body' => $lastResponse->body(),
            ]);

            if (! $retryable || $attempt === $maxAttempts) {
                throw new RuntimeException($this->formatApiError($lastResponse));
            }

            $delayMs = $this->retryDelayMs($lastResponse, $attempt, $baseDelayMs);

            if ($status === 429) {
                Log::info('SMM Gemini rate limited, retrying', [
                    'model' => $model,
                    'attempt' => $attempt,
                    'delay_ms' => $delayMs,
                ]);
            }

            usleep($delayMs * 1000);
        }

        throw new RuntimeException($this->formatApiError($lastResponse));
    }

    protected function retryDelayMs(Response $response, int $attempt, int $baseDelayMs): int
    {
        if ($response->status() === 429) {
            $retryAfter = $response->header('Retry-After');

            if (is_numeric($retryAfter)) {
                return max((int) $retryAfter * 1000, 1000);
            }

            $base = (int) config('services.gemini.rate_limit_retry_delay_ms', 5000);

            return min(120_000, $base * (2 ** ($attempt - 1)));
        }

        return $baseDelayMs * $attempt;
    }

    protected function apiUrlFor(string $model): string
    {
        return "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
    }

    protected function shouldTryFallbackModel(RuntimeException $e): bool
    {
        $msg = $e->getMessage();

        return str_contains($msg, '503')
            || str_contains($msg, 'перегружен')
            || str_contains($msg, 'UNAVAILABLE');
    }

    protected function formatApiError(Response $response): string
    {
        $message = $response->json('error.message')
            ?? $response->json('message');

        if (is_string($message) && $message !== '') {
            if ($response->status() === 503 || str_contains(strtolower($message), 'high demand')) {
                return 'Gemini временно перегружен (503). Подождите 1–2 минуты и нажмите снова. Можно сменить модель в .env на gemini-2.0-flash-lite.';
            }
            if ($response->status() === 429) {
                $retryAfter = $response->header('Retry-After');
                $waitHint = is_numeric($retryAfter)
                    ? ' Подождите '.(int) $retryAfter.' сек.'
                    : ' Подождите 1–2 минуты.';

                return 'Превышен лимит запросов к Gemini (429).'.$waitHint
                    .' На бесплатном тарифе лимиты ниже, особенно для генерации изображений.';
            }

            return 'Gemini: '.$message;
        }

        return 'Ошибка Gemini (HTTP '.$response->status().')';
    }

    protected function http(): PendingRequest
    {
        $http = Http::timeout(180);

        if (config('app.env') === 'local') {
            $http = $http->withoutVerifying();
        }

        return $http;
    }
}
