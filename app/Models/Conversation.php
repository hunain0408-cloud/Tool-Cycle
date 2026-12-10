<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    protected $fillable = ['product_id', 'buyer_id', 'seller_id'];

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function messages()
    {
        return $this->hasMany(Message::class)->orderBy('id');
    }

    public function latestMessage()
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function isParticipant(?User $user): bool
    {
        return $user !== null && ($this->buyer_id === $user->id || $this->seller_id === $user->id);
    }

    public function otherUser(User $user): User
    {
        return $this->buyer_id === $user->id ? $this->seller : $this->buyer;
    }
}
