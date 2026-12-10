<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class SavedProductController extends Controller
{
    public function index(Request $request)
    {
        return view('saved', ['products' => $request->user()->savedProducts()->fromActiveSource()->where('status', '!=', 'hidden')->with('images')->get()]);
    }

    public function toggle(Request $request, Product $product)
    {
        $change = $request->user()->savedProducts()->toggle($product->id);

        return back()->with('success', $change['attached'] ? 'Tool saved.' : 'Tool removed from your saved list.');
    }
}
