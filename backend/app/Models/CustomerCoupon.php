<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class CustomerCoupon extends Model
{
    use HasFactory;

    protected $table = 'customer_coupons';

    protected $fillable = [
        'customer_id',
        'coupon_id',
        'reward_cycle',
        'reward_email',
        'reward_phone',
        'status',
        'acquired_at',
        'expires_at',
        'reserved_appointment_id',
        'reserved_until',
        'used_at',
    ];

    protected $casts = [
        'reward_cycle' => 'integer',
        'acquired_at' => 'datetime',
        'expires_at' => 'datetime',
        'reserved_until' => 'datetime',
        'used_at' => 'datetime',
    ];

    // Hide first visit identity information from serialization
    protected $hidden = [
        'reward_email',
        'reward_phone',
    ];

    // Each personal coupon belongs to a customer
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    // Each personal coupon belongs to a coupon campaign
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class, 'coupon_id');
    }

    // A personal coupon may be reserved by an appointment
    public function reservedAppointment(): BelongsTo
    {
        return $this->belongsTo(
            Appointment::class,
            'reserved_appointment_id'
        );
    }

    // Each personal coupon can have only one redemption record
    public function usage(): HasOne
    {
        return $this->hasOne(
            CouponUsage::class,
            'customer_coupon_id'
        );
    }
    
    // automatically generate a coupon code
    protected static function booted(): void
    {
        static::creating(function (CustomerCoupon $customerCoupon){
            $customerCoupon->code = self::generateCouponCode();
        });
    }

    // Generate a unique personal coupon code
    private static function generateCouponCode(): string
    {
        do{
            $code = 'GNC-' . strtoupper(Str::random(8));
        }while(self::where('code', $code)->exists());

        return $code;
    } 
}