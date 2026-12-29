<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Notifications\SiteNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $validStatuses = array_keys(Order::NEXT);
        $orders = Order::with('user')
            ->when($status && in_array($status, $validStatuses, true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.orders', ['orders' => $orders, 'status' => $status]);
    }

    public function update(Request $request, Order $order)
    {
        DB::transaction(function () use ($request, $order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $status = $request->validate(['status' => ['required', Rule::in(Order::NEXT[$order->status])]])['status'];
            $order->forceFill(['status' => $status])->save();

            // A rejected or cancelled order gives its stock back.
            if (in_array($status, ['rejected', 'cancelled'])) {
                foreach ($order->items as $item) {
                    $product = Product::withTrashed()->whereKey($item->product_id)->lockForUpdate()->firstOrFail();
                    $product->quantity += $item->quantity;
                    if ($product->status === 'out_of_stock') {
                        $product->status = 'available';
                    }
                    $product->save();
                }
            }
        });

        $order->refresh();
        $order->user->notify(new SiteNotification('Order '.$order->status, "Your order {$order->order_number} has been {$order->status}.", route('orders.show', $order)));

        return back()->with('success', 'Order '.$order->status.'.');
    }
}
