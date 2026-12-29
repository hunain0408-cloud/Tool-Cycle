<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ManageProductController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SavedProductController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\WhatsNewController;
use Illuminate\Support\Facades\Route;

// Admin panel: on its own subdomain when ADMIN_DOMAIN is set, otherwise under /admin.
// It is registered first so that "/" on the admin subdomain opens the panel.
$admin = Route::middleware(['auth', 'verified', 'admin'])->name('admin.');
$admin = config('toolcycle.admin_domain') ? $admin->domain(config('toolcycle.admin_domain')) : $admin->prefix('admin');
$admin->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::get('customers', [Admin\UserController::class, 'customers'])->name('customers');
    Route::get('sellers', [Admin\UserController::class, 'sellers'])->name('sellers');
    Route::get('sellers/{user}', [Admin\UserController::class, 'showSeller'])->name('sellers.show');
    Route::patch('sellers/{user}/review', [Admin\UserController::class, 'reviewSeller'])->name('sellers.review');
    Route::patch('users/{user}/block', [Admin\UserController::class, 'toggleBlock'])->name('users.block');
    Route::get('categories', [Admin\CategoryController::class, 'index'])->name('categories.index');
    Route::post('categories', [Admin\CategoryController::class, 'store'])->name('categories.store');
    Route::patch('categories/{category}', [Admin\CategoryController::class, 'update'])->name('categories.update');
    Route::delete('categories/{category}', [Admin\CategoryController::class, 'destroy'])->name('categories.destroy');
    Route::patch('products/{product}/review', Admin\ProductReviewController::class)->name('products.review');
    Route::get('all-orders', [Admin\OrderController::class, 'index'])->name('orders');
    Route::patch('all-orders/{order}', [Admin\OrderController::class, 'update'])->name('orders.update');
    Route::get('tickets', [Admin\TicketController::class, 'index'])->name('tickets');
    Route::patch('tickets/{ticket}', [Admin\TicketController::class, 'update'])->name('tickets.update');
    Route::delete('tickets/{ticket}', [Admin\TicketController::class, 'destroy'])->name('tickets.destroy');
    Route::get('tickets/{ticket}/proof', [Admin\TicketController::class, 'proof'])->name('tickets.proof');
});

// Public pages
Route::get('/', [ShopController::class, 'home'])->name('home');
Route::get('shop', [ShopController::class, 'index'])->name('shop');
Route::get('products/{product}', [ShopController::class, 'show'])->name('products.show');
Route::get('contact', [TicketController::class, 'create'])->name('contact');
Route::post('contact', [TicketController::class, 'store'])->middleware('throttle:contact')->name('contact.store');
Route::post('assistant', AssistantController::class)->middleware('throttle:assistant')->name('assistant');
Route::post('whats-new/dismiss', [WhatsNewController::class, 'dismiss'])->name('whats-new.dismiss');
foreach (['about', 'faq', 'privacy', 'terms', 'credits'] as $page) {
    Route::view($page, 'pages.'.$page)->name($page);
}

// Logged-in users with a verified email
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::post('notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('notifications/dismiss-popup', [NotificationController::class, 'dismissAdminPopup'])->middleware('admin')->name('notifications.dismiss-popup');
    Route::get('notifications/{id}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::get('saved', [SavedProductController::class, 'index'])->name('saved');
    Route::post('products/{product}/save', [SavedProductController::class, 'toggle'])->name('products.save');

    Route::get('cart', [CartController::class, 'index'])->name('cart');
    Route::get('cart/summary', [CartController::class, 'summary'])->name('cart.summary');
    Route::post('products/{product}/cart', [CartController::class, 'store'])->name('cart.store');
    Route::patch('cart/{item}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('cart/{item}', [CartController::class, 'destroy'])->name('cart.destroy');
    Route::get('checkout', [OrderController::class, 'create'])->name('checkout');
    Route::post('checkout', [OrderController::class, 'store'])->middleware('throttle:checkout')->name('checkout.store');
    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');

    Route::get('chats', [ConversationController::class, 'index'])->name('chats.index');
    Route::post('products/{product}/chat', [ConversationController::class, 'start'])->middleware('throttle:chat')->name('chats.start');
    Route::get('chats/{conversation}', [ConversationController::class, 'show'])->name('chats.show');
    Route::get('chats/{conversation}/messages', [ConversationController::class, 'messages'])->name('chats.messages');
    Route::post('chats/{conversation}/messages', [ConversationController::class, 'store'])->middleware('throttle:chat')->name('chats.store');
    Route::patch('chats/{conversation}/mark-sold', [ConversationController::class, 'markSold'])->name('chats.mark-sold');

    Route::middleware('can.list')->prefix('manage')->name('manage.')->group(function () {
        Route::resource('products', ManageProductController::class)->except('show')
            ->middlewareFor(['store', 'update'], 'throttle:listing');
        Route::patch('products/{product}/status', [ManageProductController::class, 'status'])->name('products.status');
        Route::patch('products/{product}/sold-one', [ManageProductController::class, 'soldOne'])->name('products.sold-one');
    });
});

// The profile works without verification, so that a mistyped email can be corrected.
Route::middleware('auth')->group(function () {
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profile', [ProfileController::class, 'update'])->middleware('throttle:password')->name('profile.update');
});

require __DIR__.'/auth.php';
