<?php

namespace App\Services\Marketing;

use RuntimeException;

class TagKeywordGenerator
{
    public function __construct(
        protected GeminiClient $ai,
        protected GeminiJsonParser $jsonParser,
    ) {}

    /**
     * @param  list<string>  $exclude
     * @return list<string>
     */
    public function generate(string $title, ?string $description = null, array $exclude = []): array
    {
        $title = trim($title);
        if ($title === '') {
            throw new RuntimeException('Title is required to generate tags');
        }

        $excludeNormalized = collect($exclude)
            ->map(fn ($t) => $this->normalizeTag((string) $t))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $excludeBlock = $excludeNormalized === []
            ? '(none)'
            : implode(', ', $excludeNormalized);

        $description = trim((string) $description);
        $descriptionBlock = $description !== '' ? $description : '(empty)';

        $prompt = <<<PROMPT
You generate SEO-style keyword phrases for a product listing (like page keywords / long-tail search terms).

Product title:
{$title}

Product description:
{$descriptionBlock}

Already used tags for this product (do NOT repeat these, case-insensitive):
{$excludeBlock}

Rules:
- Return 10 to 12 unique tags.
- Each tag is 2 or 3 words separated by spaces (no commas, no hashtags, no quotes).
- Match the language of the title/description.
- Focus on searchable product keywords: material, technique, use-case, audience, style.
- No brand spam, no duplicate meaning, no single-word tags, no tags longer than 3 words.
- Prefer lowercase unless the language requires capitals.

Return ONLY JSON:
{"tags":["phrase one","phrase two"]}
PROMPT;

        $raw = $this->ai->generate(
            $prompt,
            [],
            true,
            GeminiResponseSchemas::productTags(),
        );

        $parsed = $this->jsonParser->parse($raw);
        $tags = $parsed['tags'] ?? null;
        if (! is_array($tags)) {
            throw new RuntimeException('AI did not return a tags array');
        }

        $excludeLookup = array_fill_keys($excludeNormalized, true);
        $result = [];

        foreach ($tags as $tag) {
            if (! is_string($tag) && ! is_numeric($tag)) {
                continue;
            }

            $normalized = $this->normalizeTag((string) $tag);
            if ($normalized === '' || isset($excludeLookup[$normalized])) {
                continue;
            }

            $wordCount = count(preg_split('/\s+/u', $normalized) ?: []);
            if ($wordCount < 2 || $wordCount > 3) {
                continue;
            }

            if (isset($excludeLookup[$normalized])) {
                continue;
            }

            $excludeLookup[$normalized] = true;
            $result[] = $normalized;

            if (count($result) >= 12) {
                break;
            }
        }

        return $result;
    }

    protected function normalizeTag(string $tag): string
    {
        $tag = preg_replace('/[#",]+/u', ' ', $tag) ?? $tag;
        $tag = preg_replace('/\s+/u', ' ', trim($tag)) ?? '';

        return mb_strtolower($tag);
    }
}
