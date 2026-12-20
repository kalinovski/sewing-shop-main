<?php

namespace App\Services\EtsySales;

use App\Models\EtsyMailImport;
use App\Models\EtsyOrder;
use App\Models\EtsyPayout;
use App\Models\Shop;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Imports Etsy order e-mails of one shop mailbox into etsy_orders / etsy_order_items.
 *
 * Mail is read oldest → newest and the saved position (last_uid) moves only past
 * messages that were actually processed, so nothing is skipped when many sales
 * arrive between runs. A run stops on its time budget; the next run continues.
 * (smm-admin took the 5 newest messages and jumped to the newest UID, losing the rest.)
 */
class EtsySalesImporter
{
    private const MAX_ERRORS_KEPT = 20;

    public function __construct(
        private EtsyMailbox $mailbox,
        private EtsySaleEmailParser $parser,
        private EtsyProductMatcher $matcher,
        private EtsyPayoutEmailParser $payoutParser,
    ) {}

    /**
     * @return array{account: string, imported: int, skipped: int, failed: int, examined: int, remaining: int, mailbox_total: int, done: bool, errors: list<string>}
     */
    public function run(string $account, int $budgetSeconds = 25): array
    {
        $deadline = microtime(true) + max(5, $budgetSeconds);
        $shopId = $this->shopId($account);
        $state = $this->state($account);

        $this->mailbox->open($account);

        try {
            $validity = $this->mailbox->uidValidity();
            if ($validity !== null && $state->uid_validity !== null && (int) $state->uid_validity !== $validity) {
                // Folder was rebuilt: UIDs changed, start over (orders already saved are skipped by Message-ID).
                $state->last_uid = 0;
            }
            $state->uid_validity = $validity;

            $uids = $this->mailbox->saleUids();
            $pending = array_values(array_filter($uids, fn (int $uid) => $uid > (int) $state->last_uid));

            $known = array_fill_keys(EtsyOrder::query()->pluck('email_message_id')->all(), true);
            $knownOrders = array_fill_keys(EtsyOrder::query()->whereNotNull('etsy_order_id')->pluck('etsy_order_id')->all(), true);

            $stats = ['imported' => 0, 'skipped' => 0, 'failed' => 0, 'examined' => 0];
            $errors = [];
            $stopReason = null;

            foreach ($pending as $uid) {
                if (microtime(true) >= $deadline) {
                    break;
                }

                // Header first: already imported messages cost one round trip, no body download.
                $message = $this->mailbox->read($uid, $known);
                if ($message === null) {
                    // Connection trouble: stop here without moving past this message.
                    $stopReason = "Не удалось прочитать письмо UID {$uid}";
                    break;
                }

                if ($message['known']) {
                    $stats['skipped']++;
                } elseif ($message['html'] === '') {
                    $stats['failed']++;
                    $errors[] = '«'.mb_strimwidth($message['subject'], 0, 80, '…').'»: пустое письмо';
                } else {
                    try {
                        $result = $this->importMessage($account, $shopId, $uid, $message, $knownOrders);
                        $stats[$result]++;
                    } catch (\Throwable $e) {
                        $stats['failed']++;
                        $errors[] = '«'.mb_strimwidth($message['subject'], 0, 80, '…').'»: '.$e->getMessage();
                        Log::warning('Etsy sale e-mail import failed', ['account' => $account, 'uid' => $uid, 'error' => $e->getMessage()]);
                    }

                    $known[$message['message_id']] = true;
                }

                $stats['examined']++;
                $state->last_uid = $uid;

                if ($stats['examined'] % 10 === 0) {
                    $state->save();
                }
            }

            $remaining = count(array_filter($uids, fn (int $uid) => $uid > (int) $state->last_uid));

            // Payouts: a few dozen e-mails a year, read once the sales are caught up.
            $payoutsImported = 0;
            $payoutsDone = true;
            if ($remaining === 0 && $stopReason === null) {
                try {
                    [$payoutsImported, $payoutsDone] = $this->importPayouts($account, $shopId, $deadline + 20, $errors);
                } catch (\Throwable $e) {
                    $errors[] = 'Выплаты: '.$e->getMessage();
                    Log::warning('Etsy payout import failed', ['account' => $account, 'error' => $e->getMessage()]);
                }
            }

            $state->fill([
                'mailbox_total' => count($uids),
                'remaining' => $remaining,
                'processed_total' => count($uids) - $remaining,
                'recent_errors' => array_slice([...$errors, ...($state->recent_errors ?? [])], 0, self::MAX_ERRORS_KEPT),
                'last_run_at' => now(),
            ])->save();

            if ($stopReason !== null && $stats['examined'] === 0) {
                throw new RuntimeException($stopReason);
            }

            if ($remaining === 0 && $shopId) {
                $this->refreshSalesCounts($shopId);
            }

            return [
                'account' => $account,
                ...$stats,
                'payouts_imported' => $payoutsImported,
                'remaining' => $remaining,
                'mailbox_total' => count($uids),
                'done' => $remaining === 0 && $payoutsDone,
                'errors' => $errors,
            ];
        } finally {
            $this->mailbox->close();
        }
    }

    /**
     * Saves payout e-mails not stored yet. Known ones cost only a header fetch.
     *
     * @param  list<string>  $errors
     * @return array{0: int, 1: bool} saved count, whether every payout e-mail was checked
     */
    private function importPayouts(string $account, ?int $shopId, float $deadline, array &$errors): array
    {
        $known = array_fill_keys(EtsyPayout::query()->pluck('email_message_id')->all(), true);
        $imported = 0;

        foreach ($this->mailbox->payoutUids() as $uid) {
            if (microtime(true) >= $deadline) {
                return [$imported, false];
            }

            $message = $this->mailbox->read($uid, $known);
            if ($message === null || $message['known']) {
                continue;
            }
            $known[$message['message_id']] = true;

            $parsed = $this->payoutParser->parse($message['subject'], $message['html'], $message['email_datetime']);
            if ($parsed === null) {
                if (preg_match('/уже в пути|on (?:the|its|their) way/iu', $message['subject'])) {
                    $errors[] = 'Выплата «'.mb_strimwidth($message['subject'], 0, 80, '…').'»: не удалось прочитать сумму';
                }

                continue;
            }

            EtsyPayout::create([
                'shop_id' => $shopId,
                'mail_account' => $account,
                'imap_uid' => $uid,
                'email_message_id' => $message['message_id'],
                'payout_date' => $parsed['payout_date']->toDateString(),
                'email_datetime' => $message['email_datetime'],
                'currency' => $parsed['currency'],
                'amount' => $parsed['amount'],
                'destination' => $parsed['destination'],
                'raw_subject' => mb_substr($message['subject'], 0, 500) ?: null,
            ]);
            $imported++;
        }

        return [$imported, true];
    }

    /** Clears this mailbox's position so the next run reads all mail again (saved orders are kept and skipped). */
    public function rewind(string $account): void
    {
        $this->state($account)->fill(['last_uid' => 0, 'remaining' => 0, 'processed_total' => 0, 'recent_errors' => null])->save();
    }

    /** products.sales_count of the shop = units sold in the imported Etsy orders. */
    public function refreshSalesCounts(int $shopId): void
    {
        $sold = DB::table('etsy_order_items')
            ->whereNotNull('product_id')
            ->groupBy('product_id')
            ->pluck(DB::raw('SUM(quantity)'), 'product_id');

        DB::transaction(function () use ($shopId, $sold) {
            DB::table('products')->where('shop_id', $shopId)->update(['sales_count' => 0, 'sales_synced_at' => now()]);
            foreach ($sold as $productId => $units) {
                DB::table('products')->where('id', $productId)->where('shop_id', $shopId)->update(['sales_count' => (int) $units]);
            }
        });
    }

    /**
     * @param  array{message_id: string, subject: string, html: string, email_datetime: ?Carbon}  $message
     * @param  array<string, true>  $knownOrders
     * @return 'imported'|'skipped'
     */
    private function importMessage(string $account, ?int $shopId, int $uid, array $message, array &$knownOrders): string
    {
        $parsed = $this->parser->parse($message['subject'], $message['html'], $message['email_datetime']);

        if (! $parsed['is_sale']) {
            return 'skipped';
        }

        $orderId = $parsed['etsy_order_id'] ? (string) $parsed['etsy_order_id'] : null;
        if ($orderId !== null && isset($knownOrders[$orderId])) {
            return 'skipped';
        }

        DB::transaction(function () use ($account, $shopId, $uid, $message, $parsed, $orderId) {
            $order = EtsyOrder::create([
                'shop_id' => $shopId,
                'mail_account' => $account,
                'imap_uid' => $uid,
                'email_message_id' => $message['message_id'],
                'etsy_order_id' => $orderId,
                'order_datetime' => $parsed['order_datetime'] ?? $message['email_datetime'],
                'email_datetime' => $message['email_datetime'],
                'currency' => $parsed['currency'] ?: 'USD',
                'order_total' => $parsed['order_total'],
                'original_total' => $parsed['original_total'],
                'discount_amount' => $parsed['discount_amount'],
                'discount_code' => $parsed['discount_code'] !== null ? mb_substr((string) $parsed['discount_code'], 0, 64) : null,
                'tax_amount' => EtsyOrder::taxFrom($parsed['order_total'], $parsed['original_total'], $parsed['discount_amount']),
                'buyer_email' => $parsed['buyer_email'] ?? null,
                'buyer_username' => isset($parsed['buyer_username']) ? mb_substr($parsed['buyer_username'], 0, 64) : null,
                'raw_subject' => mb_substr($message['subject'], 0, 500) ?: null,
            ]);

            foreach ($parsed['items'] as $item) {
                $name = trim((string) ($item['product_name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $qty = max(1, (int) ($item['quantity'] ?? 1));
                $unit = $item['unit_price'] ?? null;
                $listingId = $item['etsy_listing_id'] ?? null;

                $order->items()->create([
                    'product_id' => $this->matcher->match($listingId, $name, $shopId),
                    'product_name' => mb_substr($name, 0, 255),
                    'etsy_listing_id' => $listingId,
                    'quantity' => $qty,
                    'unit_price' => $unit,
                    'line_total' => $item['line_total'] ?? ($unit !== null ? round((float) $unit * $qty, 2) : null),
                ]);
            }

            // Покупатели: the buyer's totals include this order straight away.
            app(\App\Services\Customers::class)->syncEtsyOrder($order);
        });

        if ($orderId !== null) {
            $knownOrders[$orderId] = true;
        }

        return 'imported';
    }

    private function shopId(string $account): ?int
    {
        $code = (string) (EtsyMailbox::accountConfig($account)['shop_code'] ?? '');

        return $code !== '' ? Shop::query()->where('code', $code)->value('id') : null;
    }

    private function state(string $account): EtsyMailImport
    {
        return EtsyMailImport::query()->firstOrCreate(['account' => $account]);
    }
}
