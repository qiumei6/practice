<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Brand extends Model
{
    use HasFactory, SoftDeletes;
    protected $guarded = []; // Basically is blacklist if i enter the fields inside of it and backward fillable is whitelist so basically manual
    //

    // Set Slug based on name example T Shirt, became t-shirt
    public function setNameAttribute($value)
    {
        $this->attributes['name'] = $value;
        $this->attributes['slug'] = \Str::slug($value);
    }


    // A Brand Has Many Products
    public function products()
    {
        return $this->hasMany(Product::class, 'brand_id');
    }
}
