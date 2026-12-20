<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\DownloadEvent;
use App\Models\Order;
use App\Models\OrderClaim;
use App\Models\OrderItem;
use App\Notifications\ClaimReceived;
use App\Notifications\OrderConfirmed;
use App\Payments\OrderPayments;
use App\Services\Orders\Withdrawals;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/** «Обращения»: withdrawals, problem reports and official claims, with everything needed to answer them. */
class ClaimController extends Controller
{
    /** Still waiting for the manager. */
    public const OPEN = [OrderClaim::RECEIVED, OrderClaim::UNDER_REVIEW, OrderClaim::REFUND_FAILED];

    /** Official claim: a reasoned written answer within this many calendar days. */
    private const OFFICIAL_DAYS = 10;

    public function __construct(private readonly Withdrawals $withdrawals) {}

    public function index(Request $request): JsonResponse
    {
        $query = OrderClaim::query();

        $status = $request->string('status')->toString();
        if ($status === 'open') {
            $query->whereIn('status', self::OPEN);
        } elseif ($status !== '') {
            $query->where('status', $status);
        }
        if ($kind = $request->string('kind')->toString()) {
            $query->where('kind', $kind);
        }
        if ($q = trim($request->string('q')->toString())) {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(fn (Builder $b) => $b->where('email', 'like', $like)->orWhere('name', 'like', $like)->orWhere('order_number', 'like', $like));
        }

        $page = $query->latest('received_at')->latest('id')->paginate(30)->through(fn (OrderClaim $c) => $this->row($c));

        return response()->json([
            'data' => $page->items(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
            'summary' => $this->counts(),
        ]);
    }

    /** For the menu badge. */
    public function summary(): JsonResponse
    {
        return response()->json($this->counts());
    }

    public function show(int $claim): JsonResponse
    {
        return response()->json(['data' => $this->detail(OrderClaim::query()->findOrFail($claim))]);
    }

    /** Runs the automatic withdrawal again (safe to repeat: the provider refund happens once). */
    public function retryRefund(Request $request, int $claim): JsonResponse
    {
        $c = OrderClaim::query()->findOrFail($claim);
        abort_unless($c->order && ! empty($c->item_ids), 422, 'У обращения нет заказа или позиций — автоматический возврат невозможен.');
        abort_if($c->status === OrderClaim::REFUNDED, 422, 'Возврат по этому обращению уже сделан.');

        $c->log('retry_requested', null, $this->by($request));
        $this->withdrawals->process($c);

        return $this->done($c, 'Автоматический возврат запущен повторно — смотрите историю.');
    }

    /**
     * The manager refunded by hand (or saw the provider's refund). Lines of the claim that are still
     * active (already downloaded, so left for review) are paused first: refunded money = no more files.
     */
    public function confirmRefund(Request $request, int $claim): JsonResponse
    {
        $data = $request->validate(['reference' => ['nullable', 'string', 'max:190']]);
        $c = OrderClaim::query()->findOrFail($claim);
        abort_unless($c->order, 422, 'Обращение не связано с заказом.');
        abort_if($c->status === OrderClaim::REFUNDED, 422, 'Возврат по этому обращению уже подтверждён.');

        DB::transaction(function () use ($c) {
            OrderItem::query()->whereIn('id', (array) $c->item_ids)->where('order_id', $c->order_id)
                ->where('status', OrderItem::ACTIVE)->lockForUpdate()->get()
                ->each(fn (OrderItem $i) => $i->forceFill(['status' => OrderItem::WITHDRAWING])->save());
        });

        $this->withdrawals->confirmManualRefund($c, trim((string) ($data['reference'] ?? '')) ?: null, $this->by($request));

        return $this->done($c, 'Возврат подтверждён, доступ к файлам этих позиций закрыт, покупателю отправлено письмо.');
    }

    /** Under review / resolved / rejected, with the answer given to the customer. */
    public function updateStatus(Request $request, int $claim): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([OrderClaim::UNDER_REVIEW, OrderClaim::RESOLVED, OrderClaim::REJECTED])],
            'answer' => ['nullable', 'string', 'max:10000', Rule::requiredIf(in_array($request->input('status'), [OrderClaim::RESOLVED, OrderClaim::REJECTED], true))],
        ], ['answer.required' => 'Напишите ответ покупателю (для «Решено» и «Отклонено» он обязателен).']);

        $c = OrderClaim::query()->findOrFail($claim);
        $answer = trim((string) ($data['answer'] ?? ''));
        $fill = ['status' => $data['status']];
        if ($answer !== '') {
            $fill['admin_note'] = $answer;
            $fill['answered_at'] = now();
        }
        $c->forceFill($fill)->save();
        $c->log('status_'.$data['status'], $answer ?: null, $this->by($request));

        return $this->done($c, 'Статус обновлён');
    }

    /** A formal claim under Kazakh law: reasoned written answer within 10 calendar days of receipt. */
    public function markOfficial(Request $request, int $claim): JsonResponse
    {
        $c = OrderClaim::query()->findOrFail($claim);
        abort_if($c->kind === OrderClaim::OFFICIAL, 422, 'Обращение уже отмечено как официальная претензия.');

        $was = $c->kind;
        $c->forceFill([
            'kind' => OrderClaim::OFFICIAL,
            'due_at' => $c->received_at->copy()->addDays(self::OFFICIAL_DAYS),
        ])->save();
        $c->log('marked_official', 'Было: '.$was.'; ответить до '.$c->due_at->utc()->format('Y-m-d H:i').' UTC', $this->by($request));

        return $this->done($c, 'Отмечено как официальная претензия: ответ до '.$c->due_at->format('d.m.Y'));
    }

    public function resendReceipt(Request $request, int $claim): JsonResponse
    {
        $c = OrderClaim::query()->findOrFail($claim);
        $c->log('receipt_resend_requested', null, $this->by($request));
        $this->withdrawals->sendReceipt($c);
        $c->refresh();
        $last = collect($c->history)->last();

        return $this->done($c, ($last['event'] ?? '') === 'receipt_sent'
            ? 'Копия обращения отправлена на '.$c->email
            : 'Письмо не отправилось — подробности в истории.');
    }

    public function resendConfirmation(Request $request, int $claim): JsonResponse
    {
        $c = OrderClaim::query()->findOrFail($claim);
        $order = $c->order;
        abort_unless($order, 422, 'Обращение не связано с заказом.');
        abort_unless($order->paid_at, 422, 'Заказ не оплачен — подтверждения нет.');

        $ok = OrderPayments::sendConfirmation($order);
        $c->log($ok ? 'confirmation_resent' : 'confirmation_failed', 'Заказ '.$order->number.' → '.$order->email, $this->by($request));

        return $this->done($c, $ok ? 'Подтверждение заказа отправлено на '.$order->email : 'Подтверждение не отправилось — см. лог сервера.');
    }

    /** The contract copy (Terms version the customer accepted, order, consents) as the customer got it. */
    public function contract(int $claim): Response
    {
        $order = OrderClaim::query()->findOrFail($claim)->order;
        abort_unless($order && $order->consent_snapshot, 404);

        return response(OrderConfirmed::contractHtml($order), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="contract-'.$order->number.'.html"',
        ]);
    }

    private function done(OrderClaim $c, string $message): JsonResponse
    {
        return response()->json(['message' => $message, 'data' => $this->detail($c->fresh()), 'summary' => $this->counts()]);
    }

    private function by(Request $request): string
    {
        $user = $request->user();

        return (string) ($user?->name ?: $user?->email ?: 'manager');
    }

    private function counts(): array
    {
        return [
            'open' => OrderClaim::query()->whereIn('status', self::OPEN)->count(),
            'overdue' => OrderClaim::query()->whereNotNull('due_at')->whereNull('answered_at')->where('due_at', '<', now())
                ->whereNotIn('status', [OrderClaim::RESOLVED, OrderClaim::REJECTED, OrderClaim::REFUNDED])->count(),
        ];
    }

    private function row(OrderClaim $c): array
    {
        return [
            'id' => $c->id,
            'kind' => $c->kind,
            'status' => $c->status,
            'name' => $c->name,
            'email' => $c->email,
            'order_number' => $c->order_number,
            'amount' => $c->amount !== null ? (float) $c->amount : null,
            'received_at' => $c->received_at?->toIso8601String(),
            'due_at' => $c->due_at?->toIso8601String(),
            'answered_at' => $c->answered_at?->toIso8601String(),
            'overdue' => $c->due_at && ! $c->answered_at && $c->due_at->isPast(),
            'automatic' => $c->automatic,
        ];
    }

    private function detail(OrderClaim $c): array
    {
        $order = $c->order;

        return $this->row($c) + [
            'reason' => $c->reason,
            'reason_label' => $c->reason ? (ClaimReceived::reasons()[$c->reason] ?? $c->reason) : null,
            'details' => $c->details,
            'locale' => $c->locale,
            'item_ids' => array_map('intval', (array) $c->item_ids),
            'receipt_sent_at' => $c->receipt_sent_at?->toIso8601String(),
            'refund_reference' => $c->refund_reference,
            'admin_note' => $c->admin_note,
            'ip' => $c->ip,
            'history' => array_values((array) $c->history),
            'order' => $order ? $this->order($order) : null,
        ];
    }

    private function order(Order $order): array
    {
        $order->loadMissing('items');

        return [
            'id' => $order->id,
            'number' => $order->number,
            'status' => $order->status,
            'kind' => $order->kind,
            'name' => $order->name,
            'email' => $order->email,
            'currency' => $order->currency,
            'subtotal' => (float) $order->subtotal,
            'discount' => (float) $order->discount,
            'gift_card_amount' => (float) $order->gift_card_amount,
            'total' => (float) $order->total,
            'payment_provider' => $order->payment_provider,
            'payment_reference' => $order->payment_reference,
            'created_at' => $order->created_at?->toIso8601String(),
            'paid_at' => $order->paid_at?->toIso8601String(),
            'privacy_accepted_at' => $order->privacy_accepted_at?->toIso8601String(),
            'digital_consent_at' => $order->digital_consent_at?->toIso8601String(),
            'terms_version' => $order->terms_version,
            'privacy_version' => $order->privacy_version,
            'digital_consent_version' => $order->digital_consent_version,
            'consent_locale' => $order->consent_locale,
            'consent_snapshot' => $order->consent_snapshot,
            'confirmation_sent_at' => $order->confirmation_sent_at?->toIso8601String(),
            'has_contract' => (bool) $order->consent_snapshot,
            'items' => $order->items->map(fn (OrderItem $i) => [
                'id' => $i->id,
                'product_id' => $i->product_id,
                'product_name' => $i->product_name,
                'price' => (float) $i->price,
                'status' => $i->status ?? OrderItem::ACTIVE,
                'paid_amount' => $i->paid_amount !== null ? (float) $i->paid_amount : null,
                'gift_card_share' => (float) $i->gift_card_share,
                'charged_total' => $i->chargedTotal(),
                'refunded_at' => $i->refunded_at?->toIso8601String(),
            ])->values(),
            'downloads' => DownloadEvent::query()->where('order_id', $order->id)->with('asset:id,original_name,size_bytes')
                ->orderBy('started_at')->orderBy('id')->get()
                ->map(fn (DownloadEvent $e) => [
                    'id' => $e->id,
                    'order_item_id' => $e->order_item_id,
                    'file' => $e->asset?->original_name ?? ('файл #'.($e->product_asset_id ?? '?')),
                    'started_at' => $e->started_at?->toIso8601String(),
                    'bytes_sent' => (int) $e->bytes_sent,
                    'file_size' => $e->file_size ?? $e->asset?->size_bytes,
                    'completed_at' => $e->completed_at?->toIso8601String(),
                    'range' => $e->range,
                    'ip' => $e->ip,
                    'user_agent' => $e->user_agent,
                    'download_key' => $e->download_key,
                ])->values(),
            'other_claims' => $order->claims()->get(['id', 'kind', 'status', 'received_at'])->map(fn ($o) => [
                'id' => $o->id, 'kind' => $o->kind, 'status' => $o->status, 'received_at' => $o->received_at?->toIso8601String(),
            ])->values(),
        ];
    }
}
