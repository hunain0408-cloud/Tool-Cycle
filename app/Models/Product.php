<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Product extends Model
{
    use SoftDeletes;

    public const CONDITIONS = ['like_new' => 'Like New', 'gently_used' => 'Gently Used', 'used' => 'Used'];

    public const STATUSES = ['available' => 'Available', 'out_of_stock' => 'Out of Stock', 'sold' => 'Sold', 'hidden' => 'Hidden'];

    public const APPROVAL_STATUSES = ['pending' => 'Pending Approval', 'approved' => 'Approved', 'rejected' => 'Rejected'];

    protected $fillable = ['category_id', 'title', 'description', 'condition', 'price', 'quantity', 'city', 'area', 'contact_whatsapp', 'status'];

    protected function casts(): array
    {
        return ['is_featured' => 'boolean', 'price' => 'integer', 'quantity' => 'integer', 'approved_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (Product $product) {
            $product->slug = Str::slug($product->title).'-'.Str::lower(Str::random(6));
        });

        static::saving(function (Product $product) {
            if ((int) $product->quantity === 0 && $product->status === 'available') {
                $product->status = 'out_of_stock';
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function isStoreProduct(): bool
    {
        return $this->seller_id === null;
    }

    // Only Our Store products can be ordered online.
    public function canBeOrdered(): bool
    {
        return $this->isStoreProduct() && $this->status === 'available' && $this->quantity > 0;
    }

    public function isManagedBy(?User $user): bool
    {
        return $user !== null && ($user->isAdmin() || $this->seller_id === $user->id);
    }

    public function sellerDisplayName(): string
    {
        return $this->isStoreProduct() ? 'ToolCycle (Our Store)' : ($this->seller?->sellerProfile?->shop_name ?: $this->seller?->name ?? 'Seller');
    }

    public function whatsappNumber(): ?string
    {
        return $this->contact_whatsapp ?: $this->seller?->sellerProfile?->whatsapp ?: $this->seller?->phone;
    }

    public function whatsappLink(string $text): ?string
    {
        $number = $this->whatsappNumber();

        return $number ? SellerProfile::formatWhatsappLink($number, $text) : null;
    }

    public function thumbUrl(): ?string
    {
        return $this->images->first()?->url();
    }

    // All Our Store products, plus approved listings from active customers or approved shop owners.
    public function scopeFromActiveSource(Builder $query): void
    {
        $query->where(fn ($q) => $q
            ->whereNull('seller_id')
            ->orWhere(fn ($s) => $s
                ->where('approval_status', 'approved')
                ->whereHas('seller', fn ($u) => $u
                    ->where('is_blocked', false)
                    ->where(fn ($role) => $role
                        ->where('role', 'customer')
                        ->orWhere(fn ($shop) => $shop
                            ->where('role', 'seller')
                            ->whereHas('sellerProfile', fn ($p) => $p->where('status', 'approved')))))));
    }

    // What the shop lists: sold and hidden products are left out.
    public function scopeListed(Builder $query): void
    {
        $query->whereIn('status', ['available', 'out_of_stock'])->fromActiveSource();
    }
}
