<?php

namespace App\Services;

class CatalogSqlParser
{
    /**
     * @return list<array{
     *     id: int,
     *     title: string,
     *     link: string,
     *     description: string,
     *     created_at: string,
     *     updated_at: string
     * }>
     */
    public function parse(string $sql): array
    {
        $rows = [];
        $chunks = preg_split('/INSERT INTO\s+smm_media_contents\s*/i', $sql) ?: [];

        foreach ($chunks as $chunk) {
            $valuesPos = stripos($chunk, 'VALUES(');
            if ($valuesPos === false) {
                continue;
            }

            $pos = $valuesPos + strlen('VALUES(');
            $fields = [];

            for ($i = 0; $i < 6; $i++) {
                $fields[] = $this->readNextValue($chunk, $pos);

                if ($i < 5) {
                    $this->skipComma($chunk, $pos);
                }
            }

            if (count($fields) !== 6) {
                continue;
            }

            $rows[] = [
                'id' => (int) $fields[0],
                'title' => $fields[1],
                'link' => $fields[2],
                'description' => $fields[3],
                'created_at' => $fields[4],
                'updated_at' => $fields[5],
            ];
        }

        return $rows;
    }

    private function readNextValue(string $sql, int &$pos): string
    {
        $this->skipWhitespace($sql, $pos);

        if (! isset($sql[$pos])) {
            return '';
        }

        if ($sql[$pos] === "'") {
            $pos++;
            $value = '';

            while ($pos < strlen($sql)) {
                if ($sql[$pos] === "'") {
                    if (isset($sql[$pos + 1]) && $sql[$pos + 1] === "'") {
                        $value .= "'";
                        $pos += 2;
                        continue;
                    }

                    $pos++;
                    break;
                }

                $value .= $sql[$pos];
                $pos++;
            }

            return $value;
        }

        $start = $pos;

        while ($pos < strlen($sql) && $sql[$pos] !== ',' && $sql[$pos] !== ')') {
            $pos++;
        }

        return trim(substr($sql, $start, $pos - $start));
    }

    private function skipComma(string $sql, int &$pos): void
    {
        $this->skipWhitespace($sql, $pos);

        if (isset($sql[$pos]) && $sql[$pos] === ',') {
            $pos++;
        }
    }

    private function skipWhitespace(string $sql, int &$pos): void
    {
        while ($pos < strlen($sql) && ctype_space($sql[$pos])) {
            $pos++;
        }
    }
}
