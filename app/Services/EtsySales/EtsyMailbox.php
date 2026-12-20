<?php

namespace App\Services\EtsySales;

use Carbon\Carbon;
use RuntimeException;

/**
 * Read-only IMAP access to a shop mailbox with Etsy order confirmations.
 * Based on smm-admin's EtsyMailImapClient (connection, search, body decoding).
 */
class EtsyMailbox
{
    /** @var resource|\IMAP\Connection|null */
    private $stream = null;

    /** @return list<string> */
    public static function accountKeys(): array
    {
        return array_keys(config('services.etsy.mail_accounts', []) ?: []);
    }

    /** @return array<string, mixed> */
    public static function accountConfig(string $account): array
    {
        $accounts = config('services.etsy.mail_accounts', []);
        if (! isset($accounts[$account]) || ! is_array($accounts[$account])) {
            throw new RuntimeException("Неизвестный почтовый ящик: {$account}");
        }

        return array_merge((array) config('services.etsy.mail', []), $accounts[$account], ['key' => $account]);
    }

    public static function isConfigured(string $account): bool
    {
        try {
            $cfg = self::accountConfig($account);
        } catch (\Throwable) {
            return false;
        }

        return ! empty($cfg['username']) && ! empty($cfg['password']);
    }

    public function open(string $account): void
    {
        $this->close();
        $cfg = self::accountConfig($account);

        if (empty($cfg['username']) || empty($cfg['password'])) {
            $prefix = strtoupper($account);
            throw new RuntimeException("Почта не настроена: укажите {$prefix}_ETSY_MAIL_USERNAME и {$prefix}_ETSY_MAIL_PASSWORD в .env (для Gmail — пароль приложения).");
        }
        if (! function_exists('imap_open')) {
            throw new RuntimeException('Не включено PHP-расширение imap (extension=imap в php.ini).');
        }

        imap_errors();
        imap_alerts();

        $flags = '/imap';
        $encryption = strtolower((string) ($cfg['encryption'] ?? 'ssl'));
        if (in_array($encryption, ['ssl', 'tls'], true)) {
            $flags .= '/'.$encryption;
        }
        if (! ($cfg['validate_cert'] ?? true)) {
            $flags .= '/novalidate-cert';
        }

        $mailbox = sprintf('{%s:%d%s}%s', $cfg['host'] ?? 'imap.gmail.com', (int) ($cfg['port'] ?? 993), $flags, $cfg['folder'] ?? 'INBOX');

        imap_timeout(IMAP_OPENTIMEOUT, 15);
        imap_timeout(IMAP_READTIMEOUT, 20);
        imap_timeout(IMAP_WRITETIMEOUT, 15);
        imap_timeout(IMAP_CLOSETIMEOUT, 10);

        $password = preg_replace('/\s+/', '', (string) $cfg['password']) ?? (string) $cfg['password'];
        $stream = @imap_open($mailbox, (string) $cfg['username'], $password, OP_READONLY, 1);

        if ($stream === false) {
            $errors = imap_errors() ?: [];
            throw new RuntimeException('Не удалось подключиться к почте: '.($errors ? end($errors) : (imap_last_error() ?: 'ошибка IMAP')));
        }

        $this->stream = $stream;
    }

    /** UIDVALIDITY of the folder: when it changes, previously saved UIDs mean nothing. */
    public function uidValidity(): ?int
    {
        $mailbox = imap_check($this->stream()) ?: null;
        $status = $mailbox ? @imap_status($this->stream(), $mailbox->Mailbox, SA_UIDVALIDITY) : false;

        return $status && isset($status->uidvalidity) ? (int) $status->uidvalidity : null;
    }

    /**
     * UIDs of Etsy order e-mails, oldest first.
     *
     * @return list<int>
     */
    public function saleUids(): array
    {
        $from = (string) (config('services.etsy.mail.from') ?: 'transaction@etsy.com');
        $criteria = ['FROM "'.$from.'"'];
        if (strcasecmp($from, 'transaction@etsy.com') !== 0) {
            $criteria[] = 'FROM "transaction@etsy.com"';
        }

        $uids = [];
        foreach ($criteria as $c) {
            $found = @imap_search($this->stream(), $c, SE_UID);
            if (is_array($found)) {
                $uids = array_merge($uids, $found);
            }
        }

        $uids = array_values(array_unique(array_map('intval', $uids)));
        sort($uids, SORT_NUMERIC);

        return $uids;
    }

    /**
     * UIDs of Etsy support e-mails, where the payout notices come from (filtered by subject later), oldest first.
     *
     * @return list<int>
     */
    public function payoutUids(): array
    {
        $found = @imap_search($this->stream(), 'FROM "support@etsy.com"', SE_UID);
        $uids = is_array($found) ? array_map('intval', $found) : [];
        sort($uids, SORT_NUMERIC);

        return $uids;
    }

    /**
     * Header first; the body is downloaded only for messages not in $known (Message-ID => true).
     *
     * @param  array<string, true>  $known
     * @return array{message_id: string, known: bool, subject: string, html: string, email_datetime: ?Carbon}|null
     */
    public function read(int $uid, array $known = []): ?array
    {
        $header = @imap_fetchheader($this->stream(), $uid, FT_UID);
        if (! is_string($header) || $header === '') {
            return null;
        }

        $header = preg_replace("/\r?\n[ \t]+/", ' ', $header) ?? $header;

        $messageId = preg_match('/^Message-ID:\s*(.+)$/im', $header, $m) ? self::normalizeMessageId($m[1]) : '';
        $messageId = $messageId !== '' ? $messageId : 'uid:'.$uid;
        if (isset($known[$messageId])) {
            return ['message_id' => $messageId, 'known' => true, 'subject' => '', 'html' => '', 'email_datetime' => null];
        }

        $subject = preg_match('/^Subject:\s*(.+)$/im', $header, $m) ? $this->decodeMime(trim($m[1])) : '';
        $date = null;
        if (preg_match('/^Date:\s*(.+)$/im', $header, $m)) {
            try {
                $date = Carbon::parse(trim($m[1]));
            } catch (\Throwable) {
                $date = null;
            }
        }

        return [
            'message_id' => $messageId,
            'known' => false,
            'subject' => $subject,
            'html' => $this->body($uid),
            'email_datetime' => $date,
        ];
    }

    public function close(): void
    {
        if ($this->stream) {
            @imap_close($this->stream);
            imap_errors();
            imap_alerts();
        }
        $this->stream = null;
    }

    public function __destruct()
    {
        $this->close();
    }

    public static function normalizeMessageId(string $id): string
    {
        return mb_substr(trim(trim($id), '<>'), 0, 255);
    }

    /** @return resource|\IMAP\Connection */
    private function stream()
    {
        if (! $this->stream) {
            throw new RuntimeException('Почтовый ящик не открыт');
        }

        return $this->stream;
    }

    /** HTML part preferred: Etsy listing IDs live in its links. */
    private function body(int $uid): string
    {
        $structure = @imap_fetchstructure($this->stream(), $uid, FT_UID);
        if (! $structure) {
            return $this->decode((string) @imap_body($this->stream(), $uid, FT_UID | FT_PEEK), 0);
        }

        $html = $this->findPart($uid, $structure, 'HTML', '');

        return $html !== '' ? $html : $this->findPart($uid, $structure, 'PLAIN', '');
    }

    private function findPart(int $uid, object $structure, string $subtype, string $prefix): string
    {
        if (empty($structure->parts)) {
            if ((int) ($structure->type ?? -1) === 0 && strtoupper((string) ($structure->subtype ?? '')) === $subtype) {
                $raw = (string) @imap_fetchbody($this->stream(), $uid, $prefix !== '' ? $prefix : '1', FT_UID | FT_PEEK);
                if ($raw === '' && $prefix === '') {
                    $raw = (string) @imap_body($this->stream(), $uid, FT_UID | FT_PEEK);
                }

                return $this->decode($raw, (int) ($structure->encoding ?? 0), $structure);
            }

            return '';
        }

        foreach ($structure->parts as $i => $part) {
            $partNo = $prefix === '' ? (string) ($i + 1) : $prefix.'.'.($i + 1);
            if (! empty($part->parts)) {
                $nested = $this->findPart($uid, $part, $subtype, $partNo);
                if ($nested !== '') {
                    return $nested;
                }
            }
            if ((int) ($part->type ?? -1) === 0 && strtoupper((string) ($part->subtype ?? '')) === $subtype) {
                return $this->decode((string) @imap_fetchbody($this->stream(), $uid, $partNo, FT_UID | FT_PEEK), (int) ($part->encoding ?? 0), $part);
            }
        }

        return '';
    }

    private function decode(string $raw, int $encoding, ?object $part = null): string
    {
        $body = match ($encoding) {
            3 => (string) base64_decode($raw, true),
            4 => quoted_printable_decode($raw),
            default => $raw,
        };

        foreach ((array) ($part->parameters ?? []) as $param) {
            $charset = strtolower((string) ($param->value ?? ''));
            if (strtolower((string) ($param->attribute ?? '')) === 'charset' && $charset !== '' && ! in_array($charset, ['utf-8', 'utf8', 'us-ascii'], true)) {
                $converted = @mb_convert_encoding($body, 'UTF-8', $charset);
                $body = is_string($converted) ? $converted : $body;
            }
        }

        return trim($body);
    }

    private function decodeMime(string $value): string
    {
        $decoded = @iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');

        return is_string($decoded) && $decoded !== '' ? $decoded : $value;
    }
}
