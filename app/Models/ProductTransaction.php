<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductTransaction extends Model
{
    //
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    // Generated UUID With Length 10
    public static function generateUniqueTrxId()
    {
        do {
            $trxId = 'TRX-' . strtoupper(\Str::random(10));
        } while (self::where('booking_trx_id', $trxId)->exists());

        return $trxId;
    }

    // A ProductTransaction Belongs To Product


    public function products()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }


    // A ProductTransaction Belongs To PromoCode
    public function promoCode()
    {
        return $this->belongsTo(PromoCode::class, 'promo_code_id');
    }


}
