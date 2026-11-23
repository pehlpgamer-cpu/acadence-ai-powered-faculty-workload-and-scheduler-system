<?php

declare(strict_types=1);

namespace App\Services\Scheduling;

enum GenerationProvider: string
{
    case OpenAi = 'openai';
    case Ollama = 'ollama';
    case DeepSeek = 'deepseek';

    public function label(): string
    {
        return match ($this) {
            self::OpenAi => 'AI API (OpenAI)',
            self::Ollama => 'Local LLM (Ollama)',
            self::DeepSeek => 'AI API (DeepSeek)',
        };
    }

    public function isConfigured(): bool
    {
        return $this->unavailableReason() === null;
    }

    public function unavailableReason(): ?string
    {
        return match ($this) {
            self::OpenAi => filled(config('services.schedule_generation.key'))
                && filled(config('services.schedule_generation.model'))
                ? null : 'Set the OpenAI API key and model on the server.',
            self::Ollama => filled(config('services.schedule_generation.ollama_url'))
                && filled(config('services.schedule_generation.ollama_model'))
                ? null : 'Set the Ollama URL and model on the server.',
            self::DeepSeek => filled(config('app.key'))
                ? null : 'DeepSeek needs a Laravel APP_KEY on the server to encrypt the key you enter for the queued run.',
        };
    }
}
