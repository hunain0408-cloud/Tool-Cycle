<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    private function seller(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'seller'])->save();
        $user->sellerProfile()->make(['profession' => 'shop_owner', 'shop_name' => 'Demo Shop', 'whatsapp' => '03001234567', 'city' => 'Karachi', 'address' => 'X'])
            ->forceFill(['status' => 'approved'])->save();

        return $user;
    }

    private function product(?User $seller = null): Product
    {
        $category = Category::firstOrCreate(['slug' => 'power-tools'], ['name' => 'Power Tools']);
        $product = new Product([
            'category_id' => $category->id,
            'title' => 'Angle Grinder',
            'description' => 'Good condition',
            'condition' => 'used',
            'price' => 3500,
            'quantity' => 1,
            'city' => 'Karachi',
            'status' => 'available',
        ]);
        $product->seller_id = $seller?->id;
        $product->save();

        return $product;
    }

    public function test_buyer_and_seller_can_chat_poll_and_mark_sold_with_strict_privacy(): void
    {
        $seller = $this->seller();
        $buyer = User::factory()->create();
        $outsider = User::factory()->create();
        $storeProduct = $this->product();
        $sellerProduct = $this->product($seller);

        // Store products do not have seller chats; sellers cannot chat with themselves.
        $this->actingAs($buyer)->post("/products/{$storeProduct->slug}/chat")->assertForbidden();
        $this->actingAs($seller)->post("/products/{$sellerProduct->slug}/chat")->assertRedirect('/chats');

        // One conversation per buyer and product.
        $this->actingAs($buyer)->post("/products/{$sellerProduct->slug}/chat")->assertRedirect();
        $this->actingAs($buyer)->post("/products/{$sellerProduct->slug}/chat")->assertRedirect();
        $this->assertSame(1, Conversation::count());

        $conversation = Conversation::firstOrFail();

        // Only the two participants can view or post.
        $this->actingAs($outsider)->get("/chats/{$conversation->id}")->assertForbidden();
        $this->actingAs($outsider)->getJson("/chats/{$conversation->id}/messages")->assertForbidden();
        $this->actingAs($outsider)->postJson("/chats/{$conversation->id}/messages", ['body' => 'Hi'])->assertForbidden();

        // Buyer sends "Is this still available?"
        $this->actingAs($buyer)->postJson("/chats/{$conversation->id}/messages", ['body' => 'Is this still available?'])
            ->assertOk()
            ->assertJsonPath('message.body', 'Is this still available?');

        // Seller sees it in inbox and polls messages.
        $this->actingAs($seller)->get('/chats')->assertOk()->assertSee('Angle Grinder');
        $this->getJson("/chats/{$conversation->id}/messages?after=0")
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('product_status', 'available');

        // Seller marks item as sold from inside the chat.
        $this->patch("/chats/{$conversation->id}/mark-sold")->assertRedirect();
        $this->assertSame('sold', $sellerProduct->fresh()->status);

        // Buyer immediately sees sold status via polling.
        $this->actingAs($buyer)->getJson("/chats/{$conversation->id}/messages?after=0")
            ->assertOk()
            ->assertJsonPath('product_status', 'sold');
    }
}
