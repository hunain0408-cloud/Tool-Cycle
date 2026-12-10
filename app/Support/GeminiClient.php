<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Throwable;

class GeminiClient
{
    /**
     * Generates a reply using Google Gemini based solely on public ToolCycle catalog data.
     * Returns null when not configured, unreachable, or rate-limited so the caller falls back cleanly.
     */
    public static function reply(
        string $question,
        Collection $matches,
        Collection $categories,
        bool $isSearchQuery,
        Collection $catalogPreview,
    ): ?string {
        $key = config('services.gemini.key');
        if (! is_string($key) || trim($key) === '') {
            return null;
        }

        $primary = config('services.gemini.model') ?: 'gemini-3.5-flash-lite';
        $models = array_values(array_unique([$primary, 'gemini-3.5-flash']));
        $instructions = self::instructions();

        $promptLines = [
            'Available categories: '.($categories->isNotEmpty() ? $categories->implode(', ') : 'None'),
            'User appears to be searching for a tool or budget: '.($isSearchQuery ? 'Yes' : 'No (greeting or general question)'),
            'Matching tools from ToolCycle database:',
        ];

        if ($matches->isEmpty()) {
            $promptLines[] = '- None';
            if ($catalogPreview->isNotEmpty()) {
                $promptLines[] = 'Other currently available tools in ToolCycle (mention only if helpful):';
                foreach ($catalogPreview as $item) {
                    $promptLines[] = self::formatProductLine($item);
                }
            }
        } else {
            foreach ($matches as $item) {
                $promptLines[] = self::formatProductLine($item);
            }
        }

        $promptLines[] = '';
        $promptLines[] = 'User message: '.$question;

        $payload = [
            'system_instruction' => ['parts' => [['text' => $instructions]]],
            'contents' => [['parts' => [['text' => implode("\n", $promptLines)]]]],
            'generationConfig' => ['temperature' => 0.4, 'maxOutputTokens' => 220],
        ];

        foreach ($models as $model) {
            try {
                $response = Http::timeout(8)
                    ->withHeaders(['x-goog-api-key' => trim($key)])
                    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", $payload);

                if ($response->successful()) {
                    $text = trim((string) data_get($response->json(), 'candidates.0.content.parts.0.text', ''));
                    if ($text !== '') {
                        return $text;
                    }
                }
            } catch (Throwable) {
                continue;
            }
        }

        return null;
    }

    private static function instructions(): string
    {
        $path = resource_path('assistant/instructions.txt');
        if (is_file($path)) {
            $content = trim((string) file_get_contents($path));
            if ($content !== '') {
                return $content;
            }
        }

        return 'You are the ToolCycle Assistant. Recommend only matching tools from the provided database list.';
    }

    private static function formatProductLine(object $product): string
    {
        $source = $product->isStoreProduct() ? 'Our Store' : 'Seller';
        $condition = $product::CONDITIONS[$product->condition] ?? $product->condition;

        return sprintf(
            '- %s | Category: %s | Condition: %s | Price: Rs. %s | City: %s | Source: %s',
            $product->title,
            $product->category?->name ?? 'General',
            $condition,
            number_format((int) $product->price),
            $product->city,
            $source,
        );
    }
}
