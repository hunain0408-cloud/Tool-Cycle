<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

// "role" and "is_blocked" are not fillable, so a form can never change them.
#[Fillable(['name', 'email', 'password', 'phone'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = ['role' => 'customer', 'is_blocked' => false];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_blocked' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    protected function email(): Attribute
    {
        return Attribute::set(fn (string $value) => Str::lower($value));
    }

    // Sent after the page has loaded, so registration does not wait for the email server.
    public function sendEmailVerificationNotification(): void
    {
        defer(fn () => $this->notify(new VerifyEmail));
    }

    public function sellerProfile()
    {
        return $this->hasOne(SellerProfile::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'seller_id');
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function savedProducts()
    {
        return $this->belongsToMany(Product::class, 'saved_products')->withTimestamps();
    }

    public function unreadMessagesCount(): int
    {
        return Message::where('sender_id', '!=', $this->id)
            ->whereNull('read_at')
            ->whereHas('conversation', fn ($q) => $q->where('buyer_id', $this->id)->orWhere('seller_id', $this->id))
            ->count();
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isSeller(): bool
    {
        return $this->role === 'seller';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    public function canListProducts(): bool
    {
        return $this->isAdmin() || $this->isCustomer() || ($this->isSeller() && $this->sellerProfile?->status === 'approved');
    }
}
