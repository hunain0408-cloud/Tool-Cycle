<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $products = $user->isAdmin()
            ? collect()
            : $user->products()->with('images', 'category')->latest()->get();

        return view('dashboard', [
            'user' => $user,
            'products' => $products,
            'stats' => [
                'total' => $products->count(),
                'live' => $products->where('status', 'available')->where('approval_status', 'approved')->count(),
                'pending' => $products->where('approval_status', 'pending')->count(),
            ],
        ]);
    }
}
