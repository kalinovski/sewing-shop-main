<?php

namespace App\Services\Marketing;

use RuntimeException;

/** Picks matching site filters (from a fixed list) for a product via Gemini. */
class FilterTagSuggester
{
    public function __construct(
        protected GeminiClient $ai,
        protected GeminiJsonParser $jsonParser,
    ) {}

    /**
     * @param  array<string, string>  $filters  code => name
     * @return list<string> codes from $filters
     */
    public function suggest(string $title, ?string $description, array $filters): array
    {
        $title = trim($title);
        if ($title === '' || $filters === []) {
            throw new RuntimeException('Нужно название товара и список фильтров');
        }

        $list = collect($filters)->map(fn ($name, $code) => "- {$code}: {$name}")->implode("\n");
        $description = trim((string) $description) ?: '(empty)';

        $prompt = <<<PROMPT
You assign catalog filters to a sewing pattern product in an online shop.

Product title:
{$title}

Product description:
{$description}

Available filters (code: meaning):
{$list}

Rules:
- Be conservative: choose a filter only if the title or description clearly says the product IS that thing (its type, technique, closure, theme or use). Usually 1 to 4.
- Do not choose a filter just because a word is mentioned in passing, in a list of other patterns, or as an optional variation.
- Use only codes from the list above, exactly as written.
- Holiday filters (Christmas, Easter, Halloween) only if the product is explicitly for that holiday.

Return ONLY JSON:
{"tags":["code-one","code-two"]}
PROMPT;

        $parsed = $this->jsonParser->parse(
            $this->ai->generate($prompt, [], true, GeminiResponseSchemas::productTags())
        );
        $codes = $parsed['tags'] ?? null;
        if (! is_array($codes)) {
            throw new RuntimeException('AI did not return a tags array');
        }

        return collect($codes)
            ->map(fn ($c) => mb_strtolower(trim((string) $c)))
            ->filter(fn ($c) => array_key_exists($c, $filters))
            ->unique()
            ->values()
            ->all();
    }
}
