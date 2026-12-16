<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    use HasFactory;

    protected $table = 'coupons';

    protected $fillable = [
        'coupon_type_id',
        'branch_id',
        'created_by',
        'name',
        'description',
        'discount_type',
        'discount_value',
        'minimum_amount',
        'maximum_discount',
        'start_date',
        'end_date',
        'usage_limit',
        'usage_per_customer',
        'status',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'minimum_amount' => 'decimal:2',
        'maximum_discount' => 'decimal:2',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'usage_limit' => 'integer',
        'usage_per_customer' => 'integer',
    ];

    // Coupon belongs to a coupon type.
    public function couponType(): BelongsTo
    {
        return $this->belongsTo(CouponType::class, 'coupon_type_id');
    }

    // Coupon may belong to a specific branch.
    // A null branch ID represents a global coupon.
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    // Coupon belongs to the user who created it.
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Each coupon has one reward configuration.
    public function rewardRule(): HasOne
    {
        return $this->hasOne(CouponRewardRule::class, 'coupon_id');
    }

    // A coupon campaign can issue many personal coupons.
    public function customerCoupons(): HasMany
    {
        return $this->hasMany(CustomerCoupon::class, 'coupon_id');
    }

    // A coupon campaign can have many usage records.
    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class, 'coupon_id');
    }
}