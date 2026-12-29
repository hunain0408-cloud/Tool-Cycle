<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\SiteNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReliabilityTest extends TestCase
{
    use RefreshDatabase;

    private array $address = ['name' => 'Ali', 'phone' => '03001234567', 'city' => 'Karachi', 'address' => 'Saddar'];

    private function product(?User $seller = null, int $quantity = 5): Product
    {
        $category = Category::firstOrCreate(['slug' => 'power-tools'], ['name' => 'Power Tools']);
        $product = new Product(['category_id' => $category->id, 'title' => 'Drill', 'description' => 'Good', 'condition' => 'used', 'price' => 4000, 'quantity' => $quantity, 'city' => 'Karachi', 'status' => 'available']);
        $product->seller_id = $seller?->id;
        $product->save();
        $product->images()->create(['path' => 'products/a.jpg', 'sort_order' => 1]);

        return $product;
    }

    private function seller(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'seller'])->save();
        $user->sellerProfile()->make(['profession' => 'shop_owner', 'shop_name' => 'Demo Shop', 'whatsapp' => '03001234567', 'city' => 'Karachi', 'address' => 'X'])->forceFill(['status' => 'approved'])->save();

        return $user;
    }

    public function test_sending_the_same_checkout_twice_creates_one_order(): void
    {
        $product = $this->product();
        $customer = User::factory()->create();
        $form = [...$this->address, 'checkout_token' => (string) Str::uuid()];
        $this->actingAs($customer)->post("/products/{$product->slug}/cart");
        $this->get('/checkout')->assertSee('name="checkout_token"', false);

        $first = $this->post('/checkout', $form)->headers->get('Location');
        $this->post('/checkout', $form)->assertRedirect($first);
        $this->assertSame(1, Order::count());
        $this->assertSame(4, $product->fresh()->quantity);
        $this->assertSame(1, $customer->notifications()->count());

        // The token of one customer shows nothing to another customer.
        $this->actingAs(User::factory()->create())->post('/checkout', $form)->assertSessionHasErrors('cart');

        // New cart items still make a new order, even from an old checkout page.
        $this->actingAs($customer)->post("/products/{$product->slug}/cart");
        $this->post('/checkout', $form);
        $this->assertSame(2, Order::count());
    }

    public function test_emails_are_sent_after_the_page_and_in_app_messages_at_once(): void
    {
        $notification = new SiteNotification('A', 'B', 'https://toolcycle.store');
        $this->assertSame(['database' => 'sync', 'mail' => 'deferred'], $notification->viaConnections());

        $this->post('/contact', ['type' => 'general_query', 'name' => 'Ali', 'email' => 'ali@example.com', 'subject' => 'Help', 'details' => 'Question']);
        $sent = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
        $this->assertStringContainsString('ToolCycle', $sent[0]->getOriginalMessage()->getSubject());
    }

    // Every list has several rows here, so a page with an N+1 query fails (see AppServiceProvider).
    public function test_pages_load_related_records_together(): void
    {
        $customer = User::factory()->create();
        $sellers = [$this->seller(), $this->seller(), $customer];
        foreach ($sellers as $seller) {
            $products = [$this->product($seller), $this->product($seller)];
            foreach ($products as $product) {
                $chat = Conversation::create(['product_id' => $product->id, 'buyer_id' => $seller->is($customer) ? $sellers[0]->id : $customer->id, 'seller_id' => $seller->id]);
                foreach ([$chat->buyer_id, $chat->seller_id] as $sender) {
                    $message = new Message(['body' => 'Hi']);
                    $message->forceFill(['conversation_id' => $chat->id, 'sender_id' => $sender])->save();
                }
                $customer->savedProducts()->attach($product->id);
            }
        }
        foreach ([1, 2] as $round) {
            $this->actingAs($customer);
            foreach ([$this->product(), $this->product()] as $product) {
                $this->post("/products/{$product->slug}/cart");
            }
            $round === 1 && $this->post('/checkout', $this->address);
        }
        foreach ([1, 2] as $number) {
            $ticket = new Ticket(['type' => 'seller_report', 'name' => 'Ali', 'email' => 'a@example.com', 'subject' => 'S', 'details' => 'D', 'reported_seller_id' => $sellers[0]->id]);
            $ticket->token = "TKT-{$number}";
            $ticket->save();
        }

        $order = Order::firstOrFail()->order_number;
        $chat = Conversation::firstOrFail()->id;
        $slug = Product::where('seller_id', $sellers[0]->id)->value('slug');
        $pages = ['/', '/shop', "/products/{$slug}", '/contact', '/dashboard', '/manage/products', '/saved', '/cart', '/cart/summary', '/checkout', '/orders', "/orders/{$order}", '/chats', "/chats/{$chat}", "/chats/{$chat}/messages", '/notifications'];
        foreach ($pages as $url) {
            $this->withoutExceptionHandling()->get($url)->assertOk();
        }

        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin);
        foreach (['/admin', '/admin/customers', '/admin/sellers', "/admin/sellers/{$sellers[0]->id}", '/admin/categories', '/admin/all-orders', '/admin/tickets', '/manage/products', "/orders/{$order}"] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
