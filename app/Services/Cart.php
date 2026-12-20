<?php

namespace App\Services;

use App\Http\Controllers\ShopController;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * The shopping cart. Patterns are digital, so each one is in the cart at most once.
 * Guests keep the cart in the session; signed-in customers in cart_items, so it
 * follows them between devices. A guest cart is merged into the account on sign-in.
 */
class Cart
{
    private const SESSION_KEY = 'cart';

    public function __construct(private Session $session, private ?User $user) {}

    public static function current(): self
    {
        return new self(session()->driver(), auth()->user());
    }

    /** @return list<int> newest first */
    public function ids(): array
    {
        if (! $this->user) {
            return array_values(array_map('intval', $this->session->get(self::SESSION_KEY, [])));
        }

        $this->mergeGuestCart();

        return $this->user->cartProducts()
            ->orderByPivot('created_at', 'desc')
            ->pluck('products.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function count(): int
    {
        return count($this->ids());
    }

    public function has(int $productId): bool
    {
        return in_array($productId, $this->ids(), true);
    }

    public function add(Product $product): void
    {
        if ($this->user) {
            $this->user->cartProducts()->syncWithoutDetaching([$product->id]);

            return;
        }

        $ids = array_values(array_diff($this->ids(), [$product->id]));
        array_unshift($ids, $product->id);
        $this->session->put(self::SESSION_KEY, $ids);
    }

    public function remove(int $productId): void
    {
        if ($this->user) {
            $this->user->cartProducts()->detach($productId);

            return;
        }

        $this->session->put(self::SESSION_KEY, array_values(array_diff($this->ids(), [$productId])));
    }

    public function clear(): void
    {
        $this->user?->cartProducts()->detach();
        $this->session->forget(self::SESSION_KEY);
    }

    /**
     * Patterns in the cart that can be bought on the site (published, priced), in cart order.
     *
     * @return Collection<int, Product>
     */
    public function products(): Collection
    {
        $ids = $this->ids();
        if ($ids === []) {
            return collect();
        }

        $products = Product::query()
            ->shop()
            ->whereIn('id', $ids)
            ->with(ShopController::CARD_RELATIONS)
            ->get()
            ->filter(fn (Product $p) => $p->hasPrice())
            ->keyBy('id');

        return collect($ids)->map(fn ($id) => $products->get($id))->filter()->values();
    }

    public function total(?Collection $products = null): float
    {
        return round((float) ($products ?? $this->products())->sum(fn (Product $p) => (float) $p->price), 2);
    }

    private function mergeGuestCart(): void
    {
        $guestIds = $this->session->pull(self::SESSION_KEY, []);
        if ($guestIds && $this->user) {
            $valid = Product::query()->whereIn('id', $guestIds)->pluck('id')->all();
            $this->user->cartProducts()->syncWithoutDetaching($valid);
        }
    }
}
