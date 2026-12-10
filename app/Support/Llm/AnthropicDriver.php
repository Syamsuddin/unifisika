<?php

namespace App\Support\Llm;

use Anthropic\Client;
use Anthropic\Core\Exceptions\AnthropicException;
use RuntimeException;

/**
 * Driver Claude lewat SDK resmi `anthropic-ai/sdk` (docs/09). Kunci hanya dari `LLM_API_KEY` di server
 * (docs/21). Fallback server-side "default" diaktifkan: bila model menolak karena kebijakan, API mencoba model
 * pengganti dalam panggilan yang sama; penolakan akhir tetap menjadi `llm_refusal`.
 */
class AnthropicDriver implements LlmClient
{
    public function __construct(private Client $client, private string $model, private int $maxTokens) {}

    public function complete(string $system, string $prompt, ?array $jsonSchema = null): array
    {
        $outputConfig = ['effort' => 'medium'];
        if ($jsonSchema !== null) {
            $outputConfig['format'] = ['type' => 'json_schema', 'schema' => $jsonSchema];
        }

        try {
            $message = $this->client->beta->messages->create(
                maxTokens: $this->maxTokens,
                messages: [['role' => 'user', 'content' => $prompt]],
                model: $this->model,
                fallbacks: 'default',
                outputConfig: $outputConfig,
                system: $system,
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (AnthropicException $e) {
            throw new RuntimeException('llm_api_error', 0, $e);
        }

        if ($message->stopReason === 'refusal') {
            throw new RuntimeException('llm_refusal');
        }
        if ($message->stopReason === 'max_tokens') {
            throw new RuntimeException('llm_truncated');
        }

        $text = '';
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $text .= $block->text;
            }
        }
        if (trim($text) === '') {
            throw new RuntimeException('llm_empty');
        }

        return [
            'text' => $text,
            'model' => $message->model,
            'input_tokens' => $message->usage->inputTokens,
            'output_tokens' => $message->usage->outputTokens,
        ];
    }

    public function driver(): string
    {
        return 'anthropic';
    }

    public function model(): string
    {
        return $this->model;
    }
}
