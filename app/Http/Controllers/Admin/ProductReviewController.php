<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Notifications\SiteNotification;
use Illuminate\Http\Request;

class ProductReviewController extends Controller
{
    public function __invoke(Request $request, Product $product)
    {
        $data = $request->validate([
            'approval_status' => ['required', 'in:approved,rejected'],
            'approval_note' => ['nullable', 'string', 'max:255'],
        ]);

        $note = $data['approval_note'] ?? null;
        $product->forceFill([
            'approval_status' => $data['approval_status'],
            'approval_note' => $note,
            'approved_at' => $data['approval_status'] === 'approved' ? now() : null,
        ])->save();

        if ($product->seller) {
            $message = $data['approval_status'] === 'approved'
                ? "Your listing \"{$product->title}\" has been approved and is now live on ToolCycle."
                : "Your listing \"{$product->title}\" was rejected.".($note ? " Reason: {$note}" : '');
            $url = $data['approval_status'] === 'approved' ? route('products.show', $product) : route('dashboard');
            $product->seller->notify(new SiteNotification('Product '.$data['approval_status'], $message, $url));
        }

        return back()->with('success', "Product {$data['approval_status']}.");
    }
}
