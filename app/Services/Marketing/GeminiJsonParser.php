<?php

namespace App\Services\Marketing;

use RuntimeException;

class GeminiJsonParser
{
    public function parse(string $raw): array
    {
        $candidates = $this->buildCandidates($raw);
        $lastError = 'unknown';

        foreach ($candidates as $candidate) {
            foreach ($this->repairVariants($candidate) as $variant) {
                $data = json_decode($variant, true, 512, JSON_INVALID_UTF8_SUBSTITUTE);
                if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
                    return $data;
                }
                $lastError = json_last_error_msg();
            }
        }

        $salvaged = $this->salvageScheduleStructure($raw);
        if ($salvaged !== null) {
            return $salvaged;
        }

        throw new RuntimeException(
            'Не удалось разобрать JSON от Gemini: '.$lastError.
            '. Откройте «Логи Gemini» — возможно ответ обрезан. Попробуйте gemini-2.0-flash-lite или сократите промпт.'
        );
    }

    /**
     * @return list<string>
     */
    protected function repairVariants(string $json): array
    {
        $variants = [];
        $steps = [
            fn ($s) => $this->normalizeUtf8($s),
            fn ($s) => $this->normalizeSmartQuotes($s),
            fn ($s) => $this->escapeControlCharsInStrings($s),
            fn ($s) => $this->removeTrailingCommas($s),
            fn ($s) => $this->stripIllegalControlChars($s),
            fn ($s) => $this->closeTruncatedJson($s),
        ];

        $current = $json;
        $variants[] = $current;

        foreach ($steps as $step) {
            $current = $step($current);
            $variants[] = $current;
        }

        return array_values(array_unique($variants));
    }

    /**
     * @return list<string>
     */
    protected function buildCandidates(string $raw): array
    {
        $trimmed = trim($this->normalizeUtf8($raw));
        $list = [];

        if (preg_match_all('/```(?:json)?\s*([\s\S]*?)\s*```/i', $trimmed, $matches)) {
            foreach ($matches[1] as $block) {
                $list[] = trim($block);
            }
        }

        $list[] = $trimmed;

        $extracted = $this->extractOutermostJson($trimmed);
        if ($extracted !== null) {
            $list[] = $extracted;
        }

        return array_values(array_unique(array_filter($list)));
    }

    protected function extractOutermostJson(string $text): ?string
    {
        $startObj = strpos($text, '{');
        $endObj = strrpos($text, '}');
        if ($startObj !== false && $endObj !== false && $endObj > $startObj) {
            return substr($text, $startObj, $endObj - $startObj + 1);
        }

        return null;
    }

    /**
     * Последняя попытка: вытащить массив days из битого JSON.
     */
    protected function salvageScheduleStructure(string $raw): ?array
    {
        if (preg_match('/"days"\s*:\s*(\[[\s\S]*)/u', $raw, $m)) {
            $arrayJson = $this->extractBalancedBracketSegment($m[1], '[', ']');
            if ($arrayJson !== null) {
                foreach ($this->repairVariants($arrayJson) as $variant) {
                    $days = json_decode($variant, true, 512, JSON_INVALID_UTF8_SUBSTITUTE);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($days)) {
                        $title = null;
                        if (preg_match('/"title"\s*:\s*"((?:[^"\\\\]|\\\\.)*)"/u', $raw, $t)) {
                            $title = stripcslashes($t[1]);
                        }

                        return array_filter([
                            'title' => $title,
                            'days' => $days,
                        ]);
                    }
                }
            }
        }

        return null;
    }

    protected function extractBalancedBracketSegment(string $text, string $open, string $close): ?string
    {
        if ($text === '' || $text[0] !== $open) {
            return null;
        }

        $depth = 0;
        $inString = false;
        $escape = false;
        $length = strlen($text);

        for ($i = 0; $i < $length; $i++) {
            $char = $text[$i];

            if ($escape) {
                $escape = false;

                continue;
            }

            if ($char === '\\' && $inString) {
                $escape = true;

                continue;
            }

            if ($char === '"') {
                $inString = ! $inString;

                continue;
            }

            if ($inString) {
                continue;
            }

            if ($char === $open) {
                $depth++;
            } elseif ($char === $close) {
                $depth--;
                if ($depth === 0) {
                    return substr($text, 0, $i + 1);
                }
            }
        }

        $partial = $text;
        while ($depth > 0) {
            $partial .= $close;
            $depth--;
        }

        return $partial;
    }

    protected function normalizeUtf8(string $text): string
    {
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        }

        return preg_replace('/^\xEF\xBB\xBF/', '', $text) ?? $text;
    }

    protected function normalizeSmartQuotes(string $json): string
    {
        return str_replace(
            ["\u{201C}", "\u{201D}", "\u{2018}", "\u{2019}", '«', '»', '„', '“', '”', '‘', '’'],
            ['"', '"', '"', '"', '"', '"', '"', '"', '"', '"', '"'],
            $json
        );
    }

    protected function removeTrailingCommas(string $json): string
    {
        return preg_replace('/,\s*([}\]])/u', '$1', $json) ?? $json;
    }

    protected function closeTruncatedJson(string $json): string
    {
        $json = rtrim($json);
        $json = preg_replace('/,\s*"[^"\\\\]*$/u', '', $json) ?? $json;
        $json = preg_replace('/,\s*$/u', '', $json) ?? $json;

        $stack = [];
        $inString = false;
        $escape = false;
        $length = strlen($json);

        for ($i = 0; $i < $length; $i++) {
            $char = $json[$i];

            if ($escape) {
                $escape = false;

                continue;
            }

            if ($char === '\\' && $inString) {
                $escape = true;

                continue;
            }

            if ($char === '"') {
                $inString = ! $inString;

                continue;
            }

            if ($inString) {
                continue;
            }

            if ($char === '{' || $char === '[') {
                $stack[] = $char;
            } elseif ($char === '}' && ($stack[count($stack) - 1] ?? null) === '{') {
                array_pop($stack);
            } elseif ($char === ']' && ($stack[count($stack) - 1] ?? null) === '[') {
                array_pop($stack);
            }
        }

        if ($inString) {
            $json .= '"';
        }

        while ($stack !== []) {
            $open = array_pop($stack);
            $json .= $open === '{' ? '}' : ']';
        }

        return $json;
    }

    protected function escapeControlCharsInStrings(string $json): string
    {
        $result = '';
        $inString = false;
        $escape = false;
        $length = strlen($json);

        for ($i = 0; $i < $length; $i++) {
            $char = $json[$i];

            if ($escape) {
                $result .= $char;
                $escape = false;

                continue;
            }

            if ($char === '\\' && $inString) {
                $result .= $char;
                $escape = true;

                continue;
            }

            if ($char === '"') {
                $inString = ! $inString;
                $result .= $char;

                continue;
            }

            if ($inString) {
                if ($char === "\n") {
                    $result .= '\\n';

                    continue;
                }
                if ($char === "\r") {
                    $result .= '\\r';

                    continue;
                }
                if ($char === "\t") {
                    $result .= '\\t';

                    continue;
                }
                if (ord($char) < 32) {
                    continue;
                }
            }

            $result .= $char;
        }

        return $result;
    }

    protected function stripIllegalControlChars(string $json): string
    {
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $json) ?? $json;
    }
}
