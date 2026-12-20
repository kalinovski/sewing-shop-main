<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Cart;
use App\Services\GiftCards;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(): View
    {
        $cart = Cart::current();
        $products = $cart->products();
        $owned = auth()->user()?->ownedProductIds() ?? [];
        $total = $cart->total($products->reject(fn ($p) => in_array($p->id, $owned, true)));

        return view('cart.index', [
            'activeNav' => null,
            'products' => $products,
            'total' => $total,
            'gift' => app(GiftCards::class)->quote($total),
            'owned' => $owned,
        ]);
    }

    /** The slide-in mini cart (HTML), refreshed after every change. */
    public function panel(): View
    {
        $cart = Cart::current();
        $products = $cart->products();

        return view('cart._panel', ['products' => $products, 'total' => $cart->total($products)]);
    }

    public function add(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        abort_unless($product->is_published && ! $product->is_free && $product->hasPrice(), 404);

        $cart = Cart::current();
        $cart->add($product);

        if ($request->boolean('checkout')) {
            return redirect()->route('checkout.show');
        }

        return $this->respond($request, $cart, __('Added to your cart.'));
    }

    public function remove(Request $request, int $product): JsonResponse|RedirectResponse
    {
        $cart = Cart::current();
        $cart->remove($product);

        return $this->respond($request, $cart, __('Removed from your cart.'));
    }

    private function respond(Request $request, Cart $cart, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['count' => $cart->count(), 'ids' => $cart->ids(), 'message' => $message]);
        }

        return back()->with('cart_status', $message);
    }
}
