<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\SiteNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use RefreshDatabase;

    private array $address = ['name' => 'Ali', 'phone' => '03001234567', 'city' => 'Karachi', 'address' => 'Saddar'];

    private function product(array $changes = [], ?User $seller = null): Product
    {
        $category = Category::firstOrCreate(['slug' => 'power-tools'], ['name' => 'Power Tools']);
        $product = new Product(array_merge(['category_id' => $category->id, 'title' => 'Drill', 'description' => 'Good', 'condition' => 'used', 'price' => 4000, 'quantity' => 2, 'city' => 'Karachi', 'status' => 'available'], $changes));
        $product->seller_id = $seller?->id;
        $product->save();

        return $product;
    }

    private function user(string $role = 'customer'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();
        if ($role === 'seller') {
            $user->sellerProfile()->make(['profession' => 'shop_owner', 'shop_name' => 'Demo Shop', 'whatsapp' => '03001234567', 'city' => 'Karachi', 'address' => 'X'])->forceFill(['status' => 'approved'])->save();
        }

        return $user;
    }

    public function test_every_public_page_opens(): void
    {
        $this->product();
        $this->product([], $this->user('seller'));
        foreach (['/', '/shop', '/shop?source=store', '/contact', '/contact?type=seller_report', '/about', '/faq', '/privacy', '/terms', '/credits', '/login', '/register?type=seller'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_guest_must_log_in_to_order(): void
    {
        $product = $this->product();
        $this->post("/products/{$product->slug}/cart")->assertRedirect('/login');
        $this->get('/checkout')->assertRedirect('/login');
    }

    public function test_customer_orders_and_stock_is_reduced_then_returned_on_rejection(): void
    {
        $admin = $this->user('admin');
        $customer = $this->user();
        $product = $this->product();
        $this->actingAs($customer);
        $this->get('/cart')->assertOk();
        $this->post("/products/{$product->slug}/cart")->assertSessionHas('success');
        $this->post("/products/{$product->slug}/cart")->assertSessionHas('success');
        $this->post("/products/{$product->slug}/cart")->assertSessionHas('error');
        $this->get('/cart')->assertOk()->assertSee('8,000');
        $this->get('/checkout')->assertOk();
        $this->post('/checkout', $this->address);

        $order = Order::firstOrFail();
        $this->get("/orders/{$order->order_number}")->assertOk();
        $this->get('/orders')->assertOk();
        $this->assertSame(8000, (int) $order->total);
        $this->assertSame('out_of_stock', $product->fresh()->status);
        $this->assertSame(0, $customer->cartItems()->count());
        $this->assertSame(1, $admin->notifications()->count());

        $this->actingAs($this->user())->get("/orders/{$order->order_number}")->assertForbidden();
        $this->actingAs($admin)->get('/admin/all-orders')->assertOk();
        $this->patch("/admin/all-orders/{$order->order_number}", ['status' => 'delivered'])->assertSessionHasErrors('status');
        $this->patch("/admin/all-orders/{$order->order_number}", ['status' => 'rejected']);
        $this->assertSame(2, (int) $product->fresh()->quantity);
        $this->assertSame('available', $product->fresh()->status);
        $this->patch("/admin/all-orders/{$order->order_number}", ['status' => 'rejected'])->assertSessionHasErrors('status');
        $this->assertSame(2, (int) $product->fresh()->quantity);
    }

    public function test_checkout_fails_when_stock_is_gone(): void
    {
        $product = $this->product();
        $this->actingAs($this->user())->post("/products/{$product->slug}/cart");
        $product->update(['quantity' => 0]);
        $this->post('/checkout', $this->address)->assertSessionHasErrors('cart');
        $this->assertSame(0, Order::count());
    }

    public function test_seller_products_cannot_enter_the_cart(): void
    {
        $product = $this->product([], $this->user('seller'));
        $customer = $this->user();
        $this->actingAs($customer)->post("/products/{$product->slug}/cart")->assertSessionHas('error');
        $this->assertSame(0, $customer->cartItems()->count());
    }

    public function test_one_customer_cannot_change_another_cart(): void
    {
        $product = $this->product();
        $owner = $this->user();
        $this->actingAs($owner)->post("/products/{$product->slug}/cart");
        $item = $owner->cartItems()->firstOrFail();
        $this->actingAs($this->user())->delete("/cart/{$item->id}")->assertForbidden();
    }

    public function test_saved_tools(): void
    {
        $product = $this->product();
        $user = $this->user();
        $this->actingAs($user)->post("/products/{$product->slug}/save");
        $this->get('/saved')->assertOk()->assertSee('Drill');
        $this->post("/products/{$product->slug}/save");
        $this->assertSame(0, $user->savedProducts()->count());
    }

    public function test_guest_ticket_gets_a_token_and_seller_report_needs_proof(): void
    {
        Storage::fake('local');
        $admin = $this->user('admin');
        $seller = $this->user('seller');
        $form = ['type' => 'general_query', 'name' => 'Ali', 'email' => 'ali@example.com', 'subject' => 'Help', 'details' => 'Question'];
        $this->post('/contact', $form)->assertSessionHas('success');
        $this->assertStringStartsWith('TKT-', Ticket::firstOrFail()->token);

        $report = [...$form, 'type' => 'seller_report', 'reported_seller_id' => $seller->id];
        $this->post('/contact', $report)->assertSessionHasErrors('proof');
        $this->post('/contact', [...$report, 'proof' => UploadedFile::fake()->image('proof.jpg')])->assertSessionHas('success');

        $ticket = Ticket::where('type', 'seller_report')->firstOrFail();
        $this->get("/admin/tickets/{$ticket->token}/proof")->assertRedirect('/login');
        $this->actingAs($admin)->get('/admin/tickets')->assertOk()->assertSee($ticket->token);
        $this->get("/admin/tickets/{$ticket->token}/proof")->assertOk();
        $this->patch("/admin/tickets/{$ticket->token}", ['status' => 'closed', 'admin_reply' => 'Done'])->assertSessionHas('success');
        $this->delete("/admin/tickets/{$ticket->token}");
        $this->assertSame(1, Ticket::count());
    }

    public function test_assistant_understands_price_and_roman_urdu(): void
    {
        $this->product(['title' => 'Claw Hammer', 'price' => 700]);
        $this->product(['title' => 'Big Drill', 'price' => 15000]);
        $this->postJson('/assistant', ['question' => 'mujhe hathori chahiye'])->assertJsonPath('products.0.title', 'Claw Hammer');
        $this->postJson('/assistant', ['question' => 'drill under 10k'])->assertJsonMissing(['title' => 'Big Drill']);
        $this->postJson('/assistant', ['question' => 'chainsaw'])->assertJsonCount(0, 'products')->assertJsonPath('request_url', fn ($url) => str_contains($url, 'product_request'));
    }

    public function test_only_admin_can_feature_a_product(): void
    {
        $seller = $this->user('seller');
        $product = $this->product([], $seller);
        $form = [...$product->only('title', 'category_id', 'description', 'condition', 'price', 'quantity', 'city', 'status'), 'is_featured' => 1];
        $this->actingAs($seller)->put("/manage/products/{$product->slug}", $form);
        $this->assertFalse($product->fresh()->is_featured);
        $this->actingAs($this->user('admin'))->put("/manage/products/{$product->slug}", $form);
        $this->assertTrue($product->fresh()->is_featured);
    }

    public function test_cart_json_drawer_and_assistant_greetings_with_images(): void
    {
        Storage::fake('public');
        $product = $this->product(['title' => 'Cordless Drill']);
        $product->images()->create(['path' => 'products/drill.jpg', 'sort_order' => 1]);
        $customer = $this->user();

        $this->actingAs($customer)
            ->postJson("/products/{$product->slug}/cart")
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('total', 4000)
            ->assertJsonPath('items.0.title', 'Cordless Drill');

        $this->getJson('/cart/summary')->assertOk()->assertJsonPath('count', 1);

        $this->postJson('/assistant', ['question' => 'kaisi ho'])
            ->assertOk()
            ->assertJsonCount(0, 'products')
            ->assertJsonPath('request_url', null);

        $this->postJson('/assistant', ['question' => 'kaise ho thk hao?'])
            ->assertOk()
            ->assertJsonCount(0, 'products')
            ->assertJsonPath('request_url', null);

        $this->postJson('/assistant', ['question' => 'drill'])
            ->assertOk()
            ->assertJsonPath('products.0.title', 'Cordless Drill')
            ->assertJsonPath('products.0.image', fn ($url) => str_contains((string) $url, 'drill.jpg'));
    }

    public function test_assistant_uses_gemini_without_personal_data(): void
    {
        config(['services.gemini.key' => 'test-gemini-key', 'services.gemini.model' => 'gemini-3.5-flash-lite']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'Yeh raha Bosch Drill Rs. 4,000 mein!']]]]],
            ], 200),
        ]);

        $seller = $this->user('seller');
        $seller->forceFill(['email' => 'secret-seller@example.com'])->save();
        $seller->sellerProfile->forceFill(['whatsapp' => '03009998887'])->save();
        $this->product(['title' => 'Bosch Drill'], $seller);

        $buyer = $this->user('customer');
        $buyer->forceFill(['name' => 'Secret Buyer', 'email' => 'secret-buyer@example.com'])->save();

        $this->actingAs($buyer)
            ->postJson('/assistant', ['question' => 'drill'])
            ->assertOk()
            ->assertJsonPath('ai_powered', true)
            ->assertJsonPath('message', 'Yeh raha Bosch Drill Rs. 4,000 mein!')
            ->assertJsonPath('products.0.title', 'Bosch Drill');

        Http::assertSent(function ($request) {
            $body = json_encode($request->data());

            return $request->hasHeader('x-goog-api-key', 'test-gemini-key')
                && str_contains($body, 'Bosch Drill')
                && ! str_contains($body, 'secret-seller@example.com')
                && ! str_contains($body, '03009998887')
                && ! str_contains($body, 'secret-buyer@example.com')
                && ! str_contains($body, 'Secret Buyer');
        });
    }

    public function test_assistant_falls_back_to_local_search_when_gemini_fails(): void
    {
        config(['services.gemini.key' => 'test-gemini-key', 'services.gemini.model' => 'gemini-3.5-flash-lite']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => 'rate limited'], 429),
        ]);

        $this->product(['title' => 'Bosch Drill']);

        $this->postJson('/assistant', ['question' => 'drill'])
            ->assertOk()
            ->assertJsonPath('ai_powered', false)
            ->assertJsonPath('message', 'Here is what I found:')
            ->assertJsonPath('products.0.title', 'Bosch Drill');
    }

    public function test_admin_order_email_has_open_admin_panel_button_and_login_redirects_to_admin(): void
    {
        Notification::fake();
        $admin = $this->user('admin');
        $customer = $this->user('customer');
        $product = $this->product();

        $this->actingAs($customer)->post("/products/{$product->slug}/cart");
        $this->post('/checkout', $this->address);

        Notification::assertSentTo($admin, SiteNotification::class, function (SiteNotification $notification) use ($admin) {
            $mail = $notification->toMail($admin);

            return $mail->actionText === 'Open Admin Panel'
                && str_contains((string) $mail->actionUrl, '/admin/all-orders?status=pending');
        });

        Notification::assertSentTo($customer, SiteNotification::class, function (SiteNotification $notification) use ($customer) {
            return $notification->toMail($customer)->actionText === 'Open ToolCycle';
        });

        // Clicking the admin link while logged out redirects to login, then returns straight to pending orders.
        $this->post('/logout');
        $this->get('/admin/all-orders?status=pending')->assertRedirect('/login');
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.orders', ['status' => 'pending']));

        // Direct admin login lands on the admin overview.
        $this->post('/logout');
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect('/admin');
    }

    public function test_strict_login_separation_when_admin_domain_is_configured(): void
    {
        config(['toolcycle.admin_domain' => 'admin.toolcycle.store']);
        $admin = $this->user('admin');
        $customer = $this->user('customer');

        // Admin cannot log in on the public storefront domain.
        $this->post('http://toolcycle.store/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // Customer cannot log in on the admin subdomain.
        $this->post('http://admin.toolcycle.store/login', ['email' => $customer->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // Admin login screen on admin subdomain hides storefront chrome.
        $this->get('http://admin.toolcycle.store/login')
            ->assertOk()
            ->assertSee('ToolCycle Admin Portal')
            ->assertDontSee('ToolCycle Assistant');

        // Customer succeeds on storefront; Admin succeeds on admin subdomain.
        $this->post('http://toolcycle.store/login', ['email' => $customer->email, 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($customer);
        $this->post('http://toolcycle.store/logout');

        $this->post('http://admin.toolcycle.store/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect();
        $this->assertAuthenticatedAs($admin);
    }
}
