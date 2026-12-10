<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Throwable;

// Tracks new categories and listed tools added since a visitor's last visit.
class WhatsNew
{
    public const COOKIE_NAME = 'toolcycle_last_visit';

    private const COOKIE_MINUTES = 60 * 24 * 30; // 30 days

    public static function forRequest(Request $request): ?array
    {
        if (! $request->isMethod('GET') || $request->expectsJson()) {
            return null;
        }

        if ($request->routeIs('login', 'register', 'password.*', 'verification.*', 'admin.*')) {
            return null;
        }

        $user = $request->user();
        if ($user?->isAdmin()) {
            return null;
        }

        $since = self::resolveSince($request);
        if (! $since) {
            return null;
        }

        $categoriesQuery = Category::where('created_at', '>', $since);
        $categoriesCount = (clone $categoriesQuery)->count();
        $categories = $categoriesQuery->orderByDesc('created_at')->take(6)->get();

        $productsQuery = Product::listed()
            ->with('images', 'category', 'seller.sellerProfile')
            ->when($user, fn ($q) => $q->where(fn ($w) => $w
                ->whereNull('seller_id')
                ->orWhere('seller_id', '!=', $user->id)))
            ->where(fn ($q) => $q
                ->where('approved_at', '>', $since)
                ->orWhere(fn ($q2) => $q2->whereNull('approved_at')->where('created_at', '>', $since)));

        $productsCount = (clone $productsQuery)->count();
        $products = $productsQuery
            ->orderByRaw('COALESCE(approved_at, created_at) DESC')
            ->take(6)
            ->get();

        if ($categoriesCount === 0 && $productsCount === 0) {
            return null;
        }

        return [
            'since' => $since,
            'categories' => $categories,
            'categories_count' => $categoriesCount,
            'products' => $products,
            'products_count' => $productsCount,
        ];
    }

    public static function dismiss(Request $request): void
    {
        $now = now();
        $user = $request->user();

        if ($user && ! $user->isAdmin()) {
            $user->forceFill(['last_seen_at' => $now])->save();

            return;
        }

        Cookie::queue(self::COOKIE_NAME, $now->toIso8601String(), self::COOKIE_MINUTES);
    }

    private static function resolveSince(Request $request): ?CarbonImmutable
    {
        $user = $request->user();

        if ($user) {
            if (! $user->last_seen_at) {
                $user->forceFill(['last_seen_at' => now()])->save();

                return null;
            }

            return $user->last_seen_at->toImmutable();
        }

        $raw = $request->cookie(self::COOKIE_NAME);
        if (is_string($raw) && $raw !== '') {
            try {
                return CarbonImmutable::parse($raw);
            } catch (Throwable) {
                // Ignore a malformed cookie and start fresh below.
            }
        }

        Cookie::queue(self::COOKIE_NAME, now()->toIso8601String(), self::COOKIE_MINUTES);

        return null;
    }
}
