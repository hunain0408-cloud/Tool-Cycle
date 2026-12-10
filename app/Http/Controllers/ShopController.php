<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function home(Request $request)
    {
        $user = $request->user();
        $showYours = $user && ! $user->isAdmin();
        $yours = $showYours ? $user->products()->with('images', 'category')->latest()->take(8)->get() : collect();

        return view('home', [
            'categories' => Category::withCount(['products' => fn ($query) => $query->listed()])->orderBy('name')->get(),
            'tabs' => [
                'store' => Product::listed()->whereNull('seller_id')->with('images')->orderByDesc('is_featured')->latest()->take(8)->get(),
                'sellers' => Product::listed()->whereNotNull('seller_id')->with('images', 'seller.sellerProfile')->latest()->take(8)->get(),
                ...($showYours ? ['yours' => $yours] : []),
            ],
            'counts' => [
                'store' => Product::listed()->whereNull('seller_id')->count(),
                'sellers' => Product::listed()->whereNotNull('seller_id')->count(),
                ...($showYours ? ['yours' => $user->products()->count()] : []),
            ],
        ]);
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'source' => ['nullable', 'in:store,sellers'],
            'category' => ['nullable', 'string'],
            'condition' => ['nullable', 'string'],
            'city' => ['nullable', 'string'],
            'min' => ['nullable', 'integer', 'min:0'],
            'max' => ['nullable', 'integer', 'min:0'],
            'sort' => ['nullable', 'in:newest,price_low,price_high'],
        ]);
        $f = fn (string $key) => $filters[$key] ?? null;

        $products = Product::listed()->with('images', 'seller.sellerProfile')
            ->when($f('q'), fn ($query, $q) => $query->where(fn ($w) => $w
                ->where('title', 'like', "%{$q}%")->orWhere('description', 'like', "%{$q}%")))
            ->when($f('source') === 'store', fn ($query) => $query->whereNull('seller_id'))
            ->when($f('source') === 'sellers', fn ($query) => $query->whereNotNull('seller_id'))
            ->when($f('category'), fn ($query, $slug) => $query->whereRelation('category', 'slug', $slug))
            ->when($f('condition'), fn ($query, $value) => $query->where('condition', $value))
            ->when($f('city'), fn ($query, $value) => $query->where('city', $value))
            ->when($f('min') !== null, fn ($query) => $query->where('price', '>=', $f('min')))
            ->when($f('max') !== null, fn ($query) => $query->where('price', '<=', $f('max')));

        match ($f('sort')) {
            'price_low' => $products->orderBy('price'),
            'price_high' => $products->orderByDesc('price'),
            default => $products->latest(),
        };

        return view('shop', [
            'products' => $products->paginate(12)->withQueryString(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function show(Request $request, Product $product)
    {
        // Hidden products, and products of inactive sellers, are visible only to their owner and the admin.
        $public = $product->status !== 'hidden' && Product::fromActiveSource()->whereKey($product->id)->exists();
        abort_unless($public || $product->isManagedBy($request->user()), 404);

        return view('product', [
            'product' => $product->load('images', 'category', 'seller.sellerProfile'),
            'related' => Product::listed()->where('category_id', $product->category_id)->whereKeyNot($product->id)->with('images')->take(4)->get(),
        ]);
    }
}
