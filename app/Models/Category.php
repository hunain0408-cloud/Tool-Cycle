<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['name', 'slug', 'icon'];

    public function icon(): string
    {
        return $this->icon ?: (config('toolcycle.category_icons')[$this->slug] ?? 'tools');
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
