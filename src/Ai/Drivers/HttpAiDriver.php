<?php

declare(strict_types=1);

namespace AliDev\AiReports\Ai\Drivers;

use AliDev\AiReports\Contracts\AiDriverInterface;
use Illuminate\Support\Facades\Http;

abstract class HttpAiDriver implements AiDriverInterface
{
    public function __construct(protected array $config) {}

    /** @param  list<string>  $relevantTables */
    public function planReport(string $question, string $schemaSdl, array $relevantTables): array
    {
        $prompt = $this->buildPrompt($question, $schemaSdl, $relevantTables);
        $raw = $this->callApi($prompt);
        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            throw new \RuntimeException('AI returned invalid JSON.');
        }

        return [
            'graphql_query' => (string) ($decoded['graphql_query'] ?? ''),
            'variables' => (array) ($decoded['variables'] ?? []),
            'report_spec' => (array) ($decoded['report_spec'] ?? []),
            'summary' => $decoded['summary'] ?? null,
        ];
    }

    /** @param  list<string>  $relevantTables */
    protected function buildPrompt(string $question, string $schemaSdl, array $relevantTables): string
    {
        return json_encode([
            'instruction' => 'Return JSON with graphql_query, variables, report_spec (title, chart_type, dimensions, metrics), optional summary. Query-only GraphQL. No mutations.',
            'question' => $question,
            'tables' => $relevantTables,
            'schema' => $schemaSdl,
        ], JSON_THROW_ON_ERROR);
    }

    abstract protected function callApi(string $prompt): string;
}

class OpenAiDriver extends HttpAiDriver
{
    protected function callApi(string $prompt): string
    {
        $key = $this->config['api_key'] ?? null;
        if (! $key) {
            throw new \RuntimeException('OpenAI API key not configured.');
        }

        $response = Http::withToken($key)
            ->post(rtrim((string) ($this->config['base_url'] ?? 'https://api.openai.com/v1'), '/').'/chat/completions', [
                'model' => config('ai-reports.ai.model'),
                'messages' => [
                    ['role' => 'system', 'content' => 'You are a GraphQL report planner. Respond with JSON only.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'response_format' => ['type' => 'json_object'],
            ]);

        $response->throw();

        return (string) data_get($response->json(), 'choices.0.message.content', '{}');
    }
}

class AnthropicDriver extends HttpAiDriver
{
    protected function callApi(string $prompt): string
    {
        $key = $this->config['api_key'] ?? null;
        if (! $key) {
            throw new \RuntimeException('Anthropic API key not configured.');
        }

        $response = Http::withHeaders([
            'x-api-key' => $key,
            'anthropic-version' => '2023-06-01',
        ])->post('https://api.anthropic.com/v1/messages', [
            'model' => config('ai-reports.ai.model', 'claude-3-5-sonnet-20241022'),
            'max_tokens' => 2048,
            'messages' => [['role' => 'user', 'content' => $prompt]],
        ]);

        $response->throw();
        $text = (string) data_get($response->json(), 'content.0.text', '{}');

        return trim(preg_replace('/^```json|```$/m', '', $text) ?? $text);
    }
}

class GeminiDriver extends HttpAiDriver
{
    protected function callApi(string $prompt): string
    {
        $key = $this->config['api_key'] ?? null;
        if (! $key) {
            throw new \RuntimeException('Gemini API key not configured.');
        }

        $model = config('ai-reports.ai.model', 'gemini-1.5-flash');
        $response = Http::post(
            "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$key}",
            ['contents' => [['parts' => [['text' => $prompt]]]]]
        );

        $response->throw();

        return (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '{}');
    }
}

class OllamaDriver extends HttpAiDriver
{
    protected function callApi(string $prompt): string
    {
        $base = rtrim((string) ($this->config['base_url'] ?? 'http://127.0.0.1:11434'), '/');
        $response = Http::post("{$base}/api/generate", [
            'model' => config('ai-reports.ai.model', 'llama3'),
            'prompt' => $prompt,
            'stream' => false,
            'format' => 'json',
        ]);

        $response->throw();

        return (string) data_get($response->json(), 'response', '{}');
    }
}
