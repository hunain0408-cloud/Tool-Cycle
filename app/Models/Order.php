<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    // The statuses the admin may choose next.
    public const NEXT = [
        'pending' => ['approved', 'rejected'],
        'approved' => ['dispatched', 'cancelled'],
        'dispatched' => ['delivered', 'cancelled'],
        'delivered' => [],
        'rejected' => [],
        'cancelled' => [],
    ];

    protected $fillable = ['name', 'phone', 'city', 'address', 'notes'];

    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
}
