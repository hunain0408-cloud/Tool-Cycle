<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Notifications\SiteNotification;
use App\Security\OtpCode;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    use RefreshDatabase;

    private function registration(array $changes = []): array
    {
        return array_merge([
            'account_type' => 'customer', 'name' => 'Ali', 'email' => 'Ali@Example.com',
            'password' => 'Strong#123', 'password_confirmation' => 'Strong#123',
        ], $changes);
    }

    private function sellerDetails(): array
    {
        return ['account_type' => 'seller', 'shop_name' => 'Ali Hardware Shop', 'whatsapp' => '03001234567', 'city' => 'Karachi', 'address' => 'Saddar'];
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }

    private function seller(string $status = 'approved'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'seller'])->save();
        $user->sellerProfile()->make(['profession' => 'shop_owner', 'shop_name' => 'Demo Shop', 'whatsapp' => '03001234567', 'city' => 'Karachi', 'address' => 'X'])
            ->forceFill(['status' => $status])->save();

        return $user;
    }

    private function product(?User $seller = null, array $changes = []): Product
    {
        $category = Category::firstOrCreate(['slug' => 'hand-tools'], ['name' => 'Hand Tools']);
        $product = new Product(array_merge(['category_id' => $category->id, 'title' => 'Test Hammer', 'description' => 'Good', 'condition' => 'used', 'price' => 500, 'quantity' => 1, 'city' => 'Karachi', 'status' => 'available'], $changes));
        $product->seller_id = $seller?->id;
        $product->save();

        return $product;
    }

    public function test_registration_lowercases_email_and_requires_verification(): void
    {
        Notification::fake();
        $this->post('/register', $this->registration())->assertRedirect('/dashboard');
        $user = User::where('email', 'ali@example.com')->firstOrFail();
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->get('/dashboard')->assertRedirect('/verify-email');
        $this->post('/logout');
        $this->post('/register', $this->registration(['email' => 'ALI@example.com']))->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'ALI@EXAMPLE.COM', 'password' => 'Strong#123']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_weak_passwords_and_temporary_emails_are_rejected(): void
    {
        foreach (['Sh#1a', 'nocapital#1', 'NOSMALL#1', 'NoNumber#', 'NoSpecial1'] as $password) {
            $this->post('/register', $this->registration(['password' => $password, 'password_confirmation' => $password]))->assertSessionHasErrors('password');
        }
        $this->post('/register', $this->registration(['email' => 'a@mailinator.com']))->assertSessionHasErrors('email');
    }

    public function test_nobody_can_register_as_admin(): void
    {
        $this->post('/register', $this->registration(['account_type' => 'admin']))->assertSessionHasErrors('account_type');
        $this->post('/register', $this->registration(['role' => 'admin']));
        $this->assertSame('customer', User::firstOrFail()->role);
    }

    public function test_seller_must_verify_email_and_be_approved_before_listing(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $this->post('/register', $this->registration($this->sellerDetails()));
        $seller = User::where('role', 'seller')->firstOrFail();
        Notification::assertNotSentTo($admin, SiteNotification::class);

        $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $seller->id, 'hash' => sha1($seller->email)]));
        Notification::assertSentTo($admin, SiteNotification::class);
        $this->get('/dashboard')->assertSee('Confirmation Pending');
        $this->get('/manage/products')->assertRedirect('/dashboard');

        $this->post('/logout'); // one session belongs to one account
        $this->actingAs($admin)->patch("/admin/sellers/{$seller->id}/review", ['status' => 'approved']);
        Notification::assertSentTo($seller, SiteNotification::class);
        $this->post('/logout');
        $this->actingAs($seller->fresh())->get('/manage/products')->assertOk();
    }

    public function test_only_admin_opens_the_admin_panel(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs($this->seller())->get('/admin')->assertForbidden();
        $seller = $this->seller();
        $this->product($seller);
        $this->actingAs($this->admin());
        foreach (['/admin', '/admin/customers', '/admin/sellers', "/admin/sellers/{$seller->id}", '/manage/products', '/dashboard', '/notifications'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_seller_lists_a_product_with_photos_and_admin_is_notified_in_app(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $seller = $this->seller();
        $category = Category::create(['name' => 'Power Tools', 'slug' => 'power-tools']);
        $this->actingAs($seller)->get('/manage/products/create')->assertOk();
        $this->post('/manage/products', [
            'title' => 'Drill', 'category_id' => $category->id, 'description' => 'Works', 'condition' => 'used', 'price' => 4000, 'quantity' => 2,
            'city' => 'Karachi', 'status' => 'available', 'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
        ])->assertRedirect('/manage/products');
        $product = Product::firstOrFail();
        $this->assertSame($seller->id, $product->seller_id);
        $this->assertCount(2, $product->images);
        $this->assertSame(1, $admin->notifications()->count());
        $this->get("/products/{$product->slug}")->assertSee('wa.me/923001234567', false)->assertSee('not responsible');
        $this->get("/manage/products/{$product->slug}/edit")->assertOk();
    }

    public function test_seller_cannot_touch_another_sellers_product(): void
    {
        $product = $this->product($this->seller());
        $this->actingAs($this->seller());
        $this->get("/manage/products/{$product->slug}/edit")->assertForbidden();
        $this->patch("/manage/products/{$product->slug}/status", ['status' => 'sold'])->assertForbidden();
        $this->delete("/manage/products/{$product->slug}")->assertForbidden();
    }

    public function test_last_sale_makes_product_out_of_stock(): void
    {
        $seller = $this->seller();
        $product = $this->product($seller);
        $this->actingAs($seller)->patch("/manage/products/{$product->slug}/sold-one");
        $this->assertSame('out_of_stock', $product->fresh()->status);
        $this->patch("/manage/products/{$product->slug}/status", ['status' => 'available'])->assertSessionHas('error');
    }

    public function test_shop_hides_sold_hidden_and_suspended_seller_products(): void
    {
        $this->product(null, ['title' => 'Visible Saw']);
        $this->product(null, ['title' => 'Sold Saw', 'status' => 'sold']);
        $hidden = $this->product(null, ['title' => 'Hidden Saw', 'status' => 'hidden']);
        $this->product($this->seller('suspended'), ['title' => 'Suspended Saw']);
        $this->get('/shop?q=Saw&source=&min=0&sort=price_low')->assertOk()->assertSee('Visible Saw')
            ->assertDontSee('Sold Saw')->assertDontSee('Hidden Saw')->assertDontSee('Suspended Saw');
        $this->get("/products/{$hidden->slug}")->assertNotFound();
        $this->get('/')->assertOk();
    }

    public function test_blocked_user_is_logged_out(): void
    {
        $user = User::factory()->create();
        $this->actingAs($this->admin())->patch("/admin/users/{$user->id}/block");
        $this->actingAs($user->fresh())->get('/shop')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_customer_listing_and_new_category_require_admin_approval(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create();

        $this->actingAs($customer)->post('/manage/products', [
            'title' => 'Geometry Set',
            'new_category' => 'School Tools',
            'description' => 'Complete metal set',
            'condition' => 'like_new',
            'price' => 450,
            'quantity' => 1,
            'city' => 'Karachi',
            'status' => 'available',
            'contact_whatsapp' => '03009876543',
        ])->assertRedirect('/manage/products');

        $product = Product::firstOrFail();
        $this->assertSame('pending', $product->approval_status);
        $this->assertDatabaseHas('categories', ['slug' => 'school-tools', 'name' => 'School Tools']);
        $this->assertSame(1, $admin->notifications()->count());

        // Hidden publicly until admin approves.
        $this->actingAs($this->seller());
        $this->post('/logout');
        $this->get('/shop?q=Geometry')->assertDontSee('Geometry Set');
        $this->get("/products/{$product->slug}")->assertNotFound();

        $this->actingAs($admin)->patch("/admin/products/{$product->slug}/review", ['approval_status' => 'approved'])->assertSessionHas('success');
        $this->assertSame('approved', $product->fresh()->approval_status);

        $this->post('/logout');
        $this->get('/')->assertSee('School');
        $this->get('/shop?q=Geometry')->assertSee('Geometry Set');
        $this->get("/products/{$product->slug}")->assertOk()->assertSee('wa.me/923009876543', false);
    }

    public function test_admin_panel_separates_navigation_and_manages_categories(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('ToolCycle Admin')
            ->assertDontSee('Saved tools')
            ->assertDontSee('ToolCycle Assistant');

        $this->post('/admin/categories', ['name' => 'Welding Tools', 'icon' => 'tools'])->assertSessionHas('success');
        $category = Category::where('slug', 'welding-tools')->firstOrFail();
        $this->patch("/admin/categories/{$category->id}", ['name' => 'Welding Gear', 'icon' => 'wrench'])->assertSessionHas('success');
        $this->assertSame('Welding Gear', $category->fresh()->name);

        // Category with products cannot be deleted.
        $p = new Product(['category_id' => $category->id, 'title' => 'Welder', 'description' => 'Good', 'condition' => 'used', 'price' => 5000, 'quantity' => 1, 'city' => 'Karachi', 'status' => 'available']);
        $p->save();
        $this->delete("/admin/categories/{$category->id}")->assertSessionHas('error');
        $p->forceDelete();
        $this->delete("/admin/categories/{$category->id}")->assertSessionHas('success');
    }

    public function test_password_max_16_duplicate_email_message_and_6_digit_codes(): void
    {
        $this->post('/register', $this->registration([
            'password' => 'TooLongPassword#12',
            'password_confirmation' => 'TooLongPassword#12',
        ]))->assertSessionHasErrors('password');

        $this->post('/register', $this->registration());
        $this->post('/logout');

        $this->post('/register', $this->registration(['email' => 'ALI@EXAMPLE.COM']))
            ->assertSessionHasErrors(['email' => 'This user already exists.']);

        $user = User::where('email', 'ali@example.com')->firstOrFail();
        $code = OtpCode::issue('verify', (string) $user->id);
        $this->actingAs($user)->post('/verify-email/code', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->actingAs($user)->post('/verify-email/code', ['code' => $code])->assertRedirect('/dashboard?verified=1');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        // Logged-in user can open forgot-password from profile and reset via 6-digit code.
        $this->get('/forgot-password')->assertOk();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        $resetCode = OtpCode::issue('reset', $user->email);
        $this->post('/reset-password/code', [
            'email' => $user->email,
            'code' => $resetCode,
            'password' => 'NewPass#12',
            'password_confirmation' => 'NewPass#12',
        ])->assertRedirect('/profile');
        $this->assertTrue(Hash::check('NewPass#12', $user->fresh()->password));
    }

    public function test_contact_page_renders_when_customer_has_listings(): void
    {
        $customer = User::factory()->create();
        $this->product($customer, ['approval_status' => 'approved', 'contact_whatsapp' => '03001112233']);

        $this->get('/contact?type=product_request&subject=kaise+ho+thk+hao%3F')
            ->assertOk()
            ->assertSee($customer->name);
    }
}
