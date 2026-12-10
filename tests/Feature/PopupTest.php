<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Notifications\SiteNotification;
use App\Support\WhatsNew;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PopupTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'customer'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();
        if ($role === 'seller') {
            $user->sellerProfile()->make([
                'profession' => 'shop_owner',
                'shop_name' => 'Demo Shop',
                'whatsapp' => '03001234567',
                'city' => 'Karachi',
                'address' => 'Saddar',
            ])->forceFill(['status' => 'approved'])->save();
        }

        return $user;
    }

    private function product(array $changes = [], ?User $seller = null, ?Category $category = null): Product
    {
        $category ??= Category::firstOrCreate(['slug' => 'power-tools'], ['name' => 'Power Tools']);
        $product = new Product(array_merge([
            'category_id' => $category->id,
            'title' => 'Cordless Drill',
            'description' => 'Working condition',
            'condition' => 'used',
            'price' => 4500,
            'quantity' => 1,
            'city' => 'Karachi',
            'status' => 'available',
        ], $changes));
        $product->seller_id = $seller?->id;
        $product->approval_status = $changes['approval_status'] ?? 'approved';
        $product->save();

        return $product;
    }

    private function extractModal(string $html, string $id): string
    {
        $pos = strpos($html, "id=\"{$id}\"");
        $this->assertNotFalse($pos, "Modal #{$id} not found in HTML.");

        return substr($html, $pos);
    }

    public function test_whats_new_popup_shows_new_products_and_categories_for_returning_user_and_hides_after_dismiss(): void
    {
        $customer = $this->user();
        $oldCategory = Category::create(['name' => 'Hand Tools', 'slug' => 'hand-tools']);
        $oldCategory->forceFill(['created_at' => now()->subHours(4)])->save();
        $oldProduct = $this->product(['title' => 'Old Hammer'], null, $oldCategory);
        $oldProduct->forceFill(['created_at' => now()->subHours(4)])->save();

        // First visit initializes last_seen_at silently without showing old items.
        $this->actingAs($customer)
            ->get('/')
            ->assertOk()
            ->assertDontSee('id="whatsNewModal"', false);
        $this->assertNotNull($customer->fresh()->last_seen_at);

        // Simulate user's previous visit was 2 hours ago; new category and products were added since then.
        $customer->forceFill(['last_seen_at' => now()->subHours(2)])->save();
        $newCategory = Category::create(['name' => 'Welding Tools', 'slug' => 'welding-tools']);
        $this->product(['title' => 'Inverter Welder', 'price' => 12500], null, $newCategory);

        // User's own product and pending/hidden products must NOT appear inside the popup.
        $this->product(['title' => 'My Own Wrench', 'approval_status' => 'approved'], $customer, $newCategory);
        $this->product(['title' => 'Pending Saw', 'approval_status' => 'pending'], $this->user(), $newCategory);
        $this->product(['title' => 'Hidden Grinder', 'status' => 'hidden'], null, $newCategory);

        $response = $this->actingAs($customer)->get('/')->assertOk();
        $modalHtml = $this->extractModal($response->getContent(), 'whatsNewModal');

        $this->assertStringContainsString('New since your last visit', $modalHtml);
        $this->assertStringContainsString('Welding Tools', $modalHtml);
        $this->assertStringContainsString('Inverter Welder', $modalHtml);
        $this->assertStringNotContainsString('Hand Tools', $modalHtml);
        $this->assertStringNotContainsString('Old Hammer', $modalHtml);
        $this->assertStringNotContainsString('My Own Wrench', $modalHtml);
        $this->assertStringNotContainsString('Pending Saw', $modalHtml);
        $this->assertStringNotContainsString('Hidden Grinder', $modalHtml);

        // Dismiss updates last_seen_at so the popup does not show again until something new is added.
        $this->postJson('/whats-new/dismiss')->assertOk()->assertJsonPath('ok', true);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('id="whatsNewModal"', false);
    }

    public function test_whats_new_popup_shows_customer_product_once_admin_approves_it(): void
    {
        $admin = $this->user('admin');
        $sellerCustomer = $this->user('customer');
        $visitor = $this->user('customer');

        $category = Category::create(['name' => 'Measuring Tools', 'slug' => 'measuring-tools']);
        $category->forceFill(['created_at' => now()->subHours(4)])->save();

        // Customer submitted product before visitor's last visit, still pending.
        $pending = $this->product(['title' => 'Laser Level', 'approval_status' => 'pending'], $sellerCustomer, $category);
        $pending->forceFill(['created_at' => now()->subHours(3)])->save();

        $visitor->forceFill(['last_seen_at' => now()->subHour()])->save();

        // Not visible yet because it is pending.
        $this->actingAs($visitor)->get('/')->assertDontSee('id="whatsNewModal"', false);

        // Admin approves it now (setting approved_at = now()).
        $this->actingAs($admin)->patch("/admin/products/{$pending->slug}/review", ['approval_status' => 'approved']);
        $this->assertNotNull($pending->fresh()->approved_at);

        // Visitor now sees the newly approved product in the popup.
        $response = $this->actingAs($visitor)->get('/')->assertOk();
        $modalHtml = $this->extractModal($response->getContent(), 'whatsNewModal');
        $this->assertStringContainsString('Laser Level', $modalHtml);

        // Admin never sees the storefront "New since your last visit" popup.
        $this->actingAs($admin)->get('/')->assertOk()->assertDontSee('id="whatsNewModal"', false);
    }

    public function test_whats_new_popup_works_for_returning_guests_via_cookie_and_skips_auth_pages(): void
    {
        $this->product(['title' => 'Impact Driver']);

        // First-time guest receives visit cookie and no popup.
        $this->get('/')
            ->assertOk()
            ->assertCookie(WhatsNew::COOKIE_NAME)
            ->assertDontSee('id="whatsNewModal"', false);

        // Returning guest whose last visit was 2 hours ago sees the new tool on storefront pages.
        $this->withCookie(WhatsNew::COOKIE_NAME, now()->subHours(2)->toIso8601String())
            ->get('/')
            ->assertOk()
            ->assertSee('id="whatsNewModal"', false)
            ->assertSee('Impact Driver');

        // Auth pages must not interrupt login/register with the popup.
        $this->withCookie(WhatsNew::COOKIE_NAME, now()->subHours(2)->toIso8601String())
            ->get('/login')
            ->assertOk()
            ->assertDontSee('id="whatsNewModal"', false);

        // Dismissing as guest queues an updated cookie.
        $this->postJson('/whats-new/dismiss')
            ->assertOk()
            ->assertCookie(WhatsNew::COOKIE_NAME);
    }

    public function test_admin_unread_notifications_popup_dismisses_reappears_on_new_alert_and_marks_all_read(): void
    {
        $admin = $this->user('admin');
        $customer = $this->user('customer');

        // Non-admin cannot hit admin popup dismiss endpoint.
        $this->actingAs($customer)->postJson('/notifications/dismiss-popup')->assertForbidden();

        // Admin with zero unread notifications does not see the popup.
        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertDontSee('id="adminNotificationsModal"', false);

        // Send an unread notification to the admin.
        $admin->notify(new SiteNotification('New order #TC-1001', 'Ali placed an order for Rs. 4,500.', route('admin.orders'), email: false));

        // Opening the admin panel displays the unread notifications popup.
        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('id="adminNotificationsModal"', false)
            ->assertSee('New order #TC-1001');

        // Opening the dedicated /notifications page should NOT show the popup on top of the list.
        $this->get('/notifications')
            ->assertOk()
            ->assertDontSee('id="adminNotificationsModal"', false)
            ->assertSee('Mark all as read');

        // Dismissing ("Later") hides the popup for current unread batch across admin pages.
        $this->postJson('/notifications/dismiss-popup')->assertOk()->assertJsonPath('ok', true);
        $this->get('/admin')->assertOk()->assertDontSee('id="adminNotificationsModal"', false);

        // When a brand-new unread notification arrives, the popup reappears.
        $admin->notify(new SiteNotification('New seller request', 'Sana wants to sell on ToolCycle.', route('admin.sellers'), email: false));
        $this->get('/admin')
            ->assertOk()
            ->assertSee('id="adminNotificationsModal"', false)
            ->assertSee('New seller request');

        // Marking all as read clears all unread notifications and stops the popup.
        $this->post('/notifications/mark-all-read')->assertSessionHas('success');
        $this->assertSame(0, $admin->fresh()->unreadNotifications()->count());
        $this->get('/admin')->assertOk()->assertDontSee('id="adminNotificationsModal"', false);
    }
}
