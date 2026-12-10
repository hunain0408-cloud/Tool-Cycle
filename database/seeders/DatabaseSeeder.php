<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! config('toolcycle.seed_password')) {
            throw new RuntimeException('Set SEED_PASSWORD in the .env file before seeding.');
        }

        $names = ['Power Tools', 'Hand Tools', 'Electrical Tools', 'Plumbing Tools', 'Carpentry Tools', 'Workshop Tools', 'Gardening Tools', 'Measuring Tools'];
        foreach ($names as $name) {
            Category::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'icon' => config('toolcycle.category_icons')[Str::slug($name)] ?? 'tools'],
            );
        }

        $this->user('ToolCycle Admin', config('toolcycle.admin_email'), 'admin');

        // Set SEED_DEMO=false to skip the fictional sample data.
        if (! config('toolcycle.seed_demo')) {
            return;
        }

        $customer = $this->user('Sample Customer', 'customer@toolcycle.test', 'customer', '03001112233');
        $owners = [
            'customer' => $customer,
            'shop' => $this->seller('Sample Shop Owner', 'shop@toolcycle.test', 'Demo Tools Corner', 'Karachi', 'approved'),
        ];
        $this->seller('Sample Pending Shop', 'pending@toolcycle.test', 'Al-Madina Hardware', 'Multan', 'pending');

        // Sample products are kept in database/data/products.json. The owner is store, shop or customer.
        foreach (File::json(database_path('data/products.json')) as $item) {
            // Running the seeder again only adds sample products that do not exist yet.
            if (Product::withTrashed()->where('title', $item['title'])->exists()) {
                continue;
            }

            $owner = $owners[$item['owner']] ?? null;
            $product = new Product([
                'title' => $item['title'],
                'category_id' => Category::where('slug', $item['category'])->firstOrFail()->id,
                'description' => "Pre-owned {$item['title']} in working order. Sample listing for demonstration.",
                'condition' => $item['condition'],
                'price' => $item['price'],
                'quantity' => $item['quantity'],
                'city' => $owner?->sellerProfile?->city ?? 'Karachi',
                'contact_whatsapp' => $item['owner'] === 'customer' ? '03001112233' : null,
                'status' => 'available',
            ]);
            $product->seller_id = $owner?->id;
            $product->is_featured = $item['featured'] ?? false;
            $product->approval_status = $item['approval_status'] ?? 'approved';
            $product->save();

            if (! empty($item['image'])) {
                Storage::disk('public')->put("products/{$item['image']}", File::get(database_path("data/images/{$item['image']}")));
                $product->images()->create(['path' => "products/{$item['image']}"]);
            }
        }
    }

    private function user(string $name, string $email, string $role, ?string $phone = null): User
    {
        $user = User::firstOrNew(['email' => $email]);

        if (! $user->exists) {
            $user->forceFill([
                'name' => $name,
                'phone' => $phone,
                'password' => config('toolcycle.seed_password'),
                'role' => $role,
                'email_verified_at' => now(),
            ])->save();
        }

        return $user;
    }

    private function seller(string $name, string $email, string $shop, string $city, string $status): User
    {
        $user = $this->user($name, $email, 'seller');
        if ($user->sellerProfile) {
            return $user;
        }

        $user->sellerProfile()->make()->forceFill([
            'profession' => 'shop_owner',
            'shop_name' => $shop,
            'whatsapp' => '03000000000',
            'city' => $city,
            'address' => 'Sample address',
            'status' => $status,
        ])->save();

        return $user->load('sellerProfile');
    }
}
