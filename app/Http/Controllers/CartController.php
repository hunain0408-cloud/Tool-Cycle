<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request)
    {
        $items = $this->itemsFor($request->user());

        return view('cart', ['items' => $items, 'total' => $this->total($items)]);
    }

    public function summary(Request $request): JsonResponse
    {
        return $this->cartPayload($request->user());
    }

    public function store(Request $request, Product $product)
    {
        if (! $product->canBeOrdered()) {
            return $this->errorResponse($request, 'This product cannot be added to the cart.');
        }

        $item = $request->user()->cartItems()->firstOrNew(['product_id' => $product->id], ['quantity' => 0]);

        if ($item->quantity >= $product->quantity) {
            return $this->errorResponse($request, 'You already have all available stock in your cart.');
        }

        $item->quantity++;
        $item->save();

        if ($request->expectsJson()) {
            return $this->cartPayload($request->user(), 'Added to your cart.');
        }

        return back()->with('success', 'Added to your cart.');
    }

    public function update(Request $request, CartItem $item)
    {
        $this->authorizeItem($request, $item);
        $max = max(1, (int) $item->product?->quantity);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:'.$max]]);
        $item->update($data);

        if ($request->expectsJson()) {
            return $this->cartPayload($request->user(), 'Cart updated.');
        }

        return back()->with('success', 'Cart updated.');
    }

    public function destroy(Request $request, CartItem $item)
    {
        $this->authorizeItem($request, $item);
        $item->delete();

        if ($request->expectsJson()) {
            return $this->cartPayload($request->user(), 'Removed from your cart.');
        }

        return back()->with('success', 'Removed from your cart.');
    }

    private function authorizeItem(Request $request, CartItem $item): void
    {
        abort_unless($item->user_id === $request->user()->id, 403);
    }

    private function itemsFor(User $user)
    {
        return $user->cartItems()->with('product.images')->get()->filter(fn ($item) => $item->product);
    }

    private function total($items): int
    {
        return (int) $items->sum(fn ($item) => $item->product->price * $item->quantity);
    }

    private function errorResponse(Request $request, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 422);
        }

        return back()->with('error', $message);
    }

    private function cartPayload(User $user, ?string $message = null): JsonResponse
    {
        $items = $this->itemsFor($user);

        return response()->json([
            'message' => $message,
            'count' => (int) $items->sum('quantity'),
            'total' => $this->total($items),
            'items' => $items->map(fn ($item) => [
                'id' => $item->id,
                'title' => $item->product->title,
                'price' => $item->product->price,
                'quantity' => $item->quantity,
                'max' => $item->product->quantity,
                'image' => $item->product->thumbUrl(),
                'url' => route('products.show', $item->product),
                'update_url' => route('cart.update', $item),
                'destroy_url' => route('cart.destroy', $item),
            ])->values(),
        ]);
    }
}
