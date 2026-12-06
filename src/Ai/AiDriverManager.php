<?php

declare(strict_types=1);

namespace AliDev\AiReports\Ai;

use AliDev\AiReports\Ai\Drivers\AnthropicDriver;
use AliDev\AiReports\Ai\Drivers\FakeAiDriver;
use AliDev\AiReports\Ai\Drivers\GeminiDriver;
use AliDev\AiReports\Ai\Drivers\NullAiDriver;
use AliDev\AiReports\Ai\Drivers\OllamaDriver;
use AliDev\AiReports\Ai\Drivers\OpenAiDriver;
use AliDev\AiReports\Contracts\AiDriverInterface;
use Illuminate\Contracts\Foundation\Application;

class AiDriverManager
{
    public function __construct(
        private readonly Application $app,
        private readonly array $config,
    ) {}

    public function driver(?string $name = null): AiDriverInterface
    {
        $name = $name ?? ($this->config['driver'] ?? 'fake');

        return match ($name) {
            'fake' => $this->app->make(FakeAiDriver::class),
            'null' => new NullAiDriver,
            'openai' => new OpenAiDriver($this->config['openai'] ?? []),
            'anthropic' => new AnthropicDriver($this->config['anthropic'] ?? []),
            'gemini' => new GeminiDriver($this->config['gemini'] ?? []),
            'ollama' => new OllamaDriver($this->config['ollama'] ?? []),
            default => throw new \InvalidArgumentException("Unknown AI driver [{$name}]."),
        };
    }
}
