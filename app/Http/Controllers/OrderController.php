<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\SiteNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        return view('orders.index', ['orders' => $request->user()->orders()->latest()->paginate(10)]);
    }

    public function show(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id || $request->user()->isAdmin(), 403);

        return view('orders.show', ['order' => $order->load('items.product.images')]);
    }

    public function create(Request $request)
    {
        $items = $request->user()->cartItems()->with('product')->get()->filter(fn ($item) => $item->product);

        if ($items->isEmpty()) {
            return redirect()->route('cart')->with('error', 'Your cart is empty.');
        }

        return view('orders.checkout', ['items' => $items, 'total' => $items->sum(fn ($item) => $item->product->price * $item->quantity)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'regex:/^(\+?92|0)3\d{9}$/'],
            'city' => ['required', Rule::in(config('toolcycle.cities'))],
            'address' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'checkout_token' => ['nullable', 'uuid'],
        ], ['phone.regex' => 'Enter a Pakistani mobile number, for example 03001234567.']);
        $user = $request->user();

        // All or nothing: the order is saved and the stock reduced together.
        $order = DB::transaction(function () use ($user, $data) {
            // Only one checkout per customer runs at a time, so a double click cannot order twice.
            User::whereKey($user->id)->lockForUpdate()->first();
            $items = $user->cartItems()->lockForUpdate()->get();
            $token = $data['checkout_token'] ?? null;
            if ($items->isEmpty() && $token && $placed = $user->orders()->where('checkout_token', $token)->first()) {
                return $placed;
            }

            $products = Product::whereKey($items->pluck('product_id'))->lockForUpdate()->get()->keyBy('id');

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
            }

            foreach ($items as $item) {
                $product = $products->get($item->product_id);

                if (! $product?->canBeOrdered() || $product->quantity < $item->quantity) {
                    throw ValidationException::withMessages(['cart' => ($product?->title ?? 'A product').' is no longer available in this quantity. Please update your cart.']);
                }
            }

            $order = new Order($data);
            $order->forceFill([
                'order_number' => 'TC-'.Str::upper(Str::random(8)),
                'user_id' => $user->id,
                'checkout_token' => $token,
                'status' => 'pending',
                'total' => $items->sum(fn ($item) => $products[$item->product_id]->price * $item->quantity),
            ])->save();

            foreach ($items as $item) {
                $product = $products[$item->product_id];
                $order->items()->create(['product_id' => $product->id, 'title' => $product->title, 'price' => $product->price, 'quantity' => $item->quantity]);
                $product->update(['quantity' => $product->quantity - $item->quantity]);
                $item->delete();
            }

            return $order;
        });

        if (! $order->wasRecentlyCreated) {
            return redirect()->route('orders.show', $order);
        }

        $amount = 'Rs. '.number_format($order->total);
        $user->notify(new SiteNotification('Order received', "We received your order {$order->order_number} for {$amount}. We will confirm it soon.", route('orders.show', $order)));
        Notification::send(User::where('role', 'admin')->get(), new SiteNotification('New order', "{$user->name} placed order {$order->order_number} for {$amount}.", route('admin.orders', ['status' => 'pending'])));

        return redirect()->route('orders.show', $order)->with('success', 'Thank you. Your order has been placed.');
    }
}
