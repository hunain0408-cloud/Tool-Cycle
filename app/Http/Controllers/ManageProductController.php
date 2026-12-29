<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Notifications\SiteNotification;
use App\Security\PhotoStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

// Used by sellers and customers for their own products, and by the admin for every product.
class ManageProductController extends Controller
{
    private const MAX_IMAGES = 5;

    public function index(Request $request)
    {
        $user = $request->user();
        $products = Product::with('images', 'seller.sellerProfile', 'category')->latest();

        if (! $user->isAdmin()) {
            $products->where('seller_id', $user->id);
        } else {
            $source = $request->query('source');
            $approval = $request->query('approval');
            $sellerId = $request->query('seller');

            $products
                ->when($source === 'store', fn ($q) => $q->whereNull('seller_id'))
                ->when($source === 'sellers', fn ($q) => $q->whereNotNull('seller_id'))
                ->when($approval && in_array($approval, array_keys(Product::APPROVAL_STATUSES), true), fn ($q) => $q->where('approval_status', $approval))
                ->when($sellerId, fn ($q) => $q->where('seller_id', $sellerId));
        }

        return view('manage.index', [
            'products' => $products->paginate(15)->withQueryString(),
            'pendingCount' => $user->isAdmin() ? Product::where('approval_status', 'pending')->count() : 0,
        ]);
    }

    public function create()
    {
        return $this->form(new Product(['quantity' => 1, 'status' => 'available']));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $this->validated($request, $user);

        $photos = $this->savePhotos($request);
        $product = new Product($data);
        $product->seller_id = $user->isAdmin() ? null : $user->id; // null means Our Store
        $product->is_featured = $user->isAdmin() && $request->boolean('is_featured');
        $product->approval_status = $user->isCustomer() ? 'pending' : 'approved';
        $product->save();
        $this->attachPhotos($product, $photos);

        if ($user->isCustomer()) {
            $this->askForApproval($user, $product);

            return redirect()->route('manage.products.index')->with('success', 'Product submitted! It will go live once approved by our team.');
        }

        if (! $user->isAdmin()) {
            Notification::send(User::where('role', 'admin')->get(), new SiteNotification(
                'New product listed', "{$user->name} listed \"{$product->title}\".", route('admin.sellers.show', $user), email: false,
            ));
        }

        return redirect()->route('manage.products.index')->with('success', 'Product listed.');
    }

    public function edit(Request $request, Product $product)
    {
        $this->authorizeProduct($request, $product);

        return $this->form($product);
    }

    public function update(Request $request, Product $product)
    {
        $this->authorizeProduct($request, $product);
        $user = $request->user();
        $data = $this->validated($request, $user);

        $removing = $product->images()->whereIn('id', (array) $request->input('remove_images', []))->get();
        $total = $product->images()->count() - $removing->count() + count($request->file('images', []));

        if ($total > self::MAX_IMAGES) {
            throw ValidationException::withMessages(['images' => 'A product can have at most '.self::MAX_IMAGES.' images.']);
        }

        $photos = $this->savePhotos($request);
        $product->fill($data);
        if ($user->isAdmin()) {
            $product->is_featured = $request->boolean('is_featured');
        }
        // Customers need a new approval when the content changes. Price, stock and city may change freely.
        $contentChanged = $photos !== [] || $removing->isNotEmpty()
            || $product->isDirty(['title', 'description', 'category_id', 'condition', 'contact_whatsapp']);
        $needsApproval = $user->isCustomer()
            && ($product->approval_status === 'rejected' || ($product->approval_status === 'approved' && $contentChanged));
        if ($needsApproval) {
            $product->forceFill(['approval_status' => 'pending', 'approval_note' => null, 'approved_at' => null]);
        }
        $product->save();

        foreach ($removing as $image) {
            Storage::disk('public')->delete($image->path);
            $image->delete();
        }

        $this->attachPhotos($product, $photos);

        if ($needsApproval) {
            $this->askForApproval($user, $product);

            return redirect()->route('manage.products.index')->with('success', 'Product updated. It will be live again once our team approves the changes.');
        }

        return redirect()->route('manage.products.index')->with('success', 'Product updated.');
    }

    public function status(Request $request, Product $product)
    {
        $this->authorizeProduct($request, $product);
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Product::STATUSES))]]);

        if ($data['status'] === 'available' && (int) $product->quantity === 0) {
            return back()->with('error', 'Please edit the product and increase its quantity first.');
        }

        $product->update($data);

        return back()->with('success', 'Status changed to '.Product::STATUSES[$product->status].'.');
    }

    public function soldOne(Request $request, Product $product)
    {
        $this->authorizeProduct($request, $product);

        // The row is locked while it changes, so a sale at the same moment is not lost.
        $product = DB::transaction(function () use ($product) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            if ($locked->quantity > 0) {
                $locked->update(['quantity' => $locked->quantity - 1]);
            }

            return $locked;
        });

        return back()->with('success', "Stock updated. {$product->quantity} left.");
    }

    public function destroy(Request $request, Product $product)
    {
        $this->authorizeProduct($request, $product);
        $product->delete();

        return back()->with('success', 'Product deleted.');
    }

    private function form(Product $product)
    {
        return view('manage.form', ['product' => $product, 'categories' => Category::orderBy('name')->get()]);
    }

    private function authorizeProduct(Request $request, Product $product): void
    {
        abort_unless($product->isManagedBy($request->user()), 403);
    }

    private function validated(Request $request, User $user): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:150'],
            'category_id' => ['required_without:new_category', 'nullable', 'exists:categories,id'],
            'new_category' => ['nullable', 'string', 'min:2', 'max:60'],
            'description' => ['required', 'string', 'max:5000'],
            'condition' => ['required', Rule::in(array_keys(Product::CONDITIONS))],
            'price' => ['required', 'integer', 'min:1', 'max:100000000'],
            'quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'city' => ['required', Rule::in(config('toolcycle.cities'))],
            'area' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(array_keys(Product::STATUSES))],
            'contact_whatsapp' => [$user->isCustomer() ? 'required' : 'nullable', 'regex:/^(\+?92|0)3\d{9}$/'],
            'images' => ['nullable', 'array', 'max:'.self::MAX_IMAGES],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];

        $data = $request->validate($rules, [
            'contact_whatsapp.regex' => 'Enter a Pakistani mobile number, for example 03001234567.',
            'category_id.required_without' => 'Please choose a category or enter a new category name.',
        ]);

        if (! empty($data['new_category'])) {
            $name = Str::title(trim($data['new_category']));
            $slug = Str::slug($name);
            $category = Category::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'icon' => config('toolcycle.category_icons')[$slug] ?? 'tools'],
            );
            $data['category_id'] = $category->id;
        }

        unset($data['images'], $data['new_category']);

        return $data;
    }

    private function askForApproval(User $customer, Product $product): void
    {
        Notification::send(User::where('role', 'admin')->get(), new SiteNotification(
            'Customer tool pending approval',
            "{$customer->name} submitted \"{$product->title}\" for approval.",
            route('manage.products.index', ['approval' => 'pending']),
        ));
    }

    // Photos are converted before the product is saved, so an unreadable photo stops the whole form.
    private function savePhotos(Request $request): array
    {
        return array_map(fn ($file) => PhotoStore::save($file, 'products'), $request->file('images', []));
    }

    private function attachPhotos(Product $product, array $paths): void
    {
        $next = (int) $product->images()->max('sort_order') + 1;
        foreach ($paths as $path) {
            $product->images()->create(['path' => $path, 'sort_order' => $next++]);
        }
    }
}
