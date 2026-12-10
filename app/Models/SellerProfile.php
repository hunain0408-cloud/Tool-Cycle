<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SellerProfile extends Model
{
    protected $fillable = ['profession', 'shop_name', 'whatsapp', 'city', 'address'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // WhatsApp links need the international format: 03001234567 becomes 923001234567.
    public static function formatWhatsappLink(string $phone, string $text): string
    {
        $number = preg_replace('/^0/', '92', preg_replace('/\D/', '', $phone));

        return "https://wa.me/{$number}?text=".rawurlencode($text);
    }

    public function whatsappLink(string $text): string
    {
        return self::formatWhatsappLink($this->whatsapp, $text);
    }
}
