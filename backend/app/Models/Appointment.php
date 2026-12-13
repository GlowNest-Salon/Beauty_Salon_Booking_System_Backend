<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Appointment extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'appointments';

    protected $fillable = [
        'appointment_code',
        'branch_id',
        'customer_id',
        'salon_package_id',
        'package_name',
        'appointment_date',
        'start_time',
        'end_time',
        'subtotal',
        'discount_amount',
        'total_amount',
        'deposit_amount',
        'status',
        'expires_at',
        'notes'
    ];

    protected $casts = [
        'appointment_date' => 'date:Y-m-d',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'deposit_amount' => 'decimal:2',
        'expires_at' => 'datetime',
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

    public function appointmentServices(): HasMany
    {
        return $this->hasMany(AppointmentService::class, 'appointment_id')
            ->orderBy('sequence_order', 'asc');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(AppointmentStatusHistory::class, 'appointment_id')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc');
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

    public function promotionUsages(): HasMany
    {
        return $this->hasMany(PromotionUsage::class, 'appointment_id');
    }

    // model events
    protected static function booted(): void
    {
        static::creating(function (Appointment $appointment) {
            $appointment->appointment_code = self::generateAppointmentCode();
        });
    }

    // Appointments belongs to a salon or custom package
    public function salonPackage(): BelongsTo
    {
        return $this->belongsTo(SalonPackage::class, 'salon_package_id')->withTrashed();
    }

    // Determine booking type from the selected package
    public function getBookingAttribute(): ?string
    {
        return $this->salonPackage?->package_type;
    }

    // Determine the overall stylist assignment mode.
    public function getAssignmentModeAttribute(): ?string
    {
        if (!$this->relationLoaded('appointmentServices')) {
            return null;
        }
        $types = $this->appointmentServices->pluck('assignment_type')->unique()->values();

        if ($types->isEmpty()) {
            return null;
        }

        if ($types->contains(
            fn($type) => !in_array($type, ['manual', 'auto'], true)
        )) {
            return null;
        }

        return $types->count() === 1 ? $types->first() : 'mixed';
    }

    // generate a unique appointment_code 
    private static function generateAppointmentCode(): string
    {
        do {
            $code = 'APT-' . strtoupper(Str::random(6));
        } while (self::withTrashed()
            ->where('appointment_code', $code)
            ->exists()
        );

        return $code;
    }
}
