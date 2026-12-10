<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    public const TYPES = ['general_query' => 'General question', 'product_request' => 'Request a product', 'seller_report' => 'Report a seller'];

    protected $fillable = ['type', 'name', 'email', 'subject', 'details', 'reported_seller_id'];

    protected $attributes = ['status' => 'open'];

    public function getRouteKeyName(): string
    {
        return 'token';
    }

    public function reportedSeller()
    {
        return $this->belongsTo(User::class, 'reported_seller_id');
    }
}
