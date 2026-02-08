<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductSize extends Model
{
    //
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    // A Size Has Many Products
    public function sizes()
    {
        return $this->hasMany(ProductSize::class, 'product_id');
    }
}
