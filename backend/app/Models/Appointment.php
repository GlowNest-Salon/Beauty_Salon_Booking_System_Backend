<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Appointment extends Model
{
    use HasFactory;

    protected $table = 'appointments';

    protected $fillable = [
        'appointment_code',
        'branch_id',
        'customer_id',
        'stylist_id',
        'appointment_date',
        'start_time',
        'end_time',
        'subtotal',
        'discount_amount',
        'total_amount',
        'status',
        'notes'
    ];

    protected $casts = [
        'appointment_date' => 'date',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    // Appointment belongs to Branch
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    // Appointment belongs to Customer (User)
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    // Appointment belongs to Stylist
    public function stylist(): BelongsTo
    {
        return $this->belongsTo(Stylist::class, 'stylist_id');
    }

    public function appointmentServices(): HasMany
    {
        return $this->hasMany(AppointmentService::class, 'appointment_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(AppointmentStatusHistory::class, 'appointment_id');
    }

    public function couponUsage(): HasOne
    {
        return $this->hasOne(CouponUsage::class, 'appointment_id');
    }

    public function discounts(): HasMany
    {
        return $this->hasMany(AppointmentDiscount::class, 'appointment_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'appointment_id');
    }

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class, 'promotion_id');
    }

    public function promotionUsage(): HasMany
    {
        return $this->hasMany(PromotionUsage::class, 'appointment_id');
    }
} 