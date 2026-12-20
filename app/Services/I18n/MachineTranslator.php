<?php

namespace App\Services\I18n;

use App\Services\Marketing\GeminiClient;
use App\Services\Marketing\GeminiJsonParser;
use App\Support\Locales;
use RuntimeException;

/**
 * Machine translation of shop texts through Gemini (the same setup as the rest of the project).
 * Input and output are flat key => text maps; the keys are only ids and come back unchanged.
 */
class MachineTranslator
{
    /** Characters of source text per request: long descriptions go alone, short labels in batches. */
    public const BATCH_CHARS = 9000;

    public function __construct(
        protected GeminiClient $gemini,
        protected GeminiJsonParser $parser,
    ) {}

    public function isConfigured(): bool
    {
        return $this->gemini->isConfigured();
    }

    /**
     * @param  array<string, string>  $texts  key => English text
     * @return array<string, string> key => translation (keys the model dropped are missing)
     */
    public function translate(array $texts, string $locale, string $kind = 'content'): array
    {
        $result = [];

        foreach ($this->batches($texts) as $batch) {
            $result += $this->translateBatch($batch, $locale, $kind);
        }

        return $result;
    }

    /** @return list<array<string, string>> */
    protected function batches(array $texts): array
    {
        $batches = [];
        $current = [];
        $size = 0;

        foreach ($texts as $key => $text) {
            $len = mb_strlen($text);
            if ($current && $size + $len > self::BATCH_CHARS) {
                $batches[] = $current;
                $current = [];
                $size = 0;
            }
            $current[$key] = $text;
            $size += $len;
        }

        if ($current) {
            $batches[] = $current;
        }

        return $batches;
    }

    protected function translateBatch(array $batch, string $locale, string $kind): array
    {
        $language = Locales::englishName($locale);
        $variant = Locales::variantHint($locale);
        $context = $kind === 'interface'
            ? 'These are short interface texts (buttons, labels, messages) of the website. Use the informal or polite form that online shops in that language normally use, and keep it consistent. Keep placeholders like :count, :name or {product_contents} exactly as they are (do not translate or remove the word after the colon or inside the braces). Keep HTML tags as they are.'
            : 'These are product descriptions, titles and labels. Keep all HTML tags and attributes exactly as they are and translate only the text between them. Keep proper names of the patterns (e.g. "Almond", "Lottie") as they are, translate the generic words around them. Keep measurements and units as written.';

        $prompt = <<<PROMPT
You translate the website of a small online shop that sells PDF sewing patterns for beginners (Beginner Sewing Studio) from English into {$language}.
{$context}
Write natural, friendly {$language} as a native speaker would, not word-for-word. Use the usual sewing terms of that language.
{$variant}
Do not translate the shop name "Beginner Sewing Studio", "Etsy", "PDF", "ZIP".
Return only a JSON object with exactly the same keys as the input and the translations as values.

Input:
PROMPT;
        $prompt .= "\n".json_encode($batch, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

        $raw = $this->gemini->generate($prompt);
        $data = $this->parser->parse($raw);

        if (! is_array($data)) {
            throw new RuntimeException('Gemini: not a JSON object');
        }

        $out = [];
        foreach ($batch as $key => $source) {
            $value = $data[$key] ?? null;
            if (is_string($value) && trim($value) !== '') {
                $out[$key] = $value;
            }
        }

        return $out;
    }
}
