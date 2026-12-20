<?php

namespace App\Services\Assets;

use Carbon\CarbonImmutable;
use ZipArchive;

/**
 * Creation and modification dates written inside a file by the program that saved it.
 * PDF: the document info (/CreationDate, /ModDate) or XMP; CorelDRAW X4+: META-INF/metadata.xml (XMP).
 * Old RIFF .cdr files and PDFs whose info sits in compressed streams give nulls.
 */
class FileDates
{
    /** How much of the start and the end of a PDF is scanned: the info is almost always there. */
    private const PDF_SCAN_BYTES = 2 * 1024 * 1024;

    /** @return array{created: ?CarbonImmutable, modified: ?CarbonImmutable} */
    public function read(string $path, string $extension): array
    {
        $none = ['created' => null, 'modified' => null];
        if (! is_file($path)) {
            return $none;
        }

        try {
            return match (strtolower($extension)) {
                'pdf' => $this->pdf($path),
                'cdr' => $this->cdr($path),
                default => $none,
            };
        } catch (\Throwable) {
            return $none;
        }
    }

    private function pdf(string $path): array
    {
        $size = filesize($path);
        $text = (string) file_get_contents($path, false, null, 0, min($size, self::PDF_SCAN_BYTES));
        if ($size > self::PDF_SCAN_BYTES) {
            $text .= (string) file_get_contents($path, false, null, max(self::PDF_SCAN_BYTES, $size - self::PDF_SCAN_BYTES));
        }

        return [
            'created' => $this->pdfDate($text, 'CreationDate') ?? $this->xmpDate($text, 'CreateDate'),
            'modified' => $this->pdfDate($text, 'ModDate') ?? $this->xmpDate($text, 'ModifyDate'),
        ];
    }

    private function cdr(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            return ['created' => null, 'modified' => null];
        }
        $xml = (string) $zip->getFromName('META-INF/metadata.xml');
        $zip->close();

        return [
            'created' => $this->xmpDate($xml, 'CreateDate'),
            'modified' => $this->xmpDate($xml, 'ModifyDate'),
        ];
    }

    /** D:YYYYMMDDHHmmSS+HH'mm' — everything after the year is optional. */
    private function pdfDate(string $text, string $key): ?CarbonImmutable
    {
        if (! preg_match('/\/'.$key.'\s*\(D:(\d{4})(\d{2})?(\d{2})?(\d{2})?(\d{2})?(\d{2})?([Z+\-])?(\d{2})?\'?(\d{2})?/', $text, $m)) {
            return null;
        }
        $offset = match ($m[7] ?? '') {
            '+', '-' => $m[7].($m[8] ?? '00').':'.($m[9] ?? '00'),
            default => '+00:00',
        };
        $iso = sprintf('%s-%s-%sT%s:%s:%s%s', $m[1], $m[2] ?: '01', $m[3] ?: '01', $m[4] ?: '00', $m[5] ?: '00', $m[6] ?: '00', $offset);

        return $this->sane($iso);
    }

    /** <xmp:CreateDate>…</xmp:CreateDate> or the attribute form xmp:CreateDate="…". */
    private function xmpDate(string $text, string $key): ?CarbonImmutable
    {
        if (preg_match('/xmp:'.$key.'(?:>|\s*=\s*["\'])\s*([0-9T:\-+.Z]{4,40})/', $text, $m)) {
            return $this->sane($m[1]);
        }

        return null;
    }

    private function sane(string $value): ?CarbonImmutable
    {
        try {
            $date = CarbonImmutable::parse($value);
        } catch (\Throwable) {
            return null;
        }

        // Defaults like 1601 or dates in the future are junk, not a real date.
        return $date->year >= 1990 && $date->lte(now()->addDay()) ? $date->utc() : null;
    }
}
