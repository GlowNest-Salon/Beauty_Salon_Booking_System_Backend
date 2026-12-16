<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CouponType extends Model
{
    use HasFactory;
    protected $table = 'coupon_types';

    protected $fillable = [
        'code',
        'name',
        'description',
        'allowed_coupon',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // a coupon type can have many coupon compaigns
    public function coupons(): HasMany
    {
        return $this->hasMany(Coupon::class, 'coupon_type_id');
    }
}
