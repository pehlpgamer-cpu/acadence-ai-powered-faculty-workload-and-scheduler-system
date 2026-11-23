<?php

declare(strict_types=1);

namespace App\Services\Scheduling;

enum GenerationProvider: string
{
    case OpenAi = 'openai';
    case Ollama = 'ollama';

    public function label(): string
    {
        return match ($this) {
            self::OpenAi => 'AI API (OpenAI)',
            self::Ollama => 'Local LLM (Ollama)',
        };
    }

    public function isConfigured(): bool
    {
        return match ($this) {
            self::OpenAi => filled(config('services.schedule_generation.key'))
                && filled(config('services.schedule_generation.model')),
            self::Ollama => filled(config('services.schedule_generation.ollama_url'))
                && filled(config('services.schedule_generation.ollama_model')),
        };
    }
}
