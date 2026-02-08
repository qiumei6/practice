<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    //
    use HasFactory, SoftDeletes;

    protected $guarded = [];


    // Slugify
    public function setNameAttribute($value)
    {
        $this->attributes['name'] = $value;
        $this->attributes['slug'] = \Str::slug($value);
    }

    // A Product Belongs To Brands

    public function brands()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    // A Product Belongs To Categories

    public function categories()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    // A Product Has Many Photos
    public function photos()
    {
        return $this->hasMany(ProductPhoto::class, 'product_id');
    }

    // A Products has Many Sizes

    public function sizes()
    {
        return $this->hasMany(ProductSize::class, 'product_id');
    }
}
