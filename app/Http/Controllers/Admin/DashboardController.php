<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\Ticket;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        return view('admin.dashboard', ['cards' => [
            ['label' => 'Pending orders', 'count' => Order::where('status', 'pending')->count(), 'url' => route('admin.orders', ['status' => 'pending']), 'icon' => 'bag-check', 'highlight' => true],
            ['label' => 'Pending product approvals', 'count' => Product::where('approval_status', 'pending')->count(), 'url' => route('manage.products.index', ['approval' => 'pending']), 'icon' => 'hourglass-split', 'highlight' => true],
            ['label' => 'Pending shop owners', 'count' => SellerProfile::where('status', 'pending')->count(), 'url' => route('admin.sellers', ['status' => 'pending']), 'icon' => 'shop', 'highlight' => true],
            ['label' => 'Open tickets', 'count' => Ticket::where('status', 'open')->count(), 'url' => route('admin.tickets', ['status' => 'open']), 'icon' => 'ticket', 'highlight' => true],
            ['label' => 'Customers', 'count' => User::where('role', 'customer')->count(), 'url' => route('admin.customers'), 'icon' => 'people', 'highlight' => false],
            ['label' => 'Approved shop owners', 'count' => SellerProfile::where('status', 'approved')->count(), 'url' => route('admin.sellers', ['status' => 'approved']), 'icon' => 'patch-check', 'highlight' => false],
            ['label' => 'Our Store products', 'count' => Product::whereNull('seller_id')->count(), 'url' => route('manage.products.index', ['source' => 'store']), 'icon' => 'box-seam', 'highlight' => false],
            ['label' => 'Seller & customer products', 'count' => Product::whereNotNull('seller_id')->count(), 'url' => route('manage.products.index', ['source' => 'sellers']), 'icon' => 'boxes', 'highlight' => false],
            ['label' => 'Categories', 'count' => Category::count(), 'url' => route('admin.categories.index'), 'icon' => 'tags', 'highlight' => false],
        ]]);
    }
}
