<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CouponRewardRule extends Model
{
    use HasFactory;

    protected $table = 'coupon_reward_rules';

    protected $fillable = [
        'coupon_id',
        'required_spending',
        'required_visits',
        'minimum_qualifying_amount',
        'validity_days',
    ];

    protected $casts = [
        'required_spending' => 'decimal:2',
        'required_visits' => 'integer',
        'minimum_qualifying_amount' => 'decimal:2',
        'validity_days' => 'integer',
    ];

    // Each reward rule belongs to a coupon campaign
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class, 'coupon_id');
    }
}