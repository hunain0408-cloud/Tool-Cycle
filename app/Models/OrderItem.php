<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = ['product_id', 'title', 'price', 'quantity'];

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
