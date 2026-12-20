<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\GiftCard;
use App\Models\GiftCardTransaction;
use App\Services\GiftCards;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GiftCardController extends Controller
{
    public function __construct(private readonly GiftCards $giftCards) {}

    public function index(Request $request): JsonResponse
    {
        $query = GiftCard::query()->with(['order:id,number', 'purchaser:id,name,email']);

        $status = $request->string('status')->toString();
        if (in_array($status, [GiftCard::ACTIVE, GiftCard::PENDING, GiftCard::DISABLED], true)) {
            $query->where('status', $status);
        }

        if ($q = trim($request->string('q')->toString())) {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(fn ($b) => $b->where('code', 'like', $like)
                ->orWhere('code', 'like', '%'.addcslashes(strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $q)), '%_\\').'%')
                ->orWhere('recipient_email', 'like', $like)
                ->orWhere('recipient_name', 'like', $like));
        }

        $page = $query->latest('id')->paginate(30)->through(fn (GiftCard $c) => $this->row($c));

        $totals = GiftCard::query()->where('status', GiftCard::ACTIVE)
            ->selectRaw('count(*) as cards, coalesce(sum(balance), 0) as balance')->first();

        return response()->json([
            'data' => $page->items(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
            'summary' => [
                'active_cards' => (int) $totals->cards,
                'outstanding' => round((float) $totals->balance, 2),
            ],
        ]);
    }

    public function show(int $giftCard): JsonResponse
    {
        $card = GiftCard::query()->with(['order:id,number', 'purchaser:id,name,email'])->findOrFail($giftCard);

        return response()->json([
            'data' => $this->row($card) + [
                'message' => $card->message,
                'transactions' => $card->transactions()->with('order:id,number')->get()->map(fn (GiftCardTransaction $t) => [
                    'id' => $t->id,
                    'amount' => (float) $t->amount,
                    'note' => $t->note,
                    'order_number' => $t->order?->number,
                    'created_at' => $t->created_at?->toIso8601String(),
                ]),
            ],
        ]);
    }

    /** Issue a card by hand (a present, a goodwill gesture…). */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:'.config('shop.gift_cards.max')],
            'recipient_email' => ['required', 'email', 'max:255'],
            'recipient_name' => ['nullable', 'string', 'max:100'],
            'sender_name' => ['nullable', 'string', 'max:100'],
            'message' => ['nullable', 'string', 'max:500'],
            'send' => ['boolean'],
        ], [], [
            'amount' => 'сумма',
            'recipient_email' => 'email получателя',
        ]);

        $card = $this->giftCards->issue((float) $data['amount'], $data, (bool) ($data['send'] ?? true));

        return response()->json(['message' => 'Сертификат выпущен', 'data' => $this->row($card->fresh())], 201);
    }

    public function updateStatus(Request $request, int $giftCard): JsonResponse
    {
        $data = $request->validate(['status' => ['required', 'in:active,disabled']]);
        $card = GiftCard::query()->findOrFail($giftCard);

        abort_if($card->status === GiftCard::PENDING, 422, 'Сертификат ещё не оплачен.');
        $card->update(['status' => $data['status']]);

        return response()->json([
            'message' => $data['status'] === GiftCard::ACTIVE ? 'Сертификат включён' : 'Сертификат отключён',
            'data' => $this->row($card->fresh(['order:id,number', 'purchaser:id,name,email'])),
        ]);
    }

    public function resend(int $giftCard): JsonResponse
    {
        $card = GiftCard::query()->findOrFail($giftCard);
        abort_if($card->status !== GiftCard::ACTIVE, 422, 'Отправить можно только активный сертификат.');

        $this->giftCards->deliver($card);

        return response()->json(['message' => 'Письмо с сертификатом отправлено на '.$card->recipient_email]);
    }

    private function row(GiftCard $c): array
    {
        return [
            'id' => $c->id,
            'code' => $c->code,
            'status' => $c->isExpired() && $c->status === GiftCard::ACTIVE ? 'expired' : $c->status,
            'initial_amount' => (float) $c->initial_amount,
            'balance' => (float) $c->balance,
            'recipient_name' => $c->recipient_name,
            'recipient_email' => $c->recipient_email,
            'sender_name' => $c->sender_name,
            'order_number' => $c->order?->number,
            'purchaser' => $c->purchaser ? ['name' => $c->purchaser->name, 'email' => $c->purchaser->email] : null,
            'delivered_at' => $c->delivered_at?->toIso8601String(),
            'expires_at' => $c->expires_at?->toIso8601String(),
            'created_at' => $c->created_at?->toIso8601String(),
        ];
    }
}
