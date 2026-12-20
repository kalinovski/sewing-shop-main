<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductFile;
use App\Models\ProductAsset;
use App\Payments\OrderPayments;
use App\Services\Orders\Downloads;
use App\Services\GiftCards;
use App\Services\Newsletter;
use App\Support\Locales;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountController extends Controller
{
    /** My patterns (purchases). */
    public function index(Request $request): View
    {
        $user = $request->user();

        // One row per pattern, newest purchase first.
        $purchases = OrderItem::query()
            ->whereNotNull('product_id')
            ->where('status', '!=', OrderItem::REFUNDED)
            ->whereHas('order', fn ($q) => $q->paid()->where('user_id', $user->id))
            ->with(['order', 'product.media', 'product.files'])
            ->latest('id')
            ->get()
            ->unique('product_id')
            ->values();

        return view('account.patterns', [
            'activeNav' => null,
            'accountTab' => 'patterns',
            'purchases' => $purchases,
            'orders' => $user->orders()->whereIn('status', [Order::PAID, Order::REFUNDED])->latest('id')->get(),
        ]);
    }

    public function order(Request $request, Order $order): View
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        // The gift card typed in the cart has done its job for this order.
        $giftCards = app(GiftCards::class);
        if ($order->isPaid() && $order->gift_card_id && $giftCards->sessionCard()?->id === $order->gift_card_id) {
            $giftCards->forget();
        }

        return view('account.order', [
            'activeNav' => null,
            'accountTab' => 'patterns',
            'order' => $order->load(['items.product.media', 'items.product.files', 'giftCard', 'purchasedGiftCards']),
        ]);
    }

    /** A purchased PDF, through the download log (see Downloads). */
    public function orderFile(Request $request, Order $order, OrderItem $item, ProductAsset $asset): Response
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $item->setRelation('order', $order);

        return app(Downloads::class)->serve($request, $order, $item, $asset);
    }

    /** The order confirmation with the contract copy, once more. */
    public function resendConfirmation(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id && $order->isPaid() && ! $order->isGiftCardPurchase(), 404);

        return back()->with('status', OrderPayments::sendConfirmation($order)
            ? __('We have sent the confirmation to :email again.', ['email' => $order->email])
            : __('The email could not be sent right now. Please try again later or download the copy below.'));
    }

    /** The contract copy (Terms as accepted, the order and both confirmations) to keep. */
    public function contract(Request $request, Order $order): Response
    {
        abort_unless($order->user_id === $request->user()->id && $order->consent_snapshot, 404);

        return response(\App\Notifications\OrderConfirmed::contractHtml($order), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="contract-'.$order->number.'.html"',
        ]);
    }

    /** Pattern files are private: only customers who paid for the pattern get them. */
    public function download(Request $request, ProductFile $file): Response
    {
        abort_if($file->file_type === 'video', 404);
        abort_unless(in_array($file->product_id, $request->user()->ownedProductIds(), true), 403);

        if (str_starts_with($file->path, 'http://') || str_starts_with($file->path, 'https://')) {
            return redirect()->away($file->path);
        }

        $disk = Storage::disk($file->disk);
        abort_unless($disk->exists($file->path), 404);

        $name = Str::slug($file->label ?: ($file->product?->displayName() ?? 'pattern')).'.'.pathinfo($file->path, PATHINFO_EXTENSION);

        return $disk->download($file->path, $name);
    }

    public function saved(Request $request): View
    {
        $products = $request->user()->wishlistProducts()
            ->shop()
            ->with(ShopController::CARD_RELATIONS)
            ->orderByPivot('created_at', 'desc')
            ->get();

        return view('account.saved', [
            'activeNav' => null,
            'accountTab' => 'saved',
            'products' => $products,
        ]);
    }

    public function settings(Request $request, Newsletter $newsletter): View
    {
        return view('account.settings', [
            'activeNav' => null,
            'accountTab' => 'settings',
            'subscriber' => $newsletter->forUser($request->user()),
        ]);
    }

    public function updateNewsletter(Request $request, Newsletter $newsletter): RedirectResponse
    {
        $user = $request->user();

        if ($request->boolean('subscribe')) {
            $state = $newsletter->subscribe($user->email, 'account', $request->ip(), $user);

            return back()->with('status', $state === 'active'
                ? __('You are subscribed to the newsletter. Your free pattern is on its way to your inbox.')
                : __('Almost done! We have sent a letter to :email. Please press the button in it to confirm the newsletter.', ['email' => $user->email]));
        }

        $newsletter->forUser($user)?->unsubscribe();

        return back()->with('status', __('You are unsubscribed from the newsletter. Letters about your orders will still arrive.'));
    }

    /** Language of the shop and of the customer's emails; the page then opens in it. */
    public function updateLanguage(Request $request): RedirectResponse
    {
        $data = $request->validate(['locale' => ['required', Rule::in(array_keys(Locales::all()))]]);
        $request->user()->forceFill(['locale' => $data['locale']])->save();

        $url = Locales::withUrlsIn($data['locale'], fn () => route('account.settings'));

        return redirect()->to($url)->with('status', __('Language saved. The shop and our emails will use :language.', [
            'language' => Locales::all()[$data['locale']],
        ], $data['locale']));
    }

    /** The language picked in the language suggestion or the switcher, remembered for a signed-in customer. */
    public function rememberLanguage(Request $request): JsonResponse
    {
        $data = $request->validate(['locale' => ['required', Rule::in(array_keys(Locales::all()))]]);
        $request->user()->forceFill(['locale' => $data['locale']])->save();

        return response()->json(['ok' => true]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        $user->fill($data);

        $emailChanged = $user->isDirty('email');
        if ($emailChanged) {
            $user->email = Str::lower($user->email);
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();

            return back()->with('status', __('Your details have been saved. We have sent an email to :email — please press the button in it to confirm the new address.', ['email' => $user->email]));
        }

        return back()->with('status', __('Your details have been saved.'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validateWithBag('password', [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        if (! Hash::check($request->input('current_password'), $request->user()->password)) {
            throw ValidationException::withMessages(['current_password' => __('Your current password is not correct.')])
                ->errorBag('password');
        }

        $request->user()->forceFill(['password' => $request->input('password')])->save();

        return back()->with('status', __('Your password has been changed.'));
    }

    /**
     * Merge the browser's saved patterns into the account and return the full list.
     * Called by store.js after sign-in and on every page for signed-in customers.
     */
    public function syncWishlist(Request $request): JsonResponse
    {
        $ids = collect($request->input('ids', []))->map(fn ($id) => (int) $id)->filter()->unique();
        $user = $request->user();

        if ($ids->isNotEmpty()) {
            $valid = Product::query()->shop()->whereIn('id', $ids)->pluck('id');
            $user->wishlistProducts()->syncWithoutDetaching($valid->all());
        }

        return response()->json([
            'ids' => $user->wishlistProducts()->orderByPivot('created_at', 'desc')->pluck('products.id'),
        ]);
    }

    public function toggleWishlist(Request $request, Product $product): JsonResponse
    {
        $user = $request->user();
        $saved = $request->boolean('saved');

        if ($saved) {
            $user->wishlistProducts()->syncWithoutDetaching([$product->id]);
        } else {
            $user->wishlistProducts()->detach($product->id);
        }

        return response()->json(['saved' => $saved]);
    }
}
